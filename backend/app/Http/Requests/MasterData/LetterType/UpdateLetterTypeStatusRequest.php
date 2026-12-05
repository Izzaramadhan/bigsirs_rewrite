<?php

namespace App\Http\Requests\MasterData\LetterType;

use Illuminate\Foundation\Http\FormRequest;

final class UpdateLetterTypeStatusRequest extends FormRequest
{
    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return [
            'is_active' => ['required', 'boolean'],
        ];
    }
}
