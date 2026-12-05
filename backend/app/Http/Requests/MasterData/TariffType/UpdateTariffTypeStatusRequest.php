<?php

namespace App\Http\Requests\MasterData\TariffType;

use Illuminate\Foundation\Http\FormRequest;

final class UpdateTariffTypeStatusRequest extends FormRequest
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
            'is_active.required' => 'Status keaktifan jenis tarif wajib dikirim.',
            'is_active.boolean' => 'Status keaktifan jenis tarif harus bernilai boolean.',
        ];
    }
}
