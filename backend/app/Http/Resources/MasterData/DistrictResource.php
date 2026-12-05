<?php

namespace App\Http\Resources\MasterData;

use App\Models\MasterData\District;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin District */
final class DistrictResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->nama,
            'code' => $this->kode_kecamatan === '' ? null : $this->kode_kecamatan,
            'regency_id' => $this->id_kabupaten,
            'regency_name' => $this->whenLoaded('regency', fn () => $this->regency?->nama),
            'is_active' => $this->status === 1,
        ];
    }
}
