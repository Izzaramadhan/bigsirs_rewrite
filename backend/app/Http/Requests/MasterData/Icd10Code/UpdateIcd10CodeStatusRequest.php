<?php

namespace App\Http\Requests\MasterData\Icd10Code;

use Illuminate\Foundation\Http\FormRequest;

final class UpdateIcd10CodeStatusRequest extends FormRequest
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
            'is_active.required' => 'Status ICD-10 wajib diisi.',
            'is_active.boolean' => 'Status ICD-10 harus bernilai boolean.',
        ];
    }
}
