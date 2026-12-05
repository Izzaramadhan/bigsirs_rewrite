<?php

namespace App\Http\Resources\MasterData;

use App\Models\MasterData\TariffType;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin TariffType */
final class TariffTypeResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => ($this->kode === null || $this->kode === '') ? null : $this->kode,
            'name' => $this->nama,
            'description' => $this->deskripsi === '' ? null : $this->deskripsi,
            'is_active' => $this->status === 1,
            'components' => TariffTypeComponentResource::collection($this->whenLoaded('components')),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
