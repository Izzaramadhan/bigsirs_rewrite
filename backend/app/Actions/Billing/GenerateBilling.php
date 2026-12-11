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
 * Membentuk atau menyinkronkan tagihan (`trx_billing` + `trx_billing_detail`)
 * untuk satu kunjungan rawat jalan dari komponen order klinis yang layak ditagihkan.
 */
final class GenerateBilling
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
                scope: 'generate',
                idempotencyKey: $payload['idempotency_key'] ?? null,
                payload: $payload,
                callback: function () use ($visit, $actor): array {
                    $now = now('Asia/Jakarta');
                    $headerResolution = $this->support->resolveVisitBillingHeaders($visit);

                    if ($headerResolution['needs_reconciliation']) {
                        throw new BusinessRuleException(
                            $headerResolution['reconciliation_reason'] ?? 'Header billing lama memerlukan rekonsiliasi kunjungan sebelum diproses.',
                        );
                    }

                    $state = BillingVisitState::query()
                        ->where('id_visit', $visit->id)
                        ->lockForUpdate()
                        ->first();

                    /** @var Billing|null $billing */
                    $billing = $headerResolution['billings']->first();

                    if ($state instanceof BillingVisitState && $state->bill_status === BillingVisitState::STATUS_CANCELLED && $billing === null) {
                        throw new BusinessRuleException('Tagihan kunjungan ini telah dibatalkan. Tidak dapat membentuk tagihan ulang pada status Dibatalkan.');
                    }

                    if ($billing instanceof Billing && strtolower((string) $billing->status_lunas) === 'sudah bayar') {
                        throw new BusinessRuleException('Tagihan yang sudah lunas tidak dapat disinkronkan ulang.');
                    }

                    $activeDetails = $this->support->collectActiveVisitDetails($visit, $headerResolution['billings'], false);
                    $candidatesResult = $this->support->collectUnbilledOrderCandidates($visit, $activeDetails);
                    $unbilled = $candidatesResult['unbilled_items'];

                    $pricedCandidates = array_values(array_filter(
                        $unbilled,
                        static fn (array $item): bool => (bool) ($item['is_verified_price'] ?? false),
                    ));
                    $unpricedCandidatesCount = count($unbilled) - count($pricedCandidates);

                    if (! $billing instanceof Billing && $pricedCandidates === []) {
                        $msg = $unpricedCandidatesCount > 0
                            ? "Belum ada item bertarif yang dapat dibentuk menjadi tagihan ({$unpricedCandidatesCount} item belum memiliki tarif)."
                            : 'Belum ada layanan atau order klinis yang dapat dibentuk menjadi tagihan kunjungan.';

                        throw new BusinessRuleException($msg);
                    }

                    $createdHeader = false;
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
                        $createdHeader = true;
                    } elseif ($billing->id_visit === null) {
                        $billing->id_visit = $visit->id;
                        if (trim((string) ($billing->no_invoice ?? '')) === '') {
                            $billing->no_invoice = $this->support->generateInvoiceNumber($visit, $now);
                        }
                        $billing->save();
                    } elseif (trim((string) ($billing->no_invoice ?? '')) === '') {
                        $billing->no_invoice = $this->support->generateInvoiceNumber($visit, $now);
                        $billing->save();
                    }

                    $insertedIds = [];
                    foreach ($pricedCandidates as $cand) {
                        $qty = max(1, (int) ($cand['qty'] ?? 1));
                        $price = max(0, (int) ($cand['price'] ?? 0));
                        $discount = max(0, (int) ($cand['discount'] ?? 0));
                        $gross = $qty * $price;
                        $subTotal = max(0, $gross - $discount);

                        $detail = BillingDetail::create([
                            'id_billing' => $billing->id,
                            'id_visit' => $visit->id,
                            'jenis' => $cand['jenis'],
                            'ref_id' => $cand['ref_id'] ?? null,
                            'ref_id_trx_tindakan' => $cand['ref_id_trx_tindakan'] ?? null,
                            'ref_id_trx_lab' => $cand['ref_id_trx_lab'] ?? null,
                            'id_trx_resep' => $cand['id_trx_resep'] ?? null,
                            'kode' => (string) ($cand['code'] ?? ''),
                            'nama' => (string) ($cand['name'] ?? 'Layanan Klinis'),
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
                            'source_table' => (string) $cand['source_table'],
                            'source_id' => $cand['source_id'] ?? null,
                            'source_group_id' => $cand['source_group_id'] ?? null,
                            'excluded_from_bill' => false,
                            'created_by' => $actor->id,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ]);

                        $insertedIds[] = $detail->id;
                    }

                    $state = $this->support->findOrCreateVisitState($visit, $billing, $now);
                    if ($insertedIds !== [] && $state->bill_status === BillingVisitState::STATUS_CONFIRMED) {
                        $state->bill_status = BillingVisitState::STATUS_OPEN;
                        $state->confirmed_at = null;
                        $state->confirmed_by = null;
                        $state->save();
                    }

                    $this->support->recalculateAndSyncBalances($billing, $visit, $now);

                    $this->support->audit(
                        visitId: $visit->id,
                        billingId: $billing->id,
                        entityType: 'bill',
                        entityId: $billing->id,
                        action: 'generate',
                        reason: $createdHeader ? 'Pembentukan tagihan rawat jalan dari komponen order kunjungan.' : 'Sinkronisasi item order ke tagihan kunjungan.',
                        after: [
                            'no_invoice' => $billing->no_invoice,
                            'inserted_detail_count' => count($insertedIds),
                            'skipped_unpriced_count' => $unpricedCandidatesCount,
                        ],
                    );

                    return [
                        'visit_id' => $visit->id,
                        'billing_id' => $billing->id,
                        'inserted_count' => count($insertedIds),
                        'skipped_unpriced_count' => $unpricedCandidatesCount,
                    ];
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
            'inserted_count' => $outcome['payload']['inserted_count'] ?? 0,
            'skipped_unpriced_count' => $outcome['payload']['skipped_unpriced_count'] ?? 0,
            'billing' => $this->reconciler->reconcile($freshVisit, includeItems: true, readOnlyContext: false),
        ];
    }
}
