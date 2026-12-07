<?php

namespace App\Http\Requests\MasterData\Bed;

use App\Http\Requests\ListRequest;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class ListBedOptionsRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $merge = [];

        match ($this->query('is_active')) {
            'true', '1' => $merge['is_active'] = true,
            'false', '0' => $merge['is_active'] = false,
            default => null,
        };

        if (! $this->query->has('room_class_id') && $this->query->has('class_id')) {
            $merge['room_class_id'] = $this->query('class_id');
        }

        if ($merge !== []) {
            $this->merge($merge);
        }
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'building_id' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'floor_id' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'ward_id' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'room_id' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'room_class_id' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'availability' => ['sometimes', 'nullable', 'string', Rule::in(['kosong', 'terpakai'])],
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
