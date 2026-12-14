<?php

namespace App\Actions\Billing;

use App\Actions\Billing\Support\BillingAuthorizer;
use App\Actions\Billing\Support\BillingSupport;
use App\Exceptions\BusinessRuleException;
use App\Models\Billing\Billing;
use App\Models\Billing\BillingDetail;
use App\Models\Billing\BillingItemLink;
use App\Models\Billing\BillingVisitState;
use App\Models\MasterData\MedicalProcedure;
use App\Models\User;

/**
 * Menambahkan komponen biaya tambahan yang diizinkan (`ADM`, `AMB`, atau `TDK` referensi master)
 * ke tagihan kunjungan yang belum lunas / belum dikunci konfirmasi.
 */
final class AddBillingCharge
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
                scope: 'add_charge',
                idempotencyKey: $payload['idempotency_key'] ?? null,
                payload: $payload,
                callback: function () use ($visit, $payload, $actor): array {
                    $now = now('Asia/Jakarta');
                    $headerResolution = $this->support->resolveVisitBillingHeaders($visit);

                    if ($headerResolution['needs_reconciliation']) {
                        throw new BusinessRuleException(
                            $headerResolution['reconciliation_reason'] ?? 'Header billing lama memerlukan rekonsiliasi sebelum ditambah komponen.',
                        );
                    }

                    $state = BillingVisitState::query()
                        ->where('id_visit', $visit->id)
                        ->lockForUpdate()
                        ->first();

                    $lockedBillings = $this->support->lockActiveBillings($headerResolution['billings']);
                    /** @var Billing|null $billing */
                    $billing = $lockedBillings->first();
                    $reopenedFromCancelled = $state instanceof BillingVisitState
                        && $state->bill_status === BillingVisitState::STATUS_CANCELLED
                        && ! $billing instanceof Billing;

                    if ($state instanceof BillingVisitState && $state->bill_status === BillingVisitState::STATUS_CONFIRMED) {
                        throw new BusinessRuleException('Tagihan sudah dikonfirmasi. Komponen baru tidak dapat ditambahkan setelah konfirmasi kecuali tagihan dibuka ulang.');
                    }

                    if (
                        $this->support->hasAnyRecordedPayment($lockedBillings)
                        || $lockedBillings->contains(static fn (Billing $header): bool => strtolower((string) $header->status_lunas) === 'sudah bayar')
                    ) {
                        throw new BusinessRuleException('Tagihan yang sudah memiliki pembayaran tidak dapat ditambah komponen baru sebelum pembalikan.');
                    }

                    $jenis = strtoupper((string) $payload['jenis']);
                    $procedure = null;
                    $refId = null;
                    $code = trim((string) ($payload['code'] ?? ''));
                    $name = trim((string) $payload['name']);
                    $price = (int) $payload['price'];
                    $qty = max(1, (int) $payload['qty']);
                    $discount = max(0, (int) ($payload['discount'] ?? 0));

                    if ($jenis === 'TDK' && ! empty($payload['procedure_id'])) {
                        $procedure = MedicalProcedure::query()
                            ->whereKey((int) $payload['procedure_id'])
                            ->where('status', '1')
                            ->lockForUpdate()
                            ->first();

                        if (! $procedure instanceof MedicalProcedure || $procedure->harga === null || $procedure->harga < 0) {
                            throw new BusinessRuleException('Tarif tindakan referensi tidak ditemukan atau tidak aktif.');
                        }

                        $refId = $procedure->id;
                        $code = (string) ($procedure->kode ?? '');
                        $name = $procedure->nama;
                        $price = (int) round((float) $procedure->harga);
                    }

                    $gross = $price * $qty;
                    if ($gross > 2_000_000_000) {
                        throw new BusinessRuleException('Subtotal item melebihi batas nominal yang dapat disimpan.');
                    }
                    if ($discount > $gross) {
                        throw new BusinessRuleException('Diskon item tidak boleh melebihi subtotal kotor item.');
                    }

                    if ($reopenedFromCancelled) {
                        $this->support->clearCancellationExclusions($visit, $state);
                    }

                    if (! $billing instanceof Billing) {
                        $billing = Billing::create([
                            'id_admisi' => $visit->id_admisi,
                            'id_visit' => $visit->id,
                            'no_invoice' => $this->support->generateInvoiceNumber($visit, $now),
                            'status_lunas' => 'belum bayar',
                            'status' => '1',
                            'diskon' => 0,
                            'bayar' => 0,
                            'total_bayar' => 0,
                            'kembali' => 0,
                            'created_at' => $now,
                        ]);
                    }

                    $subTotal = max(0, $gross - $discount);
                    $detail = BillingDetail::create([
                        'id_billing' => $billing->id,
                        'id_visit' => $visit->id,
                        'jenis' => $jenis,
                        'ref_id' => $refId,
                        'kode' => $code,
                        'nama' => $name,
                        'harga' => $price,
                        'jumlah_item' => $qty,
                        'total' => $gross,
                        'diskon' => $discount,
                        'sub_total' => $subTotal,
                        'status_lunas' => 'belum bayar',
                        'status' => 1,
                        'created_at' => $now,
                    ]);

                    BillingItemLink::create([
                        'id_visit' => $visit->id,
                        'id_billing' => $billing->id,
                        'id_billing_detail' => $detail->id,
                        'source_table' => 'manual_charge',
                        'source_id' => $procedure?->id,
                        'source_group_id' => null,
                        'excluded_from_bill' => false,
                        'charge_reason' => trim((string) $payload['reason']),
                        'created_by' => $actor->id,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);

                    if ($reopenedFromCancelled) {
                        $this->support->reopenVisitStateFromCancelled($state, $billing, $now);
                    }

                    $this->support->recalculateAndSyncBalances($billing, $visit, $now);

                    $this->support->audit(
                        visitId: $visit->id,
                        billingId: $billing->id,
                        entityType: 'detail',
                        entityId: $detail->id,
                        action: 'add_charge',
                        reason: trim((string) $payload['reason']),
                        after: [
                            'jenis' => $jenis,
                            'kode' => $code,
                            'nama' => $name,
                            'qty' => $qty,
                            'price' => $price,
                            'discount' => $discount,
                            'subtotal' => $subTotal,
                        ],
                    );

                    return ['detail_id' => $detail->id];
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
