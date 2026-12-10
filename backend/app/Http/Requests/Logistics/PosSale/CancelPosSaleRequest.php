<?php

namespace App\Http\Requests\Logistics\PosSale;

use Illuminate\Foundation\Http\FormRequest;

final class CancelPosSaleRequest extends FormRequest
{
    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return ['reason' => ['required', 'string', 'max:255']];
    }
}
