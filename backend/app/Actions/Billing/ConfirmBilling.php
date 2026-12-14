<?php

namespace App\Actions\Billing;

use App\Actions\Billing\Support\BillingAuthorizer;
use App\Actions\Billing\Support\BillingSupport;
use App\Exceptions\BusinessRuleException;
use App\Models\Billing\Billing;
use App\Models\Billing\BillingDetail;
use App\Models\Billing\BillingItemLink;
use App\Models\Billing\BillingVisitState;
use App\Models\User;

/**
 * Mengonfirmasi komponen biaya tagihan setelah seluruh order terpetakan dan bertarif.
 * Terpisah dari verifikasi klaim penjamin.
 */
final class ConfirmBilling
{
    public function __construct(
        private readonly BillingSupport $support,
        private readonly BillingAuthorizer $authorizer,
        private readonly BillingReconciler $reconciler,
    ) {}

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function handle(int $visitId, array $payload, User $actor): array
    {
        $this->authorizer->authorize($actor, BillingAuthorizer::OP_WRITE);

        $outcome = $this->support->transaction(function () use ($visitId, $payload, $actor): array {
            $visit = $this->support->findVisitOrFail(
                visitId: $visitId,
                with: BillingSupport::relations(),
                lock: true,
                outpatientOnly: true,
            );

            return $this->support->runIdempotent(
                visitId: $visit->id,
                scope: 'confirm',
                idempotencyKey: $payload['idempotency_key'] ?? null,
                payload: $payload,
                callback: function () use ($visit, $payload, $actor): array {
                    $now = now('Asia/Jakarta');
                    $headerResolution = $this->support->resolveVisitBillingHeaders($visit);

                    if ($headerResolution['needs_reconciliation']) {
                        throw new BusinessRuleException(
                            $headerResolution['reconciliation_reason'] ?? 'Header billing lama memerlukan rekonsiliasi kunjungan sebelum dikonfirmasi.',
                        );
                    }

                    $lockedBillings = $this->support->lockActiveBillings($headerResolution['billings']);
                    /** @var Billing|null $billing */
                    $billing = $lockedBillings->first();
                    if (! $billing instanceof Billing) {
                        throw new BusinessRuleException('Bentuk tagihan terlebih dahulu sebelum mengonfirmasi komponen biaya.');
                    }

                    $billingIds = $lockedBillings->pluck('id')->map(static fn (mixed $id): int => (int) $id)->all();

                    if (strtolower((string) ($visit->status_dilayani ?? 'tidak')) !== 'ya') {
                        throw new BusinessRuleException('Tagihan hanya dapat dikonfirmasi setelah pemeriksaan kunjungan berstatus Selesai.');
                    }

                    $activeDetails = $this->support->collectActiveVisitDetails($visit, $lockedBillings, false);
                    if ($activeDetails->isEmpty()) {
                        throw new BusinessRuleException('Tagihan tidak memiliki komponen biaya aktif untuk dikonfirmasi.');
                    }

                    $this->support->attachBillableOrphanDetails($visit, $billing, $activeDetails);

                    foreach ($activeDetails as $detail) {
                        $pricing = BillingSupport::resolveDetailPricing($detail);
                        if ($pricing['unit_price'] === null || $pricing['unit_price'] < 0) {
                            throw new BusinessRuleException('Masih terdapat komponen tagihan yang belum memiliki tarif valid.');
                        }
                    }

                    $unbilledResult = $this->support->collectUnbilledOrderCandidates($visit, $activeDetails);
                    if ($unbilledResult['unbilled_items'] !== []) {
                        throw new BusinessRuleException('Masih terdapat order klinis atau item belum bertarif yang belum masuk/diselesaikan di rincian tagihan. Sinkronkan tagihan terlebih dahulu.');
                    }

                    $state = $this->support->findOrCreateVisitState($visit, $billing, $now);
                    if ($state->bill_status === BillingVisitState::STATUS_CANCELLED) {
                        throw new BusinessRuleException('Tagihan yang sudah dibatalkan tidak dapat dikonfirmasi.');
                    }
                    if ($state->bill_status === BillingVisitState::STATUS_CONFIRMED) {
                        return ['billing_id' => $billing->id, 'bill_status' => $state->bill_status];
                    }

                    $state->bill_status = BillingVisitState::STATUS_CONFIRMED;
                    $state->confirmed_at = $now;
                    $state->confirmed_by = $actor->id;
                    $state->updated_at = $now;
                    $state->save();

                    BillingItemLink::query()
                        ->where('id_visit', $visit->id)
                        ->whereIn('id_billing', $billingIds)
                        ->where('excluded_from_bill', false)
                        ->update(['confirmed_at' => $now, 'updated_at' => $now]);

                    $this->support->recalculateAndSyncBalances($billing, $visit, $now);

                    // Jika total tagihan bersih 0 (mis. diskon penuh/tarif 0) dan bukan klaim tertunda, tandai selesai.
                    $verifiedSubtotal = 0;
                    foreach ($activeDetails as $detail) {
                        $pricing = BillingSupport::resolveDetailPricing($detail);
                        $verifiedSubtotal += (int) ($pricing['subtotal'] ?? 0);
                    }
                    $billDiscount = $this->support->resolveVisitBillDiscount($lockedBillings, true);
                    $netTotal = max(0, $verifiedSubtotal - $billDiscount);
                    if ($netTotal === 0 && $state->guarantor_claim_status !== BillingVisitState::CLAIM_PENDING) {
                        Billing::query()->whereIn('id', $billingIds)->where('status', '1')->update([
                            'status_lunas' => 'sudah bayar',
                            'tgl_transaksi' => $now,
                        ]);
                        $detailIds = $activeDetails
                            ->pluck('id')
                            ->map(static fn (mixed $id): int => (int) $id)
                            ->filter(static fn (int $id): bool => $id > 0)
                            ->all();
                        if ($detailIds !== []) {
                            BillingDetail::query()->whereIn('id', $detailIds)->where('status', 1)->update(['status_lunas' => 'sudah bayar']);
                        }
                        $visit->cek_lunas_visit = 'sudah bayar';
                        $visit->save();
                    }

                    $this->support->audit(
                        visitId: $visit->id,
                        billingId: $billing->id,
                        entityType: 'bill',
                        entityId: $billing->id,
                        action: 'confirm_bill',
                        reason: ! empty($payload['notes']) ? trim((string) $payload['notes']) : 'Konfirmasi komponen dan tarif tagihan kunjungan.',
                        after: [
                            'bill_status' => BillingVisitState::STATUS_CONFIRMED,
                            'confirmed_at' => $now->format('Y-m-d H:i:s'),
                            'net_total' => $netTotal,
                        ],
                    );

                    return ['billing_id' => $billing->id, 'bill_status' => BillingVisitState::STATUS_CONFIRMED];
                },
            );
        });

        $freshVisit = $this->support->findVisitOrFail(
            visitId: $visitId,
            with: BillingSupport::relations(),
            lock: false,
            outpatientOnly: true,
        );

        return [
            'replayed' => $outcome['replayed'],
            'billing' => $this->reconciler->reconcile($freshVisit, includeItems: true, readOnlyContext: false),
        ];
    }
}
