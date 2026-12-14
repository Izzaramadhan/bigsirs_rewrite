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
use Illuminate\Database\Eloquent\ModelNotFoundException;

/**
 * Membatalkan (soft delete) satu komponen tagihan sebelum konfirmasi/pembayaran
 * dengan alasan wajib dan mencegah sumber klinisnya muncul kembali secara otomatis.
 */
final class CancelBillingItem
{
    public function __construct(
        private readonly BillingSupport $support,
        private readonly BillingAuthorizer $authorizer,
        private readonly BillingReconciler $reconciler,
    ) {}

    /** @return array<string, mixed> */
    public function handle(int $visitId, int $detailId, string $reason, User $actor): array
    {
        $this->authorizer->authorize($actor, BillingAuthorizer::OP_WRITE);

        $this->support->transaction(function () use ($visitId, $detailId, $reason, $actor): void {
            $visit = $this->support->findVisitOrFail(
                visitId: $visitId,
                with: BillingSupport::relations(),
                lock: true,
                outpatientOnly: true,
            );

            $now = now('Asia/Jakarta');
            $headerResolution = $this->support->resolveVisitBillingHeaders($visit);
            if ($headerResolution['needs_reconciliation']) {
                throw new BusinessRuleException(
                    $headerResolution['reconciliation_reason'] ?? 'Header billing lama memerlukan rekonsiliasi sebelum membatalkan item.',
                );
            }

            $lockedBillings = $this->support->lockActiveBillings($headerResolution['billings']);
            /** @var Billing|null $billing */
            $billing = $lockedBillings->first();
            $detail = BillingDetail::query()
                ->with(['billing', 'itemLink'])
                ->whereKey($detailId)
                ->where('status', 1)
                ->lockForUpdate()
                ->first();

            $belongsToVisit = $detail instanceof BillingDetail
                && (
                    (int) $detail->id_visit === (int) $visit->id
                    || ($detail->id_visit === null && $lockedBillings->contains(static fn (Billing $header): bool => (int) $header->id === (int) $detail->id_billing))
                );

            if (! $detail instanceof BillingDetail || ! $belongsToVisit) {
                throw (new ModelNotFoundException)->setModel(BillingDetail::class, [$detailId]);
            }

            $billingsToCheck = $lockedBillings;
            if ($detail->billing instanceof Billing && $detail->billing->isActive() && ! $lockedBillings->contains('id', $detail->billing->id)) {
                $lockedDetailBilling = Billing::query()->whereKey($detail->billing->id)->where('status', '1')->lockForUpdate()->first();
                if ($lockedDetailBilling instanceof Billing) {
                    $billingsToCheck = $lockedBillings->push($lockedDetailBilling);
                }
            }
            if (! $billing instanceof Billing) {
                $billing = $billingsToCheck->first();
            }
            $targetBilling = $billingsToCheck->firstWhere('id', (int) $detail->id_billing) ?? $billing;

            $state = BillingVisitState::query()
                ->where('id_visit', $visit->id)
                ->lockForUpdate()
                ->first();

            if ($state instanceof BillingVisitState && $state->bill_status === BillingVisitState::STATUS_CANCELLED) {
                throw new BusinessRuleException('Tagihan kunjungan sudah dibatalkan.');
            }
            if ($state instanceof BillingVisitState && $state->bill_status === BillingVisitState::STATUS_CONFIRMED) {
                throw new BusinessRuleException('Item pada tagihan yang sudah dikonfirmasi tidak dapat dihapus sebelum status dibuka kembali.');
            }
            if (
                $this->support->hasAnyRecordedPayment($billingsToCheck)
                || $billingsToCheck->contains(static fn (Billing $header): bool => strtolower((string) $header->status_lunas) === 'sudah bayar')
                || in_array(strtolower((string) ($detail->status_lunas ?? '')), ['sudah bayar', 'kurang bayar'], true)
            ) {
                throw new BusinessRuleException('Item tagihan yang sudah dibayar tidak boleh dihapus langsung.');
            }

            $before = [
                'id' => (int) $detail->id,
                'jenis' => $detail->jenis,
                'nama' => $detail->nama,
                'qty' => (int) ($detail->jumlah_item ?? 1),
                'price' => $detail->harga !== null ? (int) round((float) $detail->harga) : 0,
                'discount' => (int) ($detail->diskon ?? 0),
                'subtotal' => (int) $detail->sub_total,
            ];

            $detail->status = 0;
            $detail->deleted_at = $now;
            $detail->save();

            $link = $detail->itemLink;
            if ($link instanceof BillingItemLink) {
                $link->excluded_from_bill = true;
                $link->exclusion_scope = BillingItemLink::EXCLUSION_ITEM;
                $link->charge_reason = trim($reason);
                $link->updated_at = $now;
                $link->save();
            } else {
                [$srcTable, $srcId, $srcGroup] = $this->inferSourceFromLegacyDetail($detail);
                BillingItemLink::create([
                    'id_visit' => $visit->id,
                    'id_billing' => $billing instanceof Billing ? $billing->id : (int) $detail->id_billing,
                    'id_billing_detail' => $detail->id,
                    'source_table' => $srcTable,
                    'source_id' => $srcId,
                    'source_group_id' => $srcGroup,
                    'excluded_from_bill' => true,
                    'exclusion_scope' => BillingItemLink::EXCLUSION_ITEM,
                    'charge_reason' => trim($reason),
                    'created_by' => $actor->id,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            if ($targetBilling instanceof Billing) {
                $this->support->recalculateAndSyncBalances($targetBilling, $visit, $now);
            }

            $this->support->audit(
                visitId: $visit->id,
                billingId: $targetBilling instanceof Billing ? $targetBilling->id : $detail->id_billing,
                entityType: 'detail',
                entityId: $detail->id,
                action: 'cancel_item',
                reason: trim($reason),
                before: $before,
                after: ['status' => 0, 'excluded_from_bill' => true],
            );
        });

        $freshVisit = $this->support->findVisitOrFail(
            visitId: $visitId,
            with: BillingSupport::relations(),
            lock: false,
            outpatientOnly: true,
        );

        return [
            'billing' => $this->reconciler->reconcile($freshVisit, includeItems: true, readOnlyContext: false),
        ];
    }

    /** @return array{0: string, 1: int|null, 2: int|null} */
    private function inferSourceFromLegacyDetail(BillingDetail $detail): array
    {
        $jenis = strtoupper((string) ($detail->jenis ?? 'TDK'));

        return match ($jenis) {
            'TDK' => $detail->ref_id_trx_tindakan !== null && $detail->ref_id_trx_tindakan > 0
                ? ['trx_tindakan', (int) $detail->ref_id_trx_tindakan, null]
                : ['legacy_detail', (int) $detail->id, null],
            'LAB' => $detail->ref_id_trx_lab !== null && $detail->ref_id_trx_lab > 0 && $detail->ref_id !== null && $detail->ref_id > 0
                ? ['trx_lab_group', (int) $detail->ref_id_trx_lab, (int) $detail->ref_id]
                : ['legacy_detail', (int) $detail->id, null],
            'RAD' => $detail->ref_id !== null && $detail->ref_id > 0
                ? ['trx_rad_detail', (int) $detail->ref_id, null]
                : ['legacy_detail', (int) $detail->id, null],
            'RCK' => $detail->ref_id !== null && $detail->ref_id > 0
                ? ['trx_racikan', (int) $detail->ref_id, $detail->id_trx_resep !== null ? (int) $detail->id_trx_resep : null]
                : ['legacy_detail', (int) $detail->id, null],
            'OBT' => $detail->ref_id !== null && $detail->ref_id > 0
                ? ['trx_resep_detail', (int) $detail->ref_id, null]
                : ['legacy_detail', (int) $detail->id, null],
            default => ['legacy_detail', (int) $detail->id, null],
        };
    }
}
