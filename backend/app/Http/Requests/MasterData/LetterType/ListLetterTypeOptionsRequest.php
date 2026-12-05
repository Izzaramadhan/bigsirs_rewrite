<?php

namespace App\Http\Requests\MasterData\LetterType;

use Illuminate\Foundation\Http\FormRequest;

final class ListLetterTypeOptionsRequest extends FormRequest
{
    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return [
            'search' => ['sometimes', 'nullable', 'string', 'max:50'],
        ];
    }
}
