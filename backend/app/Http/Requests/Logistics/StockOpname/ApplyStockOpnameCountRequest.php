<?php

namespace App\Http\Requests\Logistics\StockOpname;

use Illuminate\Foundation\Http\FormRequest;

final class ApplyStockOpnameCountRequest extends FormRequest
{
    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return ['version' => ['required', 'integer', 'min:1']];
    }
}
