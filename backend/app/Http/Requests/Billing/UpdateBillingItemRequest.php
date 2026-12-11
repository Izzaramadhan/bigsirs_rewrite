<?php

namespace App\Http\Requests\Billing;

use Illuminate\Foundation\Http\FormRequest;

final class UpdateBillingItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'qty' => ['sometimes', 'integer', 'min:1', 'max:1000'],
            'price' => ['sometimes', 'integer', 'min:0', 'max:16000000'],
            'discount' => ['sometimes', 'integer', 'min:0'],
            'reason' => ['required', 'string', 'min:3', 'max:500'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'reason.required' => 'Alasan koreksi komponen tagihan wajib diisi.',
            'reason.min' => 'Alasan koreksi minimal 3 karakter.',
            'price.max' => 'Harga satuan maksimal Rp 16.000.000 agar presisi tersimpan akurat.',
        ];
    }

    /** @return array<string, mixed> */
    public function toPayload(): array
    {
        $validated = $this->validated();

        return [
            'qty' => array_key_exists('qty', $validated) ? (int) $validated['qty'] : null,
            'price' => array_key_exists('price', $validated) ? (int) $validated['price'] : null,
            'discount' => array_key_exists('discount', $validated) ? (int) $validated['discount'] : null,
            'reason' => trim((string) $validated['reason']),
        ];
    }
}
