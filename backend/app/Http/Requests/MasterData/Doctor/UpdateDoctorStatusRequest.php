<?php

namespace App\Http\Requests\MasterData\Doctor;

use Illuminate\Foundation\Http\FormRequest;

final class UpdateDoctorStatusRequest extends FormRequest
{
    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return [
            'is_active' => ['required', 'boolean'],
        ];
    }
}
