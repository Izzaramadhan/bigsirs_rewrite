<?php

namespace App\Http\Requests\MasterData\Occupation;

use Illuminate\Foundation\Http\FormRequest;

final class UpdateOccupationStatusRequest extends FormRequest
{
    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return [
            'is_active' => ['required', 'boolean'],
        ];
    }
}
