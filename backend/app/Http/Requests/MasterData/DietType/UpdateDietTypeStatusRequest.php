<?php

namespace App\Http\Requests\MasterData\DietType;

use Illuminate\Foundation\Http\FormRequest;

final class UpdateDietTypeStatusRequest extends FormRequest
{
    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return [
            'is_active' => ['required', 'boolean'],
        ];
    }
}
