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

            /** @var Billing|null $billing */
            $billing = $headerResolution['billings']->first();
            $detail = BillingDetail::query()
                ->with('billing')
                ->whereKey($detailId)
                ->where('status', 1)
                ->lockForUpdate()
                ->first();

            $belongsToVisit = $detail instanceof BillingDetail
                && (
                    (int) $detail->id_visit === (int) $visit->id
                    || ($detail->id_visit === null && $billing instanceof Billing && (int) $detail->id_billing === (int) $billing->id)
                );

            if (! $detail instanceof BillingDetail || ! $belongsToVisit) {
                throw (new ModelNotFoundException)->setModel(BillingDetail::class, [$detailId]);
            }

            if (! $billing instanceof Billing && $detail->billing instanceof Billing && $detail->billing->isActive()) {
                $billing = Billing::query()->whereKey($detail->billing->id)->lockForUpdate()->first();
            }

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
            if (($billing instanceof Billing && $this->support->hasRecordedPayment($billing)) || strtolower((string) ($detail->status_lunas ?? '')) === 'sudah bayar') {
                throw new BusinessRuleException('Komponen tagihan yang sudah memiliki pembayaran tidak boleh diubah langsung.');
            }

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
