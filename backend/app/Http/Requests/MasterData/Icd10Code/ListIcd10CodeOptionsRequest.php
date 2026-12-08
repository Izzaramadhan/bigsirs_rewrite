<?php

namespace App\Http\Requests\MasterData\Icd10Code;

use App\Enums\ActiveFlag;
use App\Http\Requests\LookupRequest;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

final class ListIcd10CodeOptionsRequest extends LookupRequest
{
    protected function prepareForValidation(): void
    {
        $merge = [];

        foreach (['is_active', 'is_medical_history'] as $key) {
            match ($this->query($key)) {
                'true', '1' => $merge[$key] = true,
                'false', '0' => $merge[$key] = false,
                default => null,
            };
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
            'is_active' => ['sometimes', 'nullable', 'boolean'],
            'is_medical_history' => ['sometimes', 'nullable', 'boolean'],
            'ids' => ['sometimes', 'nullable', 'string', 'max:255', 'regex:/^\d+(,\d+)*$/'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:'.self::MAX_PER_PAGE],
        ];
    }

    protected function sorts(): array
    {
        return ['name' => 'code'];
    }

    protected function searchColumns(): array
    {
        return ['code', 'nama', 'nama_en', 'kode_inacbg'];
    }

    /** @param Builder<covariant Model> $query */
    protected function applyFilters(Builder $query): void
    {
        $this->filterStatus($query, static fn (Builder $status, bool $active) => $status->where('status', $active ? ActiveFlag::Active : ActiveFlag::Inactive));

        if ($this->has('is_medical_history') && $this->validated('is_medical_history') !== null) {
            $historyFlag = $this->boolean('is_medical_history') ? ActiveFlag::Active : ActiveFlag::Inactive;
            $query->where('riwayat_penyakit', $historyFlag);
        }
    }
}
