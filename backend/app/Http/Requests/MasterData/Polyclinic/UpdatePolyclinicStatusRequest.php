<?php

namespace App\Http\Requests\MasterData\Polyclinic;

use Illuminate\Foundation\Http\FormRequest;

final class UpdatePolyclinicStatusRequest extends FormRequest
{
    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return [
            'is_active' => ['required', 'boolean'],
        ];
    }
}
