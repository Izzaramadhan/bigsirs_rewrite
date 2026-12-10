<?php

namespace App\Http\Requests\MasterData\Village;

use App\Http\Requests\LookupRequest;

final class ListDistrictOptionsRequest extends LookupRequest
{
    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return [
            'regency_id' => ['sometimes', 'nullable', 'string', 'max:4'],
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
        return ['nama', 'kode_kecamatan'];
    }

    protected function filters(): array
    {
        return ['regency_id' => 'id_kabupaten'];
    }
}
