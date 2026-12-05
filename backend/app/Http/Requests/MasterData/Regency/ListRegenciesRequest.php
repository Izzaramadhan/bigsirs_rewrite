<?php

namespace App\Http\Requests\MasterData\Regency;

use App\Http\Requests\ListRequest;

final class ListRegenciesRequest extends ListRequest
{
    protected function sorts(): array
    {
        return ['name' => 'nama', 'code' => 'kode_kabupaten', 'province_id' => 'id_provinsi'];
    }

    protected function searchColumns(): array
    {
        return ['nama', 'kode_kabupaten'];
    }

    protected function filters(): array
    {
        return ['province_id' => 'id_provinsi'];
    }

    protected function filterRules(): array
    {
        return ['province_id' => ['string', 'max:2']];
    }
}
