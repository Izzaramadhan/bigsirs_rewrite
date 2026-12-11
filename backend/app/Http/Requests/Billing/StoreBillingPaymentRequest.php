<?php

namespace App\Http\Requests\Billing;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class StoreBillingPaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'payment_method' => ['required', 'string', Rule::in(['Tunai', 'QRIS', 'EDC', 'Transfer'])],
            'amount' => ['required', 'integer', 'min:1', 'max:2000000000'],
            'tendered_amount' => ['nullable', 'integer', 'min:1', 'max:2000000000'],
            'reference_number' => ['nullable', 'string', 'max:100'],
            'payment_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:500'],
            'idempotency_key' => ['nullable', 'string', 'max:120'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'payment_method.required' => 'Metode pembayaran wajib dipilih.',
            'payment_method.in' => 'Metode pembayaran harus Tunai, QRIS, EDC, atau Transfer.',
            'amount.required' => 'Nominal pembayaran wajib diisi.',
            'amount.min' => 'Nominal pembayaran harus lebih besar dari Rp 0.',
        ];
    }

    /** @return array<string, mixed> */
    public function toPayload(): array
    {
        return $this->validated();
    }
}
