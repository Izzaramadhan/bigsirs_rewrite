<?php

namespace App\Http\Requests\MasterData\RoomClass;

use Illuminate\Foundation\Http\FormRequest;

final class UpdateRoomClassStatusRequest extends FormRequest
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
            'is_active.required' => 'Status kelas wajib diisi.',
            'is_active.boolean' => 'Status kelas harus bernilai boolean.',
        ];
    }
}
