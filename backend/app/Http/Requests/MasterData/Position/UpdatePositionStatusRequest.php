<?php

namespace App\Http\Requests\MasterData\Position;

use Illuminate\Foundation\Http\FormRequest;

final class UpdatePositionStatusRequest extends FormRequest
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
            'is_active.required' => 'Status keaktifan jabatan wajib dikirim.',
            'is_active.boolean' => 'Status keaktifan jabatan harus bernilai boolean.',
        ];
    }
}
