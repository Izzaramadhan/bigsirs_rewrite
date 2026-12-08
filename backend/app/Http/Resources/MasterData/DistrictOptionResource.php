<?php

namespace App\Http\Resources\MasterData;

use App\Models\MasterData\District;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin District */
final class DistrictOptionResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->kode_kecamatan === '' ? null : $this->kode_kecamatan,
            'name' => $this->nama,
            'regency_id' => $this->id_kabupaten,
        ];
    }
}
