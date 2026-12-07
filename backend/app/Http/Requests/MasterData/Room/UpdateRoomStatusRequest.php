<?php

namespace App\Http\Requests\MasterData\Room;

use Illuminate\Foundation\Http\FormRequest;

final class UpdateRoomStatusRequest extends FormRequest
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
            'is_active.required' => 'Status kamar wajib diisi.',
            'is_active.boolean' => 'Status kamar harus bernilai boolean.',
        ];
    }
}
