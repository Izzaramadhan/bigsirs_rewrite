<?php

namespace App\Http\Requests\MasterData\Icd10Code;

use App\Enums\ActiveFlag;
use App\Http\Requests\ListRequest;
use Illuminate\Database\Eloquent\Builder;

final class ListIcd10CodesRequest extends ListRequest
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
            'code' => 'code',
            'name' => 'nama',
            'english_name' => 'nama_en',
            'description' => 'deskripsi',
            'inacbg_code' => 'kode_inacbg',
            'class_1_tariff' => 'tarif_kelas1',
            'class_2_tariff' => 'tarif_kelas2',
            'class_3_tariff' => 'tarif_kelas3',
            'is_medical_history' => 'riwayat_penyakit',
            'is_active' => 'status',
            'created_at' => 'created_at',
        ];
    }

    protected function defaultSort(): array
    {
        return ['code', 'asc'];
    }

    protected function searchColumns(): array
    {
        return ['code', 'nama', 'nama_en', 'deskripsi', 'kode_inacbg', 'deskripsi_inacbg'];
    }

    protected function filters(): array
    {
        return [
            'is_active' => static function (Builder $query, mixed $active): void {
                $query->where('status', $active ? ActiveFlag::Active : ActiveFlag::Inactive);
            },
            'is_medical_history' => static function (Builder $query, mixed $history): void {
                $query->where('riwayat_penyakit', $history ? ActiveFlag::Active : ActiveFlag::Inactive);
            },
        ];
    }

    protected function filterRules(): array
    {
        return [
            'is_active' => ['boolean'],
            'is_medical_history' => ['boolean'],
        ];
    }
}
