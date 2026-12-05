<?php

namespace App\Http\Requests\MasterData\District;

use Illuminate\Foundation\Http\FormRequest;

final class ListRegencyOptionsRequest extends FormRequest
{
    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return ['province_id' => ['sometimes', 'nullable', 'string', 'max:2']];
    }
}
