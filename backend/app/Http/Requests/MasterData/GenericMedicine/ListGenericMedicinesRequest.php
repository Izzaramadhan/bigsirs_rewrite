<?php

namespace App\Http\Requests\MasterData\GenericMedicine;

use App\Http\Requests\ListRequest;
use Illuminate\Database\Eloquent\Builder;

final class ListGenericMedicinesRequest extends ListRequest
{
    protected function prepareForValidation(): void
    {
        $merge = [];

        match ($this->query('is_active')) {
            'true', '1' => $merge['is_active'] = true,
            'false', '0' => $merge['is_active'] = false,
            default => null,
        };

        if ($merge !== []) {
            $this->merge($merge);
        }
    }

    protected function sorts(): array
    {
        return [
            'id' => 'id',
            'name' => 'nama_objek',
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
        return ['nama_objek', 'sediaan'];
    }

    protected function filters(): array
    {
        return [
            'is_active' => static function (Builder $query, mixed $active): void {
                if ($active) {
                    $query->where('status', 1);
                } else {
                    $query->where(static function (Builder $where): void {
                        $where->where('status', '!=', 1)->orWhereNull('status');
                    });
                }
            },
        ];
    }

    protected function filterRules(): array
    {
        return [
            'is_active' => ['boolean'],
        ];
    }
}
