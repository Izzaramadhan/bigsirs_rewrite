<?php

namespace App\Actions\Billing;

use App\Actions\Billing\Support\BillingAuthorizer;
use App\Actions\Billing\Support\BillingSupport;
use App\Exceptions\BusinessRuleException;
use App\Models\Billing\Billing;
use App\Models\Billing\BillingItemLink;
use App\Models\Billing\BillingPayment;
use App\Models\Billing\BillingVisitState;
use App\Models\User;

/**
 * Membuka ulang tagihan yang sudah dikonfirmasi komponennya namun belum memiliki pembayaran.
 */
final class ReopenBilling
{
    public function __construct(
        private readonly BillingSupport $support,
        private readonly BillingAuthorizer $authorizer,
        private readonly BillingReconciler $reconciler,
    ) {}

    /** @return array<string, mixed> */
    public function handle(int $visitId, string $reason, User $actor): array
    {
        $this->authorizer->authorize($actor, BillingAuthorizer::OP_REOPEN_BILL);

        $this->support->transaction(function () use ($visitId, $reason): void {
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
                    $headerResolution['reconciliation_reason'] ?? 'Header billing lama memerlukan rekonsiliasi sebelum dibuka ulang.',
                );
            }

            /** @var Billing|null $billing */
            $billing = $headerResolution['billings']->first();
            if (! $billing instanceof Billing) {
                throw new BusinessRuleException('Tidak ada tagihan aktif untuk dibuka ulang pada kunjungan ini.');
            }

            $billing = Billing::query()->whereKey($billing->id)->where('status', '1')->lockForUpdate()->first();
            if (! $billing instanceof Billing) {
                throw new BusinessRuleException('Header tagihan kunjungan tidak aktif.');
            }

            $state = BillingVisitState::query()
                ->where('id_visit', $visit->id)
                ->lockForUpdate()
                ->first();

            if (! $state instanceof BillingVisitState || $state->bill_status !== BillingVisitState::STATUS_CONFIRMED) {
                throw new BusinessRuleException('Hanya tagihan berstatus Komponen Terkonfirmasi yang dapat dibuka ulang.');
            }

            $hasPostedPayment = BillingPayment::query()
                ->where('id_billing', $billing->id)
                ->where('status', BillingPayment::STATUS_POSTED)
                ->lockForUpdate()
                ->exists();

            if ($hasPostedPayment || (int) ($billing->bayar ?? 0) > 0) {
                throw new BusinessRuleException('Tagihan yang sudah memiliki pembayaran tidak dapat dibuka ulang. Balikkan pembayaran terlebih dahulu.');
            }

            $trimmedReason = trim($reason);
            $state->bill_status = BillingVisitState::STATUS_OPEN;
            $state->confirmed_at = null;
            $state->confirmed_by = null;
            $state->version = $state->version + 1;
            $state->updated_at = $now;
            $state->save();

            BillingItemLink::query()
                ->where('id_visit', $visit->id)
                ->where('id_billing', $billing->id)
                ->update(['confirmed_at' => null, 'updated_at' => $now]);

            // Hitung ulang status pelunasan/cek_billing (kembali 'belum bayar' & 'Tidak' bila sebelumnya Rp 0 lunas otomatis)
            $this->support->recalculateAndSyncBalances($billing, $visit, $now);

            $this->support->audit(
                visitId: $visit->id,
                billingId: $billing->id,
                entityType: 'bill',
                entityId: $billing->id,
                action: 'reopen_bill',
                reason: $trimmedReason,
                before: [
                    'bill_status' => BillingVisitState::STATUS_CONFIRMED,
                    'no_invoice' => $billing->no_invoice,
                ],
                after: [
                    'bill_status' => BillingVisitState::STATUS_OPEN,
                    'no_invoice' => $billing->no_invoice,
                ],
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
}
