<?php

namespace App\Http\Requests\MasterData\Village;

use App\Http\Requests\ListRequest;
use Illuminate\Database\Eloquent\Builder;

final class ListVillagesRequest extends ListRequest
{
    protected function sorts(): array
    {
        return ['name' => 'nama', 'code' => 'kode_kelurahan', 'district_id' => 'id_kecamatan'];
    }

    protected function searchColumns(): array
    {
        return ['nama', 'kode_kelurahan'];
    }

    protected function filters(): array
    {
        return [
            'district_id' => 'id_kecamatan',
            'regency_id' => static function (Builder $query, mixed $id): void {
                $query->whereHas('district', fn (Builder $district) => $district->where('id_kabupaten', $id));
            },
        ];
    }

    protected function filterRules(): array
    {
        return [
            'district_id' => ['string', 'max:7'],
            'regency_id' => ['string', 'max:4'],
        ];
    }
}
