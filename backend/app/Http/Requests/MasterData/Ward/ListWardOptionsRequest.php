<?php

namespace App\Http\Requests\MasterData\Ward;

use App\Http\Requests\ListRequest;
use Illuminate\Foundation\Http\FormRequest;

final class ListWardOptionsRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        match ($this->query('is_active')) {
            'true', '1' => $this->merge(['is_active' => true]),
            'false', '0' => $this->merge(['is_active' => false]),
            default => null,
        };
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'building_id' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'floor_id' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'search' => ['sometimes', 'nullable', 'string', 'max:100'],
            'is_active' => ['sometimes', 'nullable', 'boolean'],
            'ids' => ['sometimes', 'nullable', 'string', 'max:255', 'regex:/^\d+(,\d+)*$/'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:'.ListRequest::MAX_PER_PAGE],
        ];
    }

    /** @return array<int, int> */
    public function selectedIds(): array
    {
        $raw = trim((string) $this->validated('ids'));
        if ($raw === '') {
            return [];
        }

        return array_values(array_unique(array_map('intval', explode(',', $raw))));
    }
}
