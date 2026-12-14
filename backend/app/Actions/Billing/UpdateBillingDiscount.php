<?php

namespace App\Actions\Billing;

use App\Actions\Billing\Support\BillingAuthorizer;
use App\Actions\Billing\Support\BillingSupport;
use App\Exceptions\BusinessRuleException;
use App\Models\Billing\Billing;
use App\Models\Billing\BillingDetail;
use App\Models\Billing\BillingDetailDiscount;
use App\Models\Billing\BillingVisitState;
use App\Models\User;

/**
 * Mengatur diskon tingkat tagihan (`trx_billing.diskon`) secara terpisah dari diskon item
 * agar tidak terjadi penghitungan ganda.
 */
final class UpdateBillingDiscount
{
    public function __construct(
        private readonly BillingSupport $support,
        private readonly BillingAuthorizer $authorizer,
        private readonly BillingReconciler $reconciler,
    ) {}

    /** @return array<string, mixed> */
    public function handle(int $visitId, int $discount, string $reason, User $actor): array
    {
        $this->authorizer->authorize($actor, BillingAuthorizer::OP_WRITE);

        $this->support->transaction(function () use ($visitId, $discount, $reason): void {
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
                    $headerResolution['reconciliation_reason'] ?? 'Header billing lama memerlukan rekonsiliasi sebelum mengubah diskon tagihan.',
                );
            }

            $lockedBillings = $this->support->lockActiveBillings($headerResolution['billings']);
            /** @var Billing|null $billing */
            $billing = $lockedBillings->first();
            if (! $billing instanceof Billing) {
                throw new BusinessRuleException('Bentuk tagihan terlebih dahulu sebelum memberikan diskon tagihan.');
            }

            $state = BillingVisitState::query()
                ->where('id_visit', $visit->id)
                ->lockForUpdate()
                ->first();

            if ($state instanceof BillingVisitState && $state->bill_status === BillingVisitState::STATUS_CANCELLED) {
                throw new BusinessRuleException('Tagihan yang sudah dibatalkan tidak dapat diberi diskon.');
            }
            if ($state instanceof BillingVisitState && $state->bill_status === BillingVisitState::STATUS_CONFIRMED) {
                throw new BusinessRuleException('Diskon tagihan tidak dapat diubah setelah komponen tagihan dikonfirmasi.');
            }
            if (
                $this->support->hasAnyRecordedPayment($lockedBillings)
                || $lockedBillings->contains(static fn (Billing $header): bool => strtolower((string) $header->status_lunas) === 'sudah bayar')
            ) {
                throw new BusinessRuleException('Tagihan yang sudah memiliki pembayaran tidak boleh diubah diskonnya secara langsung.');
            }

            $billingIds = $lockedBillings->pluck('id')->map(static fn (mixed $id): int => (int) $id)->all();
            $activeDetails = BillingDetail::query()
                ->whereIn('id_billing', $billingIds)
                ->where('status', 1)
                ->lockForUpdate()
                ->get();

            $verifiedSubtotal = 0;
            foreach ($activeDetails as $detail) {
                $pricing = BillingSupport::resolveDetailPricing($detail);
                $verifiedSubtotal += (int) ($pricing['subtotal'] ?? 0);
            }

            if ($discount < 0 || $discount > $verifiedSubtotal) {
                throw new BusinessRuleException('Diskon tagihan tidak boleh negatif atau melebihi subtotal item setelah diskon item.');
            }

            // Diskon tingkat tagihan di UI/API merepresentasikan total diskon kunjungan;
            // konsolidasikan pada header utama dan nolkan header/catatan diskon mandiri lainnya agar tidak terjumlah ganda.
            $beforeDiscount = $this->support->resolveVisitBillDiscount($lockedBillings, true);
            $billing->diskon = $discount;
            $billing->save();

            foreach ($lockedBillings as $otherHeader) {
                if ((int) $otherHeader->id !== (int) $billing->id && (int) ($otherHeader->diskon ?? 0) !== 0) {
                    $otherHeader->diskon = 0;
                    $otherHeader->save();
                }
            }

            BillingDetailDiscount::query()
                ->whereIn('id_billing', $billingIds)
                ->where('status', '1')
                ->whereNotExists(static function ($sub): void {
                    $sub->selectRaw('1')
                        ->from('billing_payments as bp')
                        ->whereColumn('bp.id_discount_record', 'trx_billing_detail_diskon.id');
                })
                ->update(['status' => '0', 'deleted_at' => $now]);

            $this->support->recalculateAndSyncBalances($billing, $visit, $now);

            $this->support->audit(
                visitId: $visit->id,
                billingId: $billing->id,
                entityType: 'discount',
                entityId: $billing->id,
                action: 'update_discount',
                reason: trim($reason),
                before: ['bill_discount' => $beforeDiscount],
                after: ['bill_discount' => $discount, 'net_total' => max(0, $verifiedSubtotal - $discount)],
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
