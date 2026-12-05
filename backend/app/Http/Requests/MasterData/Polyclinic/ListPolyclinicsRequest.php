<?php

namespace App\Http\Requests\MasterData\Polyclinic;

use App\Enums\ActiveFlag;
use App\Enums\PolyclinicServiceType;
use App\Http\Requests\ListRequest;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rule;

final class ListPolyclinicsRequest extends ListRequest
{
    protected function prepareForValidation(): void
    {
        match ($this->query('is_active')) {
            'true' => $this->merge(['is_active' => true]),
            'false' => $this->merge(['is_active' => false]),
            default => null,
        };
    }

    protected function sorts(): array
    {
        return [
            'name' => 'nama',
            'code' => 'kode',
            'service_type' => 'jenis',
            'quota' => 'kuota',
            'jkn_quota' => 'kuota_jkn',
            'is_active' => 'status',
            'created_at' => 'created_at',
        ];
    }

    protected function searchColumns(): array
    {
        return ['kode', 'nama'];
    }

    protected function filters(): array
    {
        return [
            'service_type' => 'jenis',
            'is_active' => static function (Builder $query, mixed $active): void {
                $query->where('status', $active ? ActiveFlag::Active : ActiveFlag::Inactive);
            },
        ];
    }

    protected function filterRules(): array
    {
        return [
            'service_type' => [Rule::enum(PolyclinicServiceType::class)],
            'is_active' => ['boolean'],
        ];
    }
}
