<?php

namespace App\Http\Requests\MasterData\Doctor;

use App\Enums\ActiveFlag;
use App\Http\Requests\LookupRequest;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

final class ListSpecializationOptionsRequest extends LookupRequest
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

    protected function sorts(): array
    {
        return ['name' => 'nama_spesialisasi'];
    }

    protected function searchColumns(): array
    {
        return ['nama_spesialisasi', 'kode'];
    }

    /** @param Builder<covariant Model> $query */
    protected function applyFilters(Builder $query): void
    {
        if ($this->has('is_active') && $this->validated('is_active') !== null) {
            $query->where('status', $this->boolean('is_active') ? ActiveFlag::Active : ActiveFlag::Inactive);
        } elseif (! $this->has('is_active')) {
            $query->where('status', ActiveFlag::Active);
        }
    }
}
