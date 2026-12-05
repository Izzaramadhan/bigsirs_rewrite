<?php

namespace App\Http\Requests\MasterData\Guarantor;

use App\Enums\GuarantorType;
use App\Http\Requests\ListRequest;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rule;

final class ListGuarantorsRequest extends ListRequest
{
    protected function prepareForValidation(): void
    {
        foreach (['is_active', 'is_government'] as $field) {
            match ($this->query($field)) {
                'true' => $this->merge([$field => true]),
                'false' => $this->merge([$field => false]),
                default => null,
            };
        }
    }

    protected function sorts(): array
    {
        return [
            'name' => 'jenis_asuransi',
            'is_government' => 'pemerintah',
            'inacbg_id' => 'id_inacbg',
            'is_active' => 'status',
            'created_at' => 'created_at',
        ];
    }

    protected function searchColumns(): array
    {
        return ['jenis_asuransi', 'kode', 'id_inacbg'];
    }

    protected function filters(): array
    {
        return [
            'is_active' => static function (Builder $query, mixed $active): void {
                $query->where('status', $active ? 1 : 0);
            },
            'is_government' => static function (Builder $query, mixed $government): void {
                $query->where('pemerintah', $government ? 1 : 0);
            },
            'type' => 'type',
        ];
    }

    protected function filterRules(): array
    {
        return [
            'is_active' => ['boolean'],
            'is_government' => ['boolean'],
            'type' => [Rule::enum(GuarantorType::class)],
        ];
    }
}
