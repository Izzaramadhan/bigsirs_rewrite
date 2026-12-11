<?php

namespace App\Http\Requests\MasterData\MedicalProcedure;

use App\Http\Requests\LookupRequest;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

final class ListMedicalProcedureOptionsRequest extends LookupRequest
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
            'polyclinic_id' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'is_visible' => ['sometimes', 'nullable', 'boolean'],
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
        return ['nama', 'kode', 'icd9_code'];
    }

    /** @param Builder<covariant Model> $query */
    protected function applyFilters(Builder $query): void
    {
        $this->filterStatus($query, static fn (Builder $status, bool $active) => $status->where('status', $active ? '=' : '!=', '1'), 'is_visible');

        if ($this->filled('category_id')) {
            $query->where('id_kategori', $this->integer('category_id'));
        }

        if ($this->filled('polyclinic_id')) {
            $polyclinicId = $this->integer('polyclinic_id');
            $query->where(static function (Builder $poliFilter) use ($polyclinicId): void {
                $poliFilter->whereDoesntHave('polyclinics')
                    ->orWhereHas('polyclinics', static fn (Builder $p) => $p->where('ref_poliklinik.id', $polyclinicId));
            });
        }
    }
}
