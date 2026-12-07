<?php

namespace App\Http\Requests\MasterData\Icd9Cm;

use Illuminate\Foundation\Http\FormRequest;

final class UpdateIcd9CmStatusRequest extends FormRequest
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
            'is_active.required' => 'Status ICD-9 wajib diisi.',
            'is_active.boolean' => 'Status ICD-9 harus bernilai boolean.',
        ];
    }
}
