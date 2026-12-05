<?php

namespace App\Http\Requests\MasterData\ProcedureCategory;

use Illuminate\Foundation\Http\FormRequest;

final class UpdateProcedureCategoryStatusRequest extends FormRequest
{
    /** @return array<string, array<int, string>> */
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
            'is_active.required' => 'Status keaktifan kategori tindakan wajib dikirim.',
            'is_active.boolean' => 'Status keaktifan kategori tindakan harus bernilai boolean.',
        ];
    }
}
