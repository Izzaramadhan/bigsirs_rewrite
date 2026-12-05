<?php

namespace App\Http\Requests\MasterData\TariffComponent;

use Illuminate\Foundation\Http\FormRequest;

final class UpdateTariffComponentStatusRequest extends FormRequest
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
            'is_active.required' => 'Status keaktifan komponen wajib dikirim.',
            'is_active.boolean' => 'Status keaktifan komponen harus bernilai boolean.',
        ];
    }
}
