<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

final class SwitchActiveGroupRequest extends FormRequest
{
    /**
     * Semua user yang login boleh berpindah ke grup miliknya sendiri; kepemilikan dicek di Action.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'group_id' => ['required', 'integer', 'min:1'],
        ];
    }
}
