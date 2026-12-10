<?php

namespace App\Http\Requests\Logistics\GoodsIssue;

use Illuminate\Foundation\Http\FormRequest;

final class CancelGoodsIssueRequest extends FormRequest
{
    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return ['reason' => ['required', 'string', 'max:255']];
    }
}
