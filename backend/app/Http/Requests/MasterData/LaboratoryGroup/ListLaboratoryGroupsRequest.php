<?php

namespace App\Http\Requests\MasterData\LaboratoryGroup;

use App\Http\Requests\ListRequest;
use Illuminate\Database\Eloquent\Builder;

final class ListLaboratoryGroupsRequest extends ListRequest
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
            $legacyDir = $this->query('sort_direction') ?? $this->query('sort_dir');
            if (is_string($legacyDir) && $legacyDir !== '') {
                $merge['direction'] = strtolower($legacyDir);
            } elseif ($this->query->has('sort_desc')) {
                $merge['direction'] = match ($this->query('sort_desc')) {
                    '1', 'true' => 'desc',
                    '0', 'false' => 'asc',
                    default => null,
                };
            } elseif ($this->query->has('sortDesc')) {
                $merge['direction'] = match ($this->query('sortDesc')) {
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
            'price' => 'harga',
            'harga_jaspel' => 'harga_jaspel',
            'is_active' => 'status',
            'created_at' => 'created_at',
        ];
    }

    protected function defaultSort(): array
    {
        return ['name', 'asc'];
    }

    protected function searchColumns(): array
    {
        return ['nama', 'deskripsi', 'loinc_code', 'snomed_code'];
    }

    protected function filters(): array
    {
        return [
            'is_active' => static function (Builder $query, mixed $active): void {
                if ($active) {
                    $query->where('status', '1');
                } else {
                    $query->where(static function (Builder $where): void {
                        $where->where('status', '!=', '1')->orWhereNull('status');
                    });
                }
            },
            'laboratory_category_id' => 'id_kategori_lab',
        ];
    }

    protected function filterRules(): array
    {
        return [
            'is_active' => ['boolean'],
            'laboratory_category_id' => ['integer', 'min:1'],
        ];
    }
}
