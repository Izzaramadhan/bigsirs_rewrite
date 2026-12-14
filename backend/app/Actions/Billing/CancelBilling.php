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
 * Membatalkan tagihan yang belum memiliki pembayaran dengan alasan wajib dan izin peran sesuai.
 */
final class CancelBilling
{
    public function __construct(
        private readonly BillingSupport $support,
        private readonly BillingAuthorizer $authorizer,
        private readonly BillingReconciler $reconciler,
    ) {}

    /** @return array<string, mixed> */
    public function handle(int $visitId, string $reason, User $actor): array
    {
        $this->authorizer->authorize($actor, BillingAuthorizer::OP_CANCEL_BILL);

        $this->support->transaction(function () use ($visitId, $reason, $actor): void {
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
                    $headerResolution['reconciliation_reason'] ?? 'Header billing lama memerlukan rekonsiliasi sebelum dibatalkan.',
                );
            }

            $lockedBillings = $this->support->lockActiveBillings($headerResolution['billings']);
            /** @var Billing|null $billing */
            $billing = $lockedBillings->first();
            if (! $billing instanceof Billing) {
                throw new BusinessRuleException('Tidak ada tagihan aktif untuk dibatalkan pada kunjungan ini.');
            }

            $billingIds = $lockedBillings->pluck('id')->map(static fn ($id): int => (int) $id)->all();
            $activeDetails = BillingDetail::query()
                ->with('itemLink')
                ->whereIn('id_billing', $billingIds)
                ->where('status', 1)
                ->lockForUpdate()
                ->get();

            $verifiedSubtotal = 0;
            foreach ($activeDetails as $activeDetail) {
                $pricing = BillingSupport::resolveDetailPricing($activeDetail);
                $verifiedSubtotal += (int) ($pricing['subtotal'] ?? 0);
            }
            $netTotal = max(0, $verifiedSubtotal - $this->support->resolveVisitBillDiscount($lockedBillings, true));
            $hasPayment = $this->support->hasAnyRecordedPayment($lockedBillings);
            $hasNonZeroSettledHeader = $netTotal > 0
                && $lockedBillings->contains(static fn (Billing $header): bool => strtolower((string) $header->status_lunas) === 'sudah bayar');

            if ($hasPayment || $hasNonZeroSettledHeader) {
                throw new BusinessRuleException('Tagihan yang sudah dibayar tidak dapat dibatalkan langsung. Lakukan pembalikan pembayaran terlebih dahulu.');
            }

            $state = $this->support->findOrCreateVisitState($visit, $billing, $now);
            if ($state->bill_status === BillingVisitState::STATUS_CANCELLED) {
                throw new BusinessRuleException('Tagihan kunjungan ini sudah dibatalkan.');
            }

            $cancelledBillLinkIds = [];
            foreach ($activeDetails as $detail) {
                $detail->status = 0;
                $detail->deleted_at = $now;
                $detail->save();

                if ($detail->itemLink instanceof BillingItemLink) {
                    $detail->itemLink->excluded_from_bill = true;
                    $detail->itemLink->exclusion_scope = BillingItemLink::EXCLUSION_BILL;
                    $detail->itemLink->charge_reason = trim($reason);
                    $detail->itemLink->updated_at = $now;
                    $detail->itemLink->save();
                    $cancelledBillLinkIds[] = (int) $detail->itemLink->id;
                }
            }

            foreach ($lockedBillings as $activeBilling) {
                $activeBilling->status = '0';
                $activeBilling->deleted_at = $now;
                $activeBilling->save();
            }

            $state->id_billing = $billing->id;
            $state->bill_status = BillingVisitState::STATUS_CANCELLED;
            $state->cancelled_at = $now;
            $state->cancelled_by = $actor->id;
            $state->cancellation_reason = trim($reason);
            $state->version = $state->version + 1;
            $state->updated_at = $now;
            $state->save();

            $visit->cek_lunas_visit = 'belum bayar';
            $visit->cek_billing = 'Tidak';
            $visit->save();

            $this->support->audit(
                visitId: $visit->id,
                billingId: $billing->id,
                entityType: 'bill',
                entityId: $billing->id,
                action: 'cancel_bill',
                reason: trim($reason),
                before: [
                    'no_invoice' => $billing->no_invoice,
                    'status_lunas' => $billing->status_lunas,
                    'detail_count' => $activeDetails->count(),
                ],
                after: [
                    'bill_status' => BillingVisitState::STATUS_CANCELLED,
                    'status' => '0',
                    'cancelled_bill_link_ids' => $cancelledBillLinkIds,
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
