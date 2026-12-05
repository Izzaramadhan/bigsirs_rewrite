<?php

namespace App\Http\Requests\MasterData\Employee;

use Illuminate\Foundation\Http\FormRequest;

final class UpdateEmployeeStatusRequest extends FormRequest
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
            'is_active.required' => 'Status keaktifan pegawai wajib dikirim.',
            'is_active.boolean' => 'Status keaktifan pegawai harus bernilai boolean.',
        ];
    }
}
