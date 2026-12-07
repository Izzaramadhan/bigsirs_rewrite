<?php

namespace App\Http\Requests\MasterData\Medicine;

use App\Http\Requests\ListRequest;
use Illuminate\Database\Eloquent\Builder;

final class ListMedicinesRequest extends ListRequest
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
            'code' => 'kode',
            'name' => 'nama',
            'kfa_code' => 'kode_kfa',
            'function' => 'fungsi',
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
        return ['kode', 'nama', 'kode_kfa', 'fungsi', 'deskripsi'];
    }

    protected function filters(): array
    {
        return [
            'category_id' => static function (Builder $query, mixed $categoryId): void {
                $query->where('id_kategori_obat', (int) $categoryId);
            },
            'unit_id' => static function (Builder $query, mixed $unitId): void {
                $query->where('id_satuan_obat', (int) $unitId);
            },
            'classification_id' => static function (Builder $query, mixed $classificationId): void {
                $query->where('id_golongan', (int) $classificationId);
            },
            'route_id' => static function (Builder $query, mixed $routeId): void {
                $query->where('id_obat_jalur_masuk', (int) $routeId);
            },
            'generic_medicine_id' => static function (Builder $query, mixed $genericId): void {
                $query->where('id_generik', (int) $genericId);
            },
            'is_active' => static function (Builder $query, mixed $active): void {
                if ($active) {
                    $query->where('status', '1');
                } else {
                    $query->where(static function (Builder $where): void {
                        $where->where('status', '!=', '1')->orWhereNull('status');
                    });
                }
            },
        ];
    }

    protected function filterRules(): array
    {
        return [
            'category_id' => ['integer', 'min:1'],
            'unit_id' => ['integer', 'min:1'],
            'classification_id' => ['integer', 'min:1'],
            'route_id' => ['integer', 'min:1'],
            'generic_medicine_id' => ['integer', 'min:1'],
            'is_active' => ['boolean'],
        ];
    }
}
