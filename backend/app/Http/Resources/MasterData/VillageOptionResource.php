<?php

namespace App\Http\Resources\MasterData;

use App\Models\MasterData\Village;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class VillageOptionResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        /** @var Village $village */
        $village = $this->resource;

        return [
            'id' => $village->id,
            'code' => ($village->kode_kelurahan === null || $village->kode_kelurahan === '') ? null : $village->kode_kelurahan,
            'name' => $village->nama,
            'district_id' => $village->id_kecamatan,
            'district_name' => $village->district?->nama,
            'regency_id' => $village->district?->id_kabupaten,
            'regency_name' => $village->district?->regency?->nama,
        ];
    }
}
