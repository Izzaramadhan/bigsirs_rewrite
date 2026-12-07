<?php

namespace App\Http\Requests\MasterData\FollowUpHandling;

use Illuminate\Foundation\Http\FormRequest;

final class UpdateFollowUpHandlingStatusRequest extends FormRequest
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
            'is_active.required' => 'Status penanganan lanjutan wajib diisi.',
            'is_active.boolean' => 'Status penanganan lanjutan harus bernilai boolean.',
        ];
    }
}
