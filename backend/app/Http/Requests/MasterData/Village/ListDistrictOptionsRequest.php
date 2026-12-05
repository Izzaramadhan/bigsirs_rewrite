<?php

namespace App\Http\Requests\MasterData\Village;

use Illuminate\Foundation\Http\FormRequest;

final class ListDistrictOptionsRequest extends FormRequest
{
    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return [
            'regency_id' => ['sometimes', 'nullable', 'string', 'max:4'],
            'page' => ['sometimes', 'integer', 'min:1'],
        ];
    }
}
