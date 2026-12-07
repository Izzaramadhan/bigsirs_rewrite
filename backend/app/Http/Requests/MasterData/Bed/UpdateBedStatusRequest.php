<?php

namespace App\Http\Requests\MasterData\Bed;

use Illuminate\Foundation\Http\FormRequest;

final class UpdateBedStatusRequest extends FormRequest
{
    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'is_active' => ['required', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'is_active.required' => 'Status bed wajib diisi.',
            'is_active.boolean' => 'Status bed harus bernilai boolean.',
        ];
    }
}
