<?php

namespace App\Http\Resources\MasterData;

use App\Models\MasterData\Regency;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Regency */
final class RegencyResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->nama,
            'code' => $this->kode_kabupaten === '' ? null : $this->kode_kabupaten,
            'province_id' => $this->id_provinsi,
            'province_name' => $this->whenLoaded('province', fn () => $this->province?->nama),
            'is_active' => $this->status === 1,
        ];
    }
}
