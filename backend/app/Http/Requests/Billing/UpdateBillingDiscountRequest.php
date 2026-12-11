<?php

namespace App\Http\Requests\Billing;

use Illuminate\Foundation\Http\FormRequest;

final class UpdateBillingDiscountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return [
            'discount' => ['required', 'integer', 'min:0', 'max:2000000000'],
            'reason' => ['required', 'string', 'min:3', 'max:500'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'discount.required' => 'Nominal diskon tagihan wajib diisi.',
            'discount.min' => 'Nominal diskon tagihan tidak boleh bernilai negatif.',
            'reason.required' => 'Alasan pemberian atau perubahan diskon wajib diisi.',
            'reason.min' => 'Alasan perubahan diskon minimal 3 karakter.',
        ];
    }
}
