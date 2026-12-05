<?php

namespace App\Http\Requests\MasterData\Education;

use Illuminate\Foundation\Http\FormRequest;

final class UpdateEducationStatusRequest extends FormRequest
{
    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return [
            'is_active' => ['required', 'boolean'],
        ];
    }
}
