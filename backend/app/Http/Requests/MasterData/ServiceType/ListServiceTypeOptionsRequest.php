<?php

namespace App\Http\Requests\MasterData\ServiceType;

use Illuminate\Foundation\Http\FormRequest;

final class ListServiceTypeOptionsRequest extends FormRequest
{
    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return [
            'search' => ['sometimes', 'nullable', 'string', 'max:45'],
        ];
    }
}
