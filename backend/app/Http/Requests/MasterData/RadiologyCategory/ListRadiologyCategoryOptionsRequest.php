<?php

namespace App\Http\Requests\MasterData\RadiologyCategory;

use App\Http\Requests\LookupRequest;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

final class ListRadiologyCategoryOptionsRequest extends LookupRequest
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
        return ['nama', 'deskripsi', 'loinc_code', 'snomed_code'];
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
    }
}
