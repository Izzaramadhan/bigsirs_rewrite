<?php

namespace App\Http\Requests\Logistics\PosSale;

use App\Models\Logistics\PosSaleState;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class FinalizePosSaleRequest extends FormRequest
{
    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'payment_method' => ['required', 'string', Rule::in(PosSaleState::PAYMENT_METHODS)],
            'paid_amount' => ['nullable', 'required_if:payment_method,tunai', 'numeric', 'min:0', 'max:99999999999999'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'payment_method' => 'metode pembayaran',
            'paid_amount' => 'nominal tunai',
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'paid_amount.required_if' => 'Nominal tunai wajib diisi untuk pembayaran tunai.',
        ];
    }
}
