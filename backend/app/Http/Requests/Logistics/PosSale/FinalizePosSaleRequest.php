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
        ];
    }
}
