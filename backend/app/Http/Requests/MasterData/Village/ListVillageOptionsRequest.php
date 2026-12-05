<?php

namespace App\Http\Requests\MasterData\Village;

use Illuminate\Foundation\Http\FormRequest;

final class ListVillageOptionsRequest extends FormRequest
{
    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return [
            'district_id' => ['sometimes', 'nullable', 'string', 'max:7'],
            'search' => ['sometimes', 'nullable', 'string', 'max:100'],
            'page' => ['sometimes', 'integer', 'min:1'],
        ];
    }
}
