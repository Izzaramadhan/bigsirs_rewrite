<?php

namespace App\Http\Requests\MasterData\MedicalProcedure;

use App\Http\Requests\ListRequest;
use Illuminate\Database\Eloquent\Builder;

final class ListMedicalProceduresRequest extends ListRequest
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
            'code' => 'kode',
            'name' => 'nama',
            'price' => 'harga',
            'is_visible' => 'status',
            'created_at' => 'created_at',
        ];
    }

    protected function defaultSort(): array
    {
        return ['created_at', 'desc'];
    }

    protected function searchColumns(): array
    {
        return ['nama', 'kode', 'icd9_code'];
    }

    protected function filters(): array
    {
        return [
            'category_id' => 'id_kategori',
            'tariff_type_id' => static function (Builder $query, mixed $tariffTypeId): void {
                $id = (int) $tariffTypeId;
                $query->where(static function (Builder $where) use ($id): void {
                    $where->where('id_jenis_tarif', $id)
                        ->orWhereHas('tariffComponents.tariffTypeComponent', static function (Builder $ttc) use ($id): void {
                            $ttc->where('id_jenis_tarif', $id);
                        });
                });
            },
            'polyclinic_id' => static function (Builder $query, mixed $polyclinicId): void {
                $id = (int) $polyclinicId;
                $query->whereHas('polyclinics', static function (Builder $polyclinic) use ($id): void {
                    $polyclinic->where('ref_poliklinik.id', $id);
                });
            },
            'is_visible' => static function (Builder $query, mixed $visible): void {
                if ($visible) {
                    $query->where('status', '1');
                } else {
                    $query->where('status', '!=', '1');
                }
            },
        ];
    }

    protected function filterRules(): array
    {
        return [
            'category_id' => ['integer', 'min:1'],
            'tariff_type_id' => ['integer', 'min:1'],
            'polyclinic_id' => ['integer', 'min:1'],
            'is_visible' => ['boolean'],
        ];
    }
}
