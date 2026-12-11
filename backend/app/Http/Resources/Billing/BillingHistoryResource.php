<?php

namespace App\Http\Resources\Billing;

use App\Models\Billing\BillingPayment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin BillingPayment
 */
final class BillingHistoryResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        /** @var BillingPayment $payment */
        $payment = $this->resource;

        return [
            'id' => (int) $payment->id,
            'visit_id' => (int) $payment->id_visit,
            'billing_id' => (int) $payment->id_billing,
            'payment_number' => $payment->payment_number,
            'receipt_number' => $payment->receipt_number,
            'invoice_number' => $payment->getAttribute('invoice_number'),
            'patient_name' => $payment->getAttribute('patient_name') ?? '—',
            'medical_record_number' => $payment->getAttribute('medical_record_number') ?? '—',
            'polyclinic' => $payment->getAttribute('polyclinic') ?? '—',
            'payment_method' => $payment->payment_method,
            'reference_number' => $payment->reference_number,
            'amount' => (int) $payment->amount,
            'tendered_amount' => (int) $payment->tendered_amount,
            'change_amount' => (int) $payment->change_amount,
            'remaining_after' => (int) $payment->remaining_after,
            'payment_date' => $payment->payment_date->format('Y-m-d H:i:s'),
            'status' => $payment->status,
            'billing_status_lunas' => $payment->getAttribute('billing_status_lunas'),
            'cashier_name' => $payment->cashier_name,
            'reversed_at' => $payment->reversed_at?->format('Y-m-d H:i:s'),
            'reversal_reason' => $payment->reversal_reason,
            'notes' => $payment->notes,
        ];
    }
}
