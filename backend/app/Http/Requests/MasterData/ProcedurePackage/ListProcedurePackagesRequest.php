<?php

namespace App\Http\Requests\MasterData\ProcedurePackage;

use App\Enums\ActiveFlag;
use App\Http\Requests\ListRequest;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

final class ListProcedurePackagesRequest extends ListRequest
{
    protected function prepareForValidation(): void
    {
        $merge = [];

        match ($this->query('is_active')) {
            'true', '1' => $merge['is_active'] = true,
            'false', '0' => $merge['is_active'] = false,
            default => null,
        };

        if (! $this->query->has('sort')) {
            $legacySort = $this->query('sort_by') ?? $this->query('sortBy');
            if (is_string($legacySort) && $legacySort !== '') {
                $merge['sort'] = $legacySort;
            }
        }

        if (! $this->query->has('direction')) {
            $legacyDir = $this->query('sort_dir');
            if (is_string($legacyDir) && $legacyDir !== '') {
                $merge['direction'] = strtolower($legacyDir);
            } elseif ($this->query->has('sort_desc')) {
                $merge['direction'] = match ($this->query('sort_desc')) {
                    '1', 'true' => 'desc',
                    '0', 'false' => 'asc',
                    default => null,
                };
            }
        }

        if ($merge !== []) {
            $this->merge(array_filter($merge, static fn (mixed $v): bool => $v !== null));
        }
    }

    protected function sorts(): array
    {
        return [
            'id' => 'id',
            'name' => 'nama',
            'total_amount' => 'id',
            'is_active' => 'status',
            'created_at' => 'created_at',
        ];
    }

    protected function defaultSort(): array
    {
        return ['created_at', 'desc'];
    }

    protected function searchColumns(): array
    {
        return ['nama'];
    }

    protected function filters(): array
    {
        return [
            'is_active' => static function (Builder $query, mixed $active): void {
                $query->where('status', $active ? ActiveFlag::Active : ActiveFlag::Inactive);
            },
        ];
    }

    protected function filterRules(): array
    {
        return [
            'is_active' => ['boolean'],
        ];
    }

    /**
     * @template TModel of \Illuminate\Database\Eloquent\Model
     *
     * @param  Builder<TModel>  $query
     * @return LengthAwarePaginator<int, TModel>
     */
    public function paginate(Builder $query): LengthAwarePaginator
    {
        $query = $this->apply($query);

        if ($this->validated('sort') === 'total_amount') {
            $direction = ($this->validated('direction') ?? 'asc') === 'desc' ? 'desc' : 'asc';
            $query->reorder()
                ->orderByRaw(
                    "(SELECT COALESCE(SUM(COALESCE(t.harga, 0)), 0) FROM map_paket_tindakan m INNER JOIN ref_tarif_tindakan t ON t.id = m.id_ref_tarif_tindakan AND t.deleted_at = '0000-00-00 00:00:00' WHERE m.id_ref_paket_tindakan = ref_paket_tindakan.id AND m.deleted_at IS NULL) {$direction}"
                )
                ->orderBy($query->qualifyColumn('id'), $direction);
        }

        return $query->paginate($this->perPage())->withQueryString();
    }
}
