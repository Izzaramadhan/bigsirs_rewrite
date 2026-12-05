<?php

namespace App\Http\Requests\MasterData\ActivityType;

use Illuminate\Foundation\Http\FormRequest;

final class UpdateActivityTypeStatusRequest extends FormRequest
{
    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return [
            'is_active' => ['required', 'boolean'],
        ];
    }
}
