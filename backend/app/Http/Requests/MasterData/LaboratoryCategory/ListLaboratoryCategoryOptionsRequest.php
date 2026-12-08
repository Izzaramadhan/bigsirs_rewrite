<?php

namespace App\Http\Requests\MasterData\LaboratoryCategory;

use App\Http\Requests\LookupRequest;
use App\Models\MasterData\LaboratoryCategory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

final class ListLaboratoryCategoryOptionsRequest extends LookupRequest
{
    protected function prepareForValidation(): void
    {
        $isActive = $this->query('is_active');
        match ($isActive) {
            'true', '1' => $this->merge(['is_active' => true]),
            'false', '0' => $this->merge(['is_active' => false]),
            default => null,
        };
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'search' => ['sometimes', 'nullable', 'string', 'max:100'],
            'is_active' => ['sometimes', 'nullable', 'boolean'],
            'type' => ['sometimes', 'nullable', 'string', Rule::in(LaboratoryCategory::TYPES)],
            'ids' => ['sometimes', 'nullable', 'string', 'max:255', 'regex:/^\d+(,\d+)*$/'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:'.self::MAX_PER_PAGE],
        ];
    }

    protected function sorts(): array
    {
        return ['name' => 'nama'];
    }

    protected function searchColumns(): array
    {
        return ['nama', 'tipe', 'loinc_code', 'snomed_code'];
    }

    /** @param Builder<covariant Model> $query */
    protected function applyFilters(Builder $query): void
    {
        $this->filterStatus($query, static function (Builder $status, bool $active): void {
            if ($active) {
                $status->where('status', '1');
            } else {
                $status->where('status', '!=', '1')->orWhereNull('status');
            }
        });

        $type = $this->validated('type');
        if (is_string($type) && $type !== '') {
            $query->where('tipe', $type);
        }
    }
}
