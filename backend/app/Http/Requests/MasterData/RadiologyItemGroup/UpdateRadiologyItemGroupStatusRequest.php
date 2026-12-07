<?php

namespace App\Http\Requests\MasterData\RadiologyItemGroup;

use Illuminate\Foundation\Http\FormRequest;

final class UpdateRadiologyItemGroupStatusRequest extends FormRequest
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
            'is_active.required' => 'Status aktif wajib diisi.',
            'is_active.boolean' => 'Status aktif harus berupa nilai boolean.',
        ];
    }
}
