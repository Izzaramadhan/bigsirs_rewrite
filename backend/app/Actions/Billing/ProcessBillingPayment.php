<?php

namespace App\Actions\Billing;

use App\Actions\Billing\Support\BillingAuthorizer;
use App\Actions\Billing\Support\BillingSupport;
use App\Enums\GuarantorType;
use App\Exceptions\BusinessRuleException;
use App\Models\Billing\Billing;
use App\Models\Billing\BillingDetailDiscount;
use App\Models\Billing\BillingPayment;
use App\Models\Billing\BillingVisitState;
use App\Models\User;
use Carbon\Carbon;

/**
 * Memproses pembayaran penuh atau sebagian pada tagihan kunjungan rawat jalan secara atomik,
 * dengan penguncian baris kunjungan & billing, kunci idempotensi, dan riwayat pembayaran permanen.
 */
final class ProcessBillingPayment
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
                scope: 'payment',
                idempotencyKey: $payload['idempotency_key'] ?? null,
                payload: $payload,
                callback: function () use ($visit, $payload, $actor): array {
                    $now = now('Asia/Jakarta');
                    $headerResolution = $this->support->resolveVisitBillingHeaders($visit);

                    if ($headerResolution['needs_reconciliation']) {
                        throw new BusinessRuleException(
                            $headerResolution['reconciliation_reason'] ?? 'Header billing lama memerlukan rekonsiliasi kunjungan sebelum pembayaran diproses.',
                        );
                    }

                    $lockedBillings = $this->support->lockActiveBillings($headerResolution['billings']);
                    /** @var Billing|null $billing */
                    $billing = $lockedBillings->first();
                    if (! $billing instanceof Billing) {
                        throw new BusinessRuleException('Tagihan kunjungan belum terbentuk. Bentuk dan konfirmasi tagihan sebelum melakukan pembayaran.');
                    }

                    $billingIds = $lockedBillings->pluck('id')->map(static fn (mixed $id): int => (int) $id)->all();

                    $state = $this->support->findOrCreateVisitState($visit, $billing, $now);
                    if ($state->bill_status === BillingVisitState::STATUS_CANCELLED) {
                        throw new BusinessRuleException('Tagihan yang sudah dibatalkan tidak dapat dibayar.');
                    }
                    if ($state->bill_status !== BillingVisitState::STATUS_CONFIRMED) {
                        throw new BusinessRuleException('Pembayaran hanya dapat diproses setelah seluruh komponen biaya dikonfirmasi.');
                    }

                    $activeDetails = $this->support->queryVisitActiveDetails($visit, $lockedBillings, true);

                    if ($activeDetails->isEmpty()) {
                        throw new BusinessRuleException('Tagihan tidak memiliki item rincian aktif.');
                    }

                    $this->support->attachBillableOrphanDetails($visit, $billing, $activeDetails);

                    $unbilledCheck = $this->support->collectUnbilledOrderCandidates($visit, $activeDetails);
                    if ($unbilledCheck['unbilled_items'] !== []) {
                        throw new BusinessRuleException('Terdapat komponen klinis baru yang belum disinkronkan dan dikonfirmasi ulang sebelum pembayaran.');
                    }

                    $verifiedSubtotal = 0;
                    foreach ($activeDetails as $detail) {
                        $pricing = BillingSupport::resolveDetailPricing($detail);
                        if ($pricing['unit_price'] === null || $pricing['unit_price'] < 0) {
                            throw new BusinessRuleException('Terdapat item tagihan yang belum memiliki tarif valid.');
                        }
                        $verifiedSubtotal += (int) ($pricing['subtotal'] ?? 0);
                    }

                    $billDiscount = $this->support->resolveVisitBillDiscount($lockedBillings, true);
                    $netTotal = max(0, $verifiedSubtotal - $billDiscount);

                    // Jika terdapat pembayaran historis legacy sebelum billing_payments dipakai, catat saldo awal historis agar tidak hilang.
                    $existingPayments = BillingPayment::query()
                        ->whereIn('id_billing', $billingIds)
                        ->lockForUpdate()
                        ->get()
                        ->groupBy(static fn (BillingPayment $payment): int => (int) $payment->id_billing);

                    foreach ($lockedBillings->sortBy('id') as $header) {
                        $headerPayments = $existingPayments->get((int) $header->id, collect());
                        $legacyAmounts = BillingSupport::resolveLegacyHeaderAmounts($header);
                        if ($headerPayments->isEmpty() && $legacyAmounts['paid'] > 0) {
                            $legacyPaid = $legacyAmounts['paid'];
                            $legacyTendered = $legacyAmounts['tendered'];
                            $legacyChange = $legacyAmounts['change'];
                            BillingPayment::create([
                                'id_visit' => $visit->id,
                                'id_billing' => $header->id,
                                'payment_number' => $this->support->nextPaymentSequenceNumber('PAY-LGC', 'payment_number', $now),
                                'receipt_number' => $this->support->nextPaymentSequenceNumber('SALDO-LGC', 'receipt_number', $now),
                                'payment_method' => 'Tunai',
                                'payment_method_code' => BillingPayment::METHOD_CODES['Tunai'],
                                'bill_total_snapshot' => $netTotal,
                                'remaining_before' => $netTotal,
                                'amount' => $legacyPaid,
                                'tendered_amount' => $legacyTendered,
                                'change_amount' => $legacyChange,
                                'remaining_after' => max(0, $netTotal - $legacyPaid),
                                'payment_date' => $header->created_at,
                                'notes' => 'Saldo pembayaran historis sebelum migrasi buku kasir',
                                'status' => BillingPayment::STATUS_POSTED,
                                'id_user' => (int) ($header->id_user ?? $actor->id),
                                'cashier_name' => 'Kasir Historis',
                                'created_at' => $now,
                                'updated_at' => $now,
                            ]);
                        }
                    }

                    $postedPaid = (int) BillingPayment::query()
                        ->whereIn('id_billing', $billingIds)
                        ->where('status', BillingPayment::STATUS_POSTED)
                        ->lockForUpdate()
                        ->sum('amount');
                    $orphanPaidAmount = BillingSupport::sumPaidOrphanDetails($activeDetails);

                    $remainingBefore = max(0, $netTotal - ($postedPaid + $orphanPaidAmount));
                    if ($remainingBefore <= 0) {
                        throw new BusinessRuleException('Tagihan kunjungan ini sudah lunas.');
                    }

                    $guarantor = $visit->admission?->guarantor;
                    $guarantorType = 'UMUM';
                    if ($guarantor !== null) {
                        $guarantorType = $guarantor->type instanceof GuarantorType
                            ? $guarantor->type->value
                            : (string) ($guarantor->jenis_asuransi ?: 'UMUM');
                    }

                    if ($state->guarantor_claim_status === BillingVisitState::CLAIM_VERIFIED && strtoupper($guarantorType) !== 'UMUM') {
                        throw new BusinessRuleException('Seluruh sisa tagihan sudah dialokasikan ke penjamin terverifikasi (kewajiban pasien Rp 0).');
                    }

                    $amount = (int) $payload['amount'];
                    if ($amount <= 0) {
                        throw new BusinessRuleException('Nominal pembayaran harus lebih besar dari Rp 0.');
                    }
                    if ($amount > $remainingBefore) {
                        throw new BusinessRuleException('Nominal pembayaran melebihi sisa tagihan yang harus dibayar.');
                    }

                    $method = (string) $payload['payment_method'];
                    $tenderedAmount = array_key_exists('tendered_amount', $payload) && $payload['tendered_amount'] !== null
                        ? (int) $payload['tendered_amount']
                        : $amount;

                    if ($tenderedAmount < $amount) {
                        throw new BusinessRuleException('Nominal uang diterima tidak boleh lebih kecil dari nominal pembayaran.');
                    }
                    if ($method !== 'Tunai' && $tenderedAmount !== $amount) {
                        throw new BusinessRuleException('Uang kembalian hanya berlaku untuk metode pembayaran Tunai.');
                    }

                    $changeAmount = $tenderedAmount - $amount;
                    $remainingAfter = max(0, $remainingBefore - $amount);

                    $paymentDate = ! empty($payload['payment_date'])
                        ? Carbon::parse((string) $payload['payment_date'], 'Asia/Jakarta')
                        : $now;

                    $nextChecklist = ((int) BillingDetailDiscount::query()
                        ->where('id_billing', $billing->id)
                        ->lockForUpdate()
                        ->max('checklist_ke')) + 1;

                    $discountRecord = BillingDetailDiscount::create([
                        'id_billing' => $billing->id,
                        'diskon_total' => $billDiscount,
                        'harga_total' => $verifiedSubtotal,
                        'total_bayar' => $tenderedAmount,
                        'sisa_bayar' => $remainingAfter,
                        'catatan' => ! empty($payload['notes']) ? trim((string) $payload['notes']) : null,
                        'status' => '1',
                        'checklist_ke' => $nextChecklist,
                        'cara_bayar' => BillingPayment::LEGACY_METHODS[$method] ?? strtolower($method),
                        'tgl_transaksi' => $paymentDate->format('Y-m-d H:i:s'),
                        'no_invoice' => $billing->no_invoice,
                        'created_at' => $now,
                    ]);

                    $paymentNumber = $this->support->nextPaymentSequenceNumber('PAY', 'payment_number', $paymentDate);
                    $receiptNumber = $this->support->nextPaymentSequenceNumber('KWT', 'receipt_number', $paymentDate);

                    $payment = BillingPayment::create([
                        'id_visit' => $visit->id,
                        'id_billing' => $billing->id,
                        'id_discount_record' => $discountRecord->id,
                        'payment_number' => $paymentNumber,
                        'receipt_number' => $receiptNumber,
                        'payment_method' => $method,
                        'payment_method_code' => BillingPayment::METHOD_CODES[$method] ?? 1,
                        'reference_number' => ! empty($payload['reference_number']) ? trim((string) $payload['reference_number']) : null,
                        'bill_total_snapshot' => $netTotal,
                        'remaining_before' => $remainingBefore,
                        'amount' => $amount,
                        'tendered_amount' => $tenderedAmount,
                        'change_amount' => $changeAmount,
                        'remaining_after' => $remainingAfter,
                        'payment_date' => $paymentDate,
                        'notes' => ! empty($payload['notes']) ? trim((string) $payload['notes']) : null,
                        'status' => BillingPayment::STATUS_POSTED,
                        'id_user' => $actor->id,
                        'cashier_name' => $actor->nama,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);

                    // Pastikan $billing->id_visit & diskon historis tiap header tersimpan pada header yang diproses Rewrite.
                    if ($billing->id_visit === null) {
                        $billing->id_visit = $visit->id;
                    }
                    $billing->save();

                    foreach ($lockedBillings as $header) {
                        if ((int) ($header->diskon ?? 0) === 0) {
                            $headerLegacyDiscount = (int) BillingDetailDiscount::query()
                                ->where('id_billing', $header->id)
                                ->where('status', '1')
                                ->whereNotExists(static function ($sub): void {
                                    $sub->selectRaw('1')
                                        ->from('billing_payments as bp')
                                        ->whereColumn('bp.id_discount_record', 'trx_billing_detail_diskon.id');
                                })
                                ->lockForUpdate()
                                ->sum('diskon_total');
                            if ($headerLegacyDiscount > 0) {
                                $header->diskon = $headerLegacyDiscount;
                                $header->save();
                            }
                        }
                    }

                    foreach ($activeDetails as $detail) {
                        if (BillingSupport::isOrphanPaidDetail($detail)) {
                            continue;
                        }

                        if ($detail->id_billing_detail_diskon === null) {
                            $detail->id_billing_detail_diskon = $discountRecord->id;
                            $detail->save();
                        }
                    }

                    $this->support->recalculateAndSyncBalances($billing, $visit, $now);

                    $this->support->audit(
                        visitId: $visit->id,
                        billingId: $billing->id,
                        entityType: 'payment',
                        entityId: $payment->id,
                        action: 'payment',
                        reason: ! empty($payload['notes']) ? trim((string) $payload['notes']) : "Pembayaran {$method} sebesar Rp ".number_format($amount, 0, ',', '.'),
                        before: ['remaining_balance' => $remainingBefore, 'paid_amount' => $postedPaid],
                        after: [
                            'payment_id' => $payment->id,
                            'payment_number' => $paymentNumber,
                            'receipt_number' => $receiptNumber,
                            'method' => $method,
                            'amount' => $amount,
                            'tendered_amount' => $tenderedAmount,
                            'change_amount' => $changeAmount,
                            'remaining_balance' => $remainingAfter,
                        ],
                    );

                    return ['payment_id' => $payment->id];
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
            'payment_id' => $outcome['payload']['payment_id'] ?? null,
            'billing' => $this->reconciler->reconcile($freshVisit, includeItems: true, readOnlyContext: false),
        ];
    }
}
