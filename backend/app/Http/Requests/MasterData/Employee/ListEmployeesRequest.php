<?php

namespace App\Http\Requests\MasterData\Employee;

use App\Enums\ActiveFlag;
use App\Http\Requests\ListRequest;
use Illuminate\Database\Eloquent\Builder;

final class ListEmployeesRequest extends ListRequest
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
            'id' => 'ref_pegawai.id',
            'code' => 'ref_pegawai.nip',
            'name' => 'master_person_index.nama',
            'position_id' => 'ref_pegawai.id_jabatan',
            'is_active' => 'ref_pegawai.status',
            'created_at' => 'ref_pegawai.created_at',
        ];
    }

    protected function defaultSort(): array
    {
        return ['name', 'asc'];
    }

    protected function searchColumns(): array
    {
        return [
            'ref_pegawai.nip',
            'master_person_index.nama',
            'ref_jabatan.jabatan',
        ];
    }

    protected function filters(): array
    {
        return [
            'position_id' => 'ref_pegawai.id_jabatan',
            'is_active' => static function (Builder $query, mixed $active): void {
                $query->where('ref_pegawai.status', $active ? ActiveFlag::Active : ActiveFlag::Inactive);
            },
        ];
    }

    protected function filterRules(): array
    {
        return [
            'position_id' => ['integer', 'min:1'],
            'is_active' => ['boolean'],
        ];
    }
}
