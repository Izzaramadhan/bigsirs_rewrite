<?php

namespace App\Http\Requests\MasterData\Doctor;

use App\Enums\ActiveFlag;
use App\Http\Requests\ListRequest;
use Illuminate\Database\Eloquent\Builder;

final class ListDoctorsRequest extends ListRequest
{
    protected function prepareForValidation(): void
    {
        match ($this->query('is_active')) {
            'true', '1' => $this->merge(['is_active' => true]),
            'false', '0' => $this->merge(['is_active' => false]),
            default => null,
        };
    }

    protected function sorts(): array
    {
        return [
            'name' => 'master_person_index.nama',
            'specialization_id' => 'ref_dokter.id_spesialisasi',
            'str_number' => 'ref_dokter.no_str',
            'sip_number' => 'ref_dokter.sip',
            'is_active' => 'ref_dokter.status',
            'created_at' => 'ref_dokter.created_at',
        ];
    }

    protected function defaultSort(): array
    {
        return ['name', 'asc'];
    }

    protected function searchColumns(): array
    {
        return [
            'master_person_index.nama',
            'ref_dokter.no_str',
            'ref_dokter.sip',
            'ref_dokter.kode_dpjp',
            'ref_dokter.kode_antrian',
        ];
    }

    protected function filters(): array
    {
        return [
            'specialization_id' => 'ref_dokter.id_spesialisasi',
            'is_active' => static function (Builder $query, mixed $active): void {
                $query->where('ref_dokter.status', $active ? ActiveFlag::Active : ActiveFlag::Inactive);
            },
        ];
    }

    protected function filterRules(): array
    {
        return [
            'specialization_id' => ['integer', 'min:1'],
            'is_active' => ['boolean'],
        ];
    }
}
