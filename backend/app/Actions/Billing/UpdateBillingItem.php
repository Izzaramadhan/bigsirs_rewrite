<?php

namespace App\Actions\Billing;

use App\Actions\Billing\Support\BillingAuthorizer;
use App\Actions\Billing\Support\BillingSupport;
use App\Exceptions\BusinessRuleException;
use App\Models\Billing\Billing;
use App\Models\Billing\BillingDetail;
use App\Models\Billing\BillingVisitState;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;

/**
 * Mengoreksi kuantitas, tarif, atau diskon pada satu komponen `trx_billing_detail`
 * sebelum tagihan dikonfirmasi dan sebelum ada pembayaran, dengan alasan wajib.
 */
final class UpdateBillingItem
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
    public function handle(int $visitId, int $detailId, array $payload, User $actor): array
    {
        $this->authorizer->authorize($actor, BillingAuthorizer::OP_WRITE);

        $this->support->transaction(function () use ($visitId, $detailId, $payload): void {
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
                    $headerResolution['reconciliation_reason'] ?? 'Header billing lama memerlukan rekonsiliasi sebelum dikoreksi.',
                );
            }

            $lockedBillings = $this->support->lockActiveBillings($headerResolution['billings']);
            /** @var Billing|null $billing */
            $billing = $lockedBillings->first();
            $detail = BillingDetail::query()
                ->with('billing')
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
                throw new BusinessRuleException('Tagihan kunjungan sudah dibatalkan dan tidak dapat dikoreksi.');
            }
            if ($state instanceof BillingVisitState && $state->bill_status === BillingVisitState::STATUS_CONFIRMED) {
                throw new BusinessRuleException('Komponen pada tagihan yang sudah dikonfirmasi tidak dapat dikoreksi sebelum pembatalan konfirmasi/pembalikan.');
            }
            if (
                $this->support->hasAnyRecordedPayment($billingsToCheck)
                || $billingsToCheck->contains(static fn (Billing $header): bool => strtolower((string) $header->status_lunas) === 'sudah bayar')
                || in_array(strtolower((string) ($detail->status_lunas ?? '')), ['sudah bayar', 'kurang bayar'], true)
            ) {
                throw new BusinessRuleException('Komponen tagihan yang sudah memiliki pembayaran tidak boleh diubah langsung.');
            }

            $billing = $targetBilling;

            $before = [
                'qty' => max(1, (int) ($detail->jumlah_item ?? 1)),
                'price' => $detail->harga !== null ? (int) round((float) $detail->harga) : 0,
                'discount' => max(0, (int) ($detail->diskon ?? 0)),
                'subtotal' => max(0, (int) $detail->sub_total),
            ];

            if ($detail->harga === null && (! array_key_exists('price', $payload) || $payload['price'] === null)) {
                throw new BusinessRuleException('Komponen belum memiliki tarif. Wajib mengisi harga satuan yang valid.');
            }

            $newQty = array_key_exists('qty', $payload) && $payload['qty'] !== null
                ? max(1, (int) $payload['qty'])
                : $before['qty'];
            $newPrice = array_key_exists('price', $payload) && $payload['price'] !== null
                ? max(0, (int) $payload['price'])
                : $before['price'];
            $newDiscount = array_key_exists('discount', $payload) && $payload['discount'] !== null
                ? max(0, (int) $payload['discount'])
                : $before['discount'];

            $gross = $newQty * $newPrice;
            if ($gross > 2_000_000_000) {
                throw new BusinessRuleException('Subtotal item melebihi batas nominal yang dapat disimpan.');
            }
            if ($newDiscount > $gross) {
                throw new BusinessRuleException('Diskon item tidak boleh melebihi subtotal kotor item.');
            }

            $newSubtotal = max(0, $gross - $newDiscount);

            $detail->jumlah_item = $newQty;
            $detail->harga = $newPrice;
            $detail->total = $gross;
            $detail->diskon = $newDiscount;
            $detail->sub_total = $newSubtotal;
            if ($detail->id_visit === null) {
                $detail->id_visit = $visit->id;
            }
            $detail->save();

            if ($billing instanceof Billing) {
                $this->support->recalculateAndSyncBalances($billing, $visit, $now);
            }

            $this->support->audit(
                visitId: $visit->id,
                billingId: $billing instanceof Billing ? $billing->id : $detail->id_billing,
                entityType: 'detail',
                entityId: $detail->id,
                action: 'update_item',
                reason: trim((string) $payload['reason']),
                before: $before,
                after: [
                    'qty' => $newQty,
                    'price' => $newPrice,
                    'discount' => $newDiscount,
                    'subtotal' => $newSubtotal,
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
