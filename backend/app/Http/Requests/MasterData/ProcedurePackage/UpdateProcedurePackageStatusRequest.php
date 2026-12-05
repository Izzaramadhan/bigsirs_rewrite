<?php

namespace App\Http\Requests\MasterData\ProcedurePackage;

use Illuminate\Foundation\Http\FormRequest;

final class UpdateProcedurePackageStatusRequest extends FormRequest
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
            'is_active.required' => 'Status paket wajib dikirim.',
            'is_active.boolean' => 'Status paket harus bernilai boolean.',
        ];
    }
}
