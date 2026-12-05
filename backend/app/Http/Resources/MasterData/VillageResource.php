<?php

namespace App\Http\Resources\MasterData;

use App\Models\MasterData\Village;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Village */
final class VillageResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->nama,
            'code' => ($this->kode_kelurahan === null || $this->kode_kelurahan === '') ? null : $this->kode_kelurahan,
            'district_id' => $this->id_kecamatan,
            'district_name' => $this->whenLoaded('district', fn () => $this->district?->nama),
            'regency_id' => $this->whenLoaded('district', fn () => $this->district?->id_kabupaten),
            'regency_name' => $this->whenLoaded('district', fn () => $this->district?->regency?->nama),
            'is_active' => $this->status === 1,
        ];
    }
}
