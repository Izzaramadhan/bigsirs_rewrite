<?php

namespace App\Http\Requests\MasterData\Education;

use Illuminate\Foundation\Http\FormRequest;

final class ListEducationOptionsRequest extends FormRequest
{
    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return [
            'search' => ['sometimes', 'nullable', 'string', 'max:50'],
        ];
    }
}
