<?php

namespace App\Http\Requests\MasterData\Guarantor;

use Illuminate\Foundation\Http\FormRequest;

final class UpdateGuarantorStatusRequest extends FormRequest
{
    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return [
            'is_active' => ['required', 'boolean'],
        ];
    }
}
