<?php

namespace App\Actions\Billing;

use App\Actions\Billing\Support\BillingSupport;
use App\Exceptions\BusinessRuleException;
use App\Models\Billing\BillingPayment;
use Illuminate\Database\Eloquent\ModelNotFoundException;

/**
 * Menghasilkan payload resmi Invoice dan Kuitansi Pembayaran dari data tersimpan di database.
 * Cetakan ulang kuitansi selalu mengembalikan nomor, nominal, metode, dan waktu yang identik.
 */
final class GetBillingDocument
{
    public function __construct(
        private readonly BillingSupport $support,
        private readonly BillingReconciler $reconciler,
    ) {}

    /** @return array<string, mixed> */
    public function invoice(int $visitId): array
    {
        $visit = $this->support->findVisitOrFail(
            visitId: $visitId,
            with: BillingSupport::relations(),
            lock: false,
            outpatientOnly: true,
        );

        $detail = $this->reconciler->reconcile($visit, includeItems: true, readOnlyContext: false);

        if ($detail['needs_reconciliation']) {
            throw new BusinessRuleException(
                $detail['reconciliation_reason'] ?? 'Header tagihan lama memerlukan rekonsiliasi kunjungan sebelum invoice dicetak.',
            );
        }

        if ($detail['billing_id'] === null || $detail['bill_status'] === 'cancelled') {
            throw new BusinessRuleException('Invoice resmi belum tersedia karena tagihan belum terbentuk atau telah dibatalkan.');
        }

        return [
            'document_type' => 'invoice',
            'invoice_number' => $detail['invoice_number'],
            'visit_id' => $detail['visit_id'],
            'visit_number' => $detail['visit_number'],
            'billing_id' => $detail['billing_id'],
            'bill_status' => $detail['bill_status'],
            'status' => $detail['status'],
            'confirmed_at' => $detail['confirmed_at'],
            'confirmed_by_name' => $detail['confirmed_by_name'],
            'service_date' => $detail['service_date'],
            'service_time' => $detail['service_time'],
            'patient_name' => $detail['patient_name'],
            'medical_record_number' => $detail['medical_record_number'],
            'nik' => $detail['nik'],
            'polyclinic' => $detail['polyclinic'],
            'doctor' => $detail['doctor'],
            'guarantor' => $detail['guarantor'],
            'guarantor_type' => $detail['guarantor_type'],
            'gross_subtotal' => $detail['gross_subtotal'],
            'detail_discount_total' => $detail['detail_discount_total'],
            'verified_subtotal' => $detail['verified_subtotal'],
            'bill_discount' => $detail['bill_discount'],
            'total_discount' => $detail['total_discount'],
            'net_total' => $detail['net_total'],
            'paid_amount' => $detail['paid_amount'],
            'remaining_balance' => $detail['remaining_balance'],
            'items' => array_values(array_filter(
                $detail['items'],
                static fn (array $item): bool => ($item['source'] ?? '') === 'trx_billing_detail',
            )),
            'payments' => $detail['payments'],
            'printed_at' => now('Asia/Jakarta')->format('Y-m-d H:i:s'),
        ];
    }

    /** @return array<string, mixed> */
    public function receipt(int $visitId, int $paymentId): array
    {
        $visit = $this->support->findVisitOrFail(
            visitId: $visitId,
            with: BillingSupport::relations(),
            lock: false,
            outpatientOnly: true,
        );

        $payment = BillingPayment::query()
            ->with(['cashier:id,nama', 'billing:id,id_visit,no_invoice,status_lunas,diskon'])
            ->whereKey($paymentId)
            ->where('id_visit', $visit->id)
            ->first();

        if (! $payment instanceof BillingPayment) {
            throw (new ModelNotFoundException)->setModel(BillingPayment::class, [$paymentId]);
        }

        if ($payment->status === BillingPayment::STATUS_REVERSED) {
            throw new BusinessRuleException('Kuitansi resmi tidak dapat diterbitkan untuk transaksi pembayaran yang telah dibalikkan.');
        }

        if ($payment->isOpeningBalance()) {
            throw new BusinessRuleException('Catatan saldo awal historis bukan merupakan kuitansi pembayaran resmi.');
        }

        $detail = $this->reconciler->reconcile($visit, includeItems: true, readOnlyContext: false);

        return [
            'document_type' => 'receipt',
            'receipt_number' => $payment->receipt_number,
            'payment_number' => $payment->payment_number,
            'payment_id' => (int) $payment->id,
            'visit_id' => (int) $visit->id,
            'visit_number' => $detail['visit_number'],
            'billing_id' => (int) $payment->id_billing,
            'invoice_number' => $payment->billing !== null ? ($payment->billing->no_invoice ?? $detail['invoice_number']) : $detail['invoice_number'],
            'payment_date' => $payment->payment_date->format('Y-m-d H:i:s'),
            'payment_method' => $payment->payment_method,
            'reference_number' => $payment->reference_number,
            'cashier_name' => $payment->cashier_name,
            'bill_total_snapshot' => (int) $payment->bill_total_snapshot,
            'remaining_before' => (int) $payment->remaining_before,
            'amount' => (int) $payment->amount,
            'tendered_amount' => (int) $payment->tendered_amount,
            'change_amount' => (int) $payment->change_amount,
            'remaining_after' => (int) $payment->remaining_after,
            'notes' => $payment->notes,
            'status' => $payment->remaining_after === 0 ? 'Lunas' : 'Dibayar Sebagian',
            'patient_name' => $detail['patient_name'],
            'medical_record_number' => $detail['medical_record_number'],
            'polyclinic' => $detail['polyclinic'],
            'doctor' => $detail['doctor'],
            'guarantor' => $detail['guarantor'],
            'items' => array_values(array_filter(
                $detail['items'],
                static fn (array $item): bool => ($item['source'] ?? '') === 'trx_billing_detail',
            )),
        ];
    }
}
