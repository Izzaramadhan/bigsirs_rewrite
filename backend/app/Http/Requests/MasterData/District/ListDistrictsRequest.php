<?php

namespace App\Http\Requests\MasterData\District;

use App\Http\Requests\ListRequest;

final class ListDistrictsRequest extends ListRequest
{
    protected function sorts(): array
    {
        return ['name' => 'nama', 'code' => 'kode_kecamatan', 'regency_id' => 'id_kabupaten'];
    }

    protected function searchColumns(): array
    {
        return ['nama', 'kode_kecamatan'];
    }

    protected function filters(): array
    {
        return ['regency_id' => 'id_kabupaten'];
    }

    protected function filterRules(): array
    {
        return ['regency_id' => ['string', 'max:4']];
    }
}
