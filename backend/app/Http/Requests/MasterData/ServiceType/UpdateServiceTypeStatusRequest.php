<?php

namespace App\Http\Requests\MasterData\ServiceType;

use Illuminate\Foundation\Http\FormRequest;

final class UpdateServiceTypeStatusRequest extends FormRequest
{
    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return [
            'is_active' => ['required', 'boolean'],
        ];
    }
}
