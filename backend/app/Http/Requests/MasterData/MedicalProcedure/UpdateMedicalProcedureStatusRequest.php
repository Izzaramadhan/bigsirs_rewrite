<?php

namespace App\Http\Requests\MasterData\MedicalProcedure;

use Illuminate\Foundation\Http\FormRequest;

final class UpdateMedicalProcedureStatusRequest extends FormRequest
{
    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return [
            'is_visible' => ['required', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'is_visible.required' => 'Status tampilan tindakan wajib dikirim.',
            'is_visible.boolean' => 'Status tampilan tindakan harus bernilai boolean.',
        ];
    }
}
