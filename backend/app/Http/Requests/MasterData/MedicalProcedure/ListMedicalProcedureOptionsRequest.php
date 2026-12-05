<?php

namespace App\Http\Requests\MasterData\MedicalProcedure;

use App\Http\Requests\ListRequest;
use Illuminate\Foundation\Http\FormRequest;

final class ListMedicalProcedureOptionsRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $merge = [];

        match ($this->query('is_visible')) {
            'true', '1' => $merge['is_visible'] = true,
            'false', '0' => $merge['is_visible'] = false,
            default => null,
        };

        if (! $this->query->has('category_id') && $this->query->has('procedure_category_id')) {
            $merge['category_id'] = $this->query('procedure_category_id');
        }

        if ($merge !== []) {
            $this->merge($merge);
        }
    }

    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return [
            'search' => ['sometimes', 'nullable', 'string', 'max:100'],
            'category_id' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'is_visible' => ['sometimes', 'nullable', 'boolean'],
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
