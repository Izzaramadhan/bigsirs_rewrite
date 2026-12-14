<?php

namespace App\Actions\Billing;

use App\Actions\Billing\Support\BillingAuthorizer;
use App\Actions\Billing\Support\BillingSupport;
use App\Enums\GuarantorType;
use App\Models\Admission\Admission;
use App\Models\Admission\Queue;
use App\Models\Admission\Visit;
use App\Models\Billing\Billing;
use App\Models\Billing\BillingAuditLog;
use App\Models\Billing\BillingDetail;
use App\Models\Billing\BillingDetailDiscount;
use App\Models\Billing\BillingPayment;
use App\Models\Billing\BillingVisitState;
use App\Models\Examination\PrescriptionOrder;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Merekonsiliasi tagihan kunjungan (`trx_visit`) dari `trx_billing`,
 * `trx_billing_detail`, `trx_billing_detail_diskon`, `billing_visit_states`,
 * `billing_payments`, serta order klinis (`trx_tindakan`, `trx_resep`, `trx_lab`, `trx_rad`).
 */
final class BillingReconciler
{
    public function __construct(
        private readonly BillingSupport $support,
        private readonly BillingAuthorizer $authorizer,
    ) {}

    /** @return array<int, string> */
    public static function relations(): array
    {
        return BillingSupport::relations();
    }

    /** @return array<string, mixed> */
    public function reconcile(Visit $visit, bool $includeItems = false, bool $readOnlyContext = false): array
    {
        $admission = $visit->admission instanceof Admission ? $visit->admission : null;
        $patient = $admission?->patient;
        $person = $patient?->person;
        $guarantor = $admission?->guarantor;
        $polyclinic = $visit->polyclinic;
        $doctorPerson = $visit->doctor?->person;

        $headerResolution = $this->support->resolveVisitBillingHeaders($visit);
        /** @var Collection<int, Billing> $billings */
        $billings = $headerResolution['billings'];
        /** @var Collection<int, Billing> $ambiguousBillings */
        $ambiguousBillings = $headerResolution['ambiguous_billings'];
        $needsReconciliation = $headerResolution['needs_reconciliation'];
        /** @var Billing|null $primaryBilling */
        $primaryBilling = $billings->first();

        $visitState = $visit->relationLoaded('billingVisitState') && $visit->billingVisitState instanceof BillingVisitState
            ? $visit->billingVisitState
            : null;
        $reconciliationReason = $headerResolution['reconciliation_reason'];
        $ambiguousCancellationItems = $needsReconciliation
            ? $this->support->collectAmbiguousCancellationItems($visit, $visitState)
            : [];

        $billingDetails = $this->support->collectActiveVisitDetails($visit, $billings, $needsReconciliation);

        $displayTime = ($primaryBilling !== null ? $primaryBilling->tgl_transaksi : null)
            ?? ($admission !== null ? $admission->waktu_admisi : null)
            ?? $visit->waktu_mulai_periksa
            ?? $visit->created_at;
        $serviceDate = $displayTime->format('Y-m-d');
        $serviceTime = $admission !== null && $admission->waktu_admisi !== null
            ? $admission->waktu_admisi->format('H:i').' WIB'
            : $displayTime->format('H:i').' WIB';

        $birthDate = $person?->tgl_lahir?->format('Y-m-d');
        $age = $person?->tgl_lahir?->age;

        $queue = $visit->queue instanceof Queue
            ? $visit->queue
            : ($admission?->queue instanceof Queue ? $admission->queue : null);
        $queueNumber = $queue?->no_antrian ?: '—';

        $isConfirmedBill = $visitState?->bill_status === BillingVisitState::STATUS_CONFIRMED;
        $isCancelledBill = $this->isBillCancelled($visit, $visitState, $primaryBilling, $needsReconciliation);

        $billingIds = $billings->pluck('id')->map(static fn (mixed $id): int => (int) $id)->all();
        $allPayments = ($visit->relationLoaded('billingPayments') ? $visit->billingPayments : collect())
            ->filter(static fn (BillingPayment $p): bool => $billingIds === [] || in_array((int) $p->id_billing, $billingIds, true))
            ->values();
        $postedPayments = $allPayments->where('status', BillingPayment::STATUS_POSTED)->values();

        $recordedPaidAmount = 0;
        $recordedTenderedAmount = 0;
        $recordedChange = 0;
        if ($billings->isEmpty()) {
            $recordedPaidAmount = (int) $postedPayments->sum('amount');
            $recordedTenderedAmount = (int) $postedPayments->sum('tendered_amount');
            $recordedChange = (int) $postedPayments->sum('change_amount');
        } else {
            foreach ($billings as $b) {
                $headerPayments = $allPayments->where('id_billing', (int) $b->id);
                $headerPosted = $headerPayments->where('status', BillingPayment::STATUS_POSTED);
                if ($headerPosted->isNotEmpty()) {
                    $recordedPaidAmount += (int) $headerPosted->sum('amount');
                    $recordedTenderedAmount += (int) $headerPosted->sum('tendered_amount');
                    $recordedChange += (int) $headerPosted->sum('change_amount');
                } elseif ($headerPayments->where('status', BillingPayment::STATUS_REVERSED)->isNotEmpty()) {
                    // Semua pembayaran buku kasir pada header ini sudah dibalik (reversed).
                    $recordedPaidAmount += 0;
                    $recordedTenderedAmount += 0;
                    $recordedChange += 0;
                } else {
                    // Kompatibilitas data historis/seeder lama tanpa tabel billing_payments.
                    $legacy = BillingSupport::resolveLegacyHeaderAmounts($b);
                    $recordedPaidAmount += $legacy['paid'];
                    $recordedTenderedAmount += $legacy['tendered'];
                    $recordedChange += $legacy['change'];
                }
            }
        }

        $orphanPaidAmount = BillingSupport::sumPaidOrphanDetails($billingDetails);
        if ($orphanPaidAmount > 0) {
            $recordedPaidAmount += $orphanPaidAmount;
            $recordedTenderedAmount += $orphanPaidAmount;
        }

        $canMutateDetail = ! $readOnlyContext
            && ! $isConfirmedBill
            && ! $isCancelledBill
            && ! $needsReconciliation
            && $recordedPaidAmount === 0;

        $items = [];
        $grossSubtotal = 0;
        $detailDiscountTotal = 0;
        $verifiedSubtotal = 0;
        $billedCount = 0;

        foreach ($billingDetails as $detail) {
            $billedCount++;
            $jenis = strtoupper((string) ($detail->jenis ?? 'TDK'));
            $pricing = BillingSupport::resolveDetailPricing($detail);
            $qty = $pricing['qty'];
            $unitPrice = $pricing['unit_price'];
            $hasValidPrice = $unitPrice !== null;
            $discount = $pricing['discount'];
            $gross = $pricing['gross'];
            $subtotal = $pricing['subtotal'];
            $link = $detail->relationLoaded('itemLink') ? $detail->itemLink : null;

            if ($hasValidPrice) {
                $grossSubtotal += (int) $gross;
                $detailDiscountTotal += $discount;
                $verifiedSubtotal += (int) $subtotal;
            }

            $priceStage = ! $hasValidPrice
                ? 'unpriced'
                : ($isConfirmedBill || $link?->confirmed_at !== null ? 'confirmed' : 'snapshot');

            $items[] = [
                'id' => 'BD-'.$detail->id,
                'source' => 'trx_billing_detail',
                'billing_detail_id' => (int) $detail->id,
                'billing_id' => $detail->id_billing,
                'order_date' => $detail->created_at->format('Y-m-d'),
                'jenis' => $jenis,
                'code' => (string) ($detail->kode ?? ''),
                'name' => (string) ($detail->nama ?? '-'),
                'qty' => $qty,
                'price' => $unitPrice,
                'gross_amount' => $gross,
                'discount' => $discount,
                'discount_percent' => 0,
                'subtotal' => $subtotal,
                'harga_jaspel' => $detail->harga_jaspel,
                'is_verified_price' => $hasValidPrice,
                'pricing_status' => $hasValidPrice ? 'verified' : 'unpriced',
                'price_stage' => $priceStage,
                'charge_reason' => $link?->charge_reason,
                'editable' => $canMutateDetail,
                'cancellable' => $canMutateDetail,
                'status' => $this->mapDetailPaymentLabel($detail->status_lunas),
                'raw_status_lunas' => $detail->status_lunas ?? 'belum bayar',
            ];
        }

        $unbilledResult = $this->support->collectUnbilledOrderCandidates($visit, $billingDetails);
        $unbilledItems = $unbilledResult['unbilled_items'];
        $deduplicatedCount = $unbilledResult['deduplicated_count'];
        $unbilledCount = count($unbilledItems);
        $unbilledPricedCount = 0;
        $unpricedCount = 0;

        foreach ($items as $existingItem) {
            if (! $existingItem['is_verified_price']) {
                $unpricedCount++;
            }
        }

        foreach ($unbilledItems as $cand) {
            if ($cand['is_verified_price'] && $cand['subtotal'] !== null) {
                $grossSubtotal += (int) ($cand['gross_amount'] ?? ($cand['price'] * $cand['qty']));
                $detailDiscountTotal += (int) $cand['discount'];
                $verifiedSubtotal += (int) $cand['subtotal'];
                $unbilledPricedCount++;
            } else {
                $unpricedCount++;
            }
            $cand['editable'] = false;
            $cand['cancellable'] = false;
            $items[] = $cand;
        }

        $discountRecords = $billings
            ->flatMap(static fn (Billing $billing): Collection => $billing->relationLoaded('discountRecords')
                ? $billing->discountRecords->where('status', '1')
                : collect())
            ->unique('id')
            ->values();

        $headerDiscount = 0;
        $legacyDiscountHeaderIds = [];
        foreach ($billings as $b) {
            $disc = max(0, (int) ($b->diskon ?? 0));
            if ($disc > 0) {
                $headerDiscount += $disc;
            } else {
                $legacyDiscountHeaderIds[] = (int) $b->id;
            }
        }
        $paymentLinkedDiscountIds = $allPayments
            ->pluck('id_discount_record')
            ->filter(static fn (mixed $id): bool => $id !== null)
            ->map(static fn (mixed $id): int => (int) $id)
            ->all();
        $discountRecordsDiscount = (int) $discountRecords
            ->reject(static fn (BillingDetailDiscount $d): bool => in_array((int) $d->id, $paymentLinkedDiscountIds, true))
            ->filter(static fn (BillingDetailDiscount $d): bool => in_array((int) $d->id_billing, $legacyDiscountHeaderIds, true))
            ->sum(static fn (BillingDetailDiscount $d): int => max(0, (int) ($d->diskon_total ?? 0)));
        // Diskon dihitung per header (prioritas trx_billing.diskon, fallback trx_billing_detail_diskon historis)
        // tanpa menggandakan catatan checklist pembayaran yang tertaut billing_payments.
        $billDiscount = $headerDiscount + $discountRecordsDiscount;
        $netTotal = max(0, $verifiedSubtotal - $billDiscount);

        $remainingBalance = max(0, $netTotal - $recordedPaidAmount);

        $examStatusLabel = match (strtolower((string) ($visit->status_dilayani ?? 'tidak'))) {
            'ya' => 'Sudah Dilayani',
            'proses' => 'Sedang Diperiksa',
            default => 'Belum Dilayani',
        };

        $prescriptions = $visit->relationLoaded('prescriptionOrders')
            ? $visit->prescriptionOrders
            : collect();
        $pharmacyStatusLabel = 'Tidak Ada Resep';
        if ($prescriptions->isNotEmpty()) {
            $allDelivered = $prescriptions->every(
                static fn (PrescriptionOrder $rx): bool => strtolower((string) $rx->penyerahan_obat) === 'sudah',
            );
            $pharmacyStatusLabel = $allDelivered ? 'Sudah Diterima' : 'Menunggu Obat';
        } elseif (strtolower((string) ($visit->cek_farmasi ?? '')) === 'ya') {
            $pharmacyStatusLabel = 'Sudah Diterima';
        }

        $guarantorName = $guarantor->jenis_asuransi ?? 'UMUM';
        $guarantorType = $guarantor?->type instanceof GuarantorType
            ? $guarantor->type->value
            : $guarantorName;

        $overallStatus = $this->resolveOverallStatus(
            primaryBilling: $primaryBilling,
            visit: $visit,
            visitState: $visitState,
            needsReconciliation: $needsReconciliation,
            isCancelled: $isCancelledBill,
            recordedPaidAmount: $recordedPaidAmount,
            netTotal: $netTotal,
            isSettledByDetails: $billedCount > 0 && $unpricedCount === 0 && $unbilledCount === 0,
        );

        $billLifecycleStatus = $isCancelledBill
            ? BillingVisitState::STATUS_CANCELLED
            : ($isConfirmedBill ? BillingVisitState::STATUS_CONFIRMED : BillingVisitState::STATUS_OPEN);

        $canConfirm = ! $readOnlyContext
            && ! $needsReconciliation
            && ! $isCancelledBill
            && ! $isConfirmedBill
            && $primaryBilling !== null
            && $billedCount > 0
            && $unpricedCount === 0
            && $unbilledPricedCount === 0;

        $isGuarantorVerified = $visitState?->guarantor_claim_status === BillingVisitState::CLAIM_VERIFIED
            && strtoupper($guarantorType) !== 'UMUM';
        $guarantorAmount = $isGuarantorVerified ? $remainingBalance : 0;
        $patientResponsibility = $isGuarantorVerified ? 0 : $remainingBalance;

        $canPay = ! $readOnlyContext
            && ! $needsReconciliation
            && ! $isCancelledBill
            && $isConfirmedBill
            && $primaryBilling !== null
            && $unpricedCount === 0
            && $unbilledPricedCount === 0
            && $patientResponsibility > 0;

        $hasNonZeroSettledHeader = $netTotal > 0
            && $billings->contains(static fn (Billing $b): bool => strtolower((string) $b->status_lunas) === 'sudah bayar');

        $canCancelBill = ! $readOnlyContext
            && ! $needsReconciliation
            && ! $isCancelledBill
            && $primaryBilling !== null
            && $recordedPaidAmount === 0
            && ! $hasNonZeroSettledHeader;

        $canReopen = ! $readOnlyContext
            && ! $needsReconciliation
            && ! $isCancelledBill
            && $isConfirmedBill
            && $primaryBilling !== null
            && $recordedPaidAmount === 0;

        $authUser = auth()->user();
        $permissions = $readOnlyContext
            ? ['can_write' => false, 'can_cancel' => false, 'can_reverse' => false, 'can_reopen' => false]
            : $this->authorizer->permissionsFor($authUser instanceof User ? $authUser : null);

        $payload = [
            'id' => (int) $visit->id,
            'visit_id' => (int) $visit->id,
            'detail_key' => 'visit_id',
            'admission_id' => $admission?->id,
            'patient_id' => $patient?->id,
            'billing_id' => $primaryBilling?->id,
            'invoice_number' => $primaryBilling?->no_invoice ?: null,
            'visit_number' => 'VIS-'.(int) $visit->id,
            'queue_number' => $queueNumber,
            'service_date' => $serviceDate,
            'service_time' => $serviceTime,
            'medical_record_number' => $patient?->no_rm,
            'patient_name' => $person?->nama,
            'nik' => $person?->no_ktp,
            'gender' => $person?->gender,
            'birth_place' => $person?->tempat_lahir,
            'birth_date' => $birthDate,
            'age' => $age,
            'address' => $person?->alamat,
            'polyclinic_id' => $polyclinic?->id,
            'polyclinic' => $polyclinic->nama ?? '—',
            'doctor_id' => $visit->doctor?->id,
            'doctor' => $doctorPerson->nama ?? '—',
            'guarantor_id' => $guarantor?->id,
            'guarantor' => $guarantorName,
            'guarantor_type' => $guarantorType,
            'guarantor_detail' => $guarantorName,
            'exam_status' => $examStatusLabel,
            'pharmacy_status' => $pharmacyStatusLabel,
            'status' => $overallStatus,
            'bill_status' => $billLifecycleStatus,
            'confirmed_at' => $visitState?->confirmed_at?->format('Y-m-d H:i:s'),
            'confirmed_by_name' => $visitState?->confirmedByUser?->nama,
            'guarantor_claim_status' => $visitState !== null ? $visitState->guarantor_claim_status : BillingVisitState::CLAIM_NOT_REQUIRED,
            'guarantor_verified_at' => $visitState?->guarantor_verified_at?->format('Y-m-d H:i:s'),
            'guarantor_verified_by_name' => $visitState?->guarantorVerifiedByUser?->nama,
            'guarantor_notes' => $visitState?->guarantor_notes,
            'cancelled_at' => $visitState?->cancelled_at?->format('Y-m-d H:i:s'),
            'cancelled_by_name' => $visitState?->cancelledByUser?->nama,
            'cancellation_reason' => $visitState?->cancellation_reason,
            'needs_reconciliation' => $needsReconciliation,
            'reconciliation_reason' => $reconciliationReason,
            'has_legacy_single_visit_header' => $headerResolution['has_legacy_single_visit_header'],
            'ambiguous_billings' => $ambiguousBillings->map(static fn (Billing $b): array => [
                'id' => (int) $b->id,
                'no_invoice' => $b->no_invoice,
                'tgl_transaksi' => $b->tgl_transaksi?->format('Y-m-d'),
                'bayar' => $b->bayar,
                'total_bayar' => $b->total_bayar,
                'status_lunas' => $b->status_lunas,
                'created_at' => $b->created_at->format('Y-m-d H:i:s'),
            ])->values()->all(),
            'ambiguous_cancellation_items' => $ambiguousCancellationItems,
            'raw_visit_cek_billing' => $visit->cek_billing ?? 'Tidak',
            'raw_visit_cek_lunas_visit' => $visit->cek_lunas_visit ?? 'belum bayar',
            'raw_billing_status_lunas' => $primaryBilling?->status_lunas,
            'gross_subtotal' => $grossSubtotal,
            'detail_discount_total' => $detailDiscountTotal,
            'verified_subtotal' => $verifiedSubtotal,
            'total_amount' => $verifiedSubtotal,
            'bill_discount' => $billDiscount,
            'recorded_discount' => $billDiscount,
            'total_discount' => $detailDiscountTotal + $billDiscount,
            'net_total' => $netTotal,
            'paid_amount' => $recordedPaidAmount,
            'tendered_amount' => $recordedTenderedAmount,
            'change_amount' => $recordedChange,
            'remaining_balance' => $remainingBalance,
            'guarantor_amount' => $guarantorAmount,
            'patient_responsibility' => $patientResponsibility,
            'unpriced_item_count' => $unpricedCount,
            'unbilled_priced_count' => $unbilledPricedCount,
            'item_count' => count($items),
            'can_confirm' => $canConfirm,
            'can_reopen' => $canReopen,
            'can_pay' => $canPay,
            'can_cancel_bill' => $canCancelBill,
            'permissions' => $permissions,
            'read_only_mode' => $readOnlyContext,
            'payment_enabled' => ! $readOnlyContext,
            'reconciliation' => [
                'billed_detail_count' => $billedCount,
                'unbilled_source_count' => $unbilledCount,
                'deduplicated_source_count' => $deduplicatedCount,
                'detail_discount_total' => $detailDiscountTotal,
                'header_discount' => $headerDiscount,
                'bill_discount' => $billDiscount,
                'discount_record_count' => $discountRecords->count(),
                'discount_records_total' => $discountRecordsDiscount,
                'total_matches_details' => true,
            ],
        ];

        if ($includeItems) {
            $payload['items'] = $items;
            $payload['cancelled_items'] = $this->resolveCancelledDetails($visit, $billings);
            $payload['payments'] = $allPayments->map(static fn (BillingPayment $p): array => [
                'id' => (int) $p->id,
                'visit_id' => (int) $p->id_visit,
                'billing_id' => (int) $p->id_billing,
                'payment_number' => $p->payment_number,
                'receipt_number' => $p->receipt_number,
                'payment_method' => $p->payment_method,
                'reference_number' => $p->reference_number,
                'bill_total_snapshot' => (int) $p->bill_total_snapshot,
                'remaining_before' => (int) $p->remaining_before,
                'amount' => (int) $p->amount,
                'tendered_amount' => (int) $p->tendered_amount,
                'change_amount' => (int) $p->change_amount,
                'remaining_after' => (int) $p->remaining_after,
                'payment_date' => $p->payment_date->format('Y-m-d H:i:s'),
                'notes' => $p->notes,
                'status' => $p->status,
                'is_opening_balance' => $p->isOpeningBalance(),
                'can_print_receipt' => ! $p->isOpeningBalance() && $p->status === BillingPayment::STATUS_POSTED,
                'can_reverse' => ! $readOnlyContext
                    && ! $p->isOpeningBalance()
                    && $p->status === BillingPayment::STATUS_POSTED
                    && $permissions['can_reverse']
                    && (! $authUser instanceof User || (int) $p->id_user !== (int) $authUser->id),
                'cashier_name' => $p->cashier_name,
                'reversed_at' => $p->reversed_at?->format('Y-m-d H:i:s'),
                'reversed_by_name' => $p->reversedByUser?->nama,
                'reversal_reason' => $p->reversal_reason,
            ])->values()->all();

            $auditLogs = $visit->relationLoaded('billingAuditLogs') ? $visit->billingAuditLogs : collect();
            $payload['audit_logs'] = $auditLogs->map(static fn (BillingAuditLog $log): array => [
                'id' => (int) $log->id,
                'entity_type' => $log->entity_type,
                'entity_id' => $log->entity_id,
                'action' => $log->action,
                'reason' => $log->reason,
                'before_values' => $log->before_values,
                'after_values' => $log->after_values,
                'actor_name' => $log->actor_name,
                'created_at' => $log->created_at->format('Y-m-d H:i:s'),
            ])->values()->all();

            $payload['discount_records'] = $discountRecords->map(static fn (BillingDetailDiscount $record): array => [
                'id' => (int) $record->id,
                'billing_id' => $record->id_billing,
                'checklist_ke' => $record->checklist_ke,
                'no_invoice' => $record->no_invoice,
                'cara_bayar' => $record->cara_bayar,
                'harga_total' => $record->harga_total,
                'diskon_total' => $record->diskon_total,
                'total_bayar' => $record->total_bayar,
                'sisa_bayar' => $record->sisa_bayar,
                'catatan' => $record->catatan !== null ? trim($record->catatan) : null,
                'tgl_transaksi' => $record->tgl_transaksi?->format('Y-m-d H:i:s'),
            ])->values()->all();
        }

        return $payload;
    }

    /**
     * @param  Collection<int, Billing>  $billings
     * @return list<array<string, mixed>>
     */
    private function resolveCancelledDetails(Visit $visit, Collection $billings): array
    {
        $billingIds = $billings->pluck('id')->map(static fn ($id): int => (int) $id)->all();

        $cancelled = BillingDetail::query()
            ->withDeleted()
            ->with(['itemLink'])
            ->where('status', 0)
            ->where(static function ($q) use ($visit, $billingIds): void {
                $q->where('id_visit', $visit->id);
                if ($billingIds !== []) {
                    $q->orWhereIn('id_billing', $billingIds);
                }
            })
            ->orderByDesc('id')
            ->get();

        return $cancelled->map(static fn (BillingDetail $detail): array => [
            'id' => (int) $detail->id,
            'jenis' => strtoupper((string) ($detail->jenis ?? 'TDK')),
            'code' => (string) ($detail->kode ?? ''),
            'name' => (string) ($detail->nama ?? '-'),
            'qty' => max(1, (int) ($detail->jumlah_item ?? 1)),
            'price' => $detail->harga !== null ? (int) round((float) $detail->harga) : 0,
            'discount' => max(0, (int) ($detail->diskon ?? 0)),
            'subtotal' => max(0, (int) $detail->sub_total),
            'reason' => $detail->itemLink !== null ? ($detail->itemLink->charge_reason ?? 'Dibatalkan oleh petugas billing') : 'Dibatalkan oleh petugas billing',
            'deleted_at' => $detail->deleted_at?->format('Y-m-d H:i:s'),
        ])->values()->all();
    }

    private function isBillCancelled(
        Visit $visit,
        ?BillingVisitState $visitState,
        ?Billing $primaryBilling,
        bool $needsReconciliation,
    ): bool {
        if ($needsReconciliation || $primaryBilling !== null) {
            return false;
        }

        if ($visitState?->bill_status === BillingVisitState::STATUS_CANCELLED) {
            return true;
        }

        $visitHasInactiveBilling = $visit->relationLoaded('billings')
            ? $visit->billings->contains(static fn (Billing $b): bool => ! $b->isActive())
            : false;

        return $visitHasInactiveBilling;
    }

    private function resolveOverallStatus(
        ?Billing $primaryBilling,
        Visit $visit,
        ?BillingVisitState $visitState,
        bool $needsReconciliation,
        bool $isCancelled,
        int $recordedPaidAmount = 0,
        int $netTotal = 0,
        bool $isSettledByDetails = false,
    ): string {
        if ($needsReconciliation) {
            return 'Perlu Rekonsiliasi';
        }
        if ($isCancelled) {
            return 'Dibatalkan';
        }
        if ($primaryBilling === null && $visitState?->guarantor_claim_status === BillingVisitState::CLAIM_PENDING) {
            return 'Menunggu Verifikasi';
        }
        if ($primaryBilling === null && $isSettledByDetails && $netTotal > 0 && $recordedPaidAmount >= $netTotal) {
            return 'Lunas';
        }

        $raw = $primaryBilling !== null && trim($primaryBilling->status_lunas) !== ''
            ? strtolower(trim($primaryBilling->status_lunas))
            : strtolower(trim((string) ($visit->cek_lunas_visit ?? 'belum bayar')));

        return match ($raw) {
            'sudah bayar' => 'Lunas',
            'kurang bayar' => 'Dibayar Sebagian',
            'menunggu bayar' => 'Menunggu Verifikasi',
            default => 'Belum Bayar',
        };
    }

    private function mapDetailPaymentLabel(?string $rawStatus): string
    {
        return match (strtolower(trim((string) $rawStatus))) {
            'sudah bayar' => 'Lunas',
            'kurang bayar' => 'Dibayar Sebagian',
            'tertagih' => 'Tertagih',
            default => 'Belum Bayar',
        };
    }
}
