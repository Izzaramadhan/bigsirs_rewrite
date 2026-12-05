<?php

namespace App\Http\Requests\MasterData\Doctor;

use Illuminate\Foundation\Http\FormRequest;

final class ListSpecializationOptionsRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        match ($this->query('is_active')) {
            'true', '1' => $this->merge(['is_active' => true]),
            'false', '0' => $this->merge(['is_active' => false]),
            default => null,
        };
    }

    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return [
            'search' => ['sometimes', 'nullable', 'string', 'max:50'],
            'is_active' => ['sometimes', 'nullable', 'boolean'],
            'page' => ['sometimes', 'integer', 'min:1'],
        ];
    }
}
