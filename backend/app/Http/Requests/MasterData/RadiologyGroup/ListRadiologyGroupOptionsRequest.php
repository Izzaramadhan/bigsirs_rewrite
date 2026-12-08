<?php

namespace App\Http\Requests\MasterData\RadiologyGroup;

use App\Http\Requests\LookupRequest;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

final class ListRadiologyGroupOptionsRequest extends LookupRequest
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
            'category_id' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'type_id' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'activity_type_id' => ['sometimes', 'nullable', 'integer', 'min:1'],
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
        return ['nama'];
    }

    /** @param Builder<covariant Model> $query */
    protected function applyFilters(Builder $query): void
    {
        $selectedIds = $this->selectedIds();

        foreach ([
            'category_id' => 'id_kategori_rad',
            'type_id' => 'id_tipe_rad',
            'activity_type_id' => 'id_ref_jenis_kegiatan',
        ] as $param => $column) {
            if ($this->filled($param)) {
                $filterId = $this->integer($param);
                $query->where(function (Builder $where) use ($column, $filterId, $selectedIds): void {
                    $where->where($column, $filterId);

                    if ($selectedIds !== []) {
                        $where->orWhereIn('id', $selectedIds);
                    }
                });
            }
        }

        $this->filterStatus($query, static fn (Builder $status, bool $active) => $status->where('status', $active ? 1 : 0));
    }
}
