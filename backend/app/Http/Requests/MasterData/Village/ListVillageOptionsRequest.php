<?php

namespace App\Http\Requests\MasterData\Village;

use App\Http\Requests\LookupRequest;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

final class ListVillageOptionsRequest extends LookupRequest
{
    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return [
            'district_id' => ['sometimes', 'nullable', 'string', 'max:7'],
            'search' => ['sometimes', 'nullable', 'string', 'max:100'],
            'page' => ['sometimes', 'integer', 'min:1'],
        ];
    }

    protected function sorts(): array
    {
        return ['name' => 'nama'];
    }

    protected function searchColumns(): array
    {
        return ['nama', 'kode_kelurahan'];
    }

    protected function searchRelations(): array
    {
        return [
            'district' => ['nama'],
        ];
    }

    /** @param Builder<covariant Model> $query */
    protected function applyFilters(Builder $query): void
    {
        $districtId = $this->validated('district_id');
        if ($districtId !== null) {
            $query->where('id_kecamatan', $districtId);
        }
    }
}
