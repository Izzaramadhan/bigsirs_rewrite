<?php

namespace App\Http\Resources\MasterData;

use App\Enums\ActiveFlag;
use App\Models\MasterData\TariffComponent;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class TariffComponentOptionResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        /** @var TariffComponent $component */
        $component = $this->resource;

        return [
            'id' => $component->id,
            'code' => ($component->kode === null || $component->kode === '') ? null : $component->kode,
            'name' => $component->nama,
            'description' => ($component->deskripsi === null || $component->deskripsi === '') ? null : $component->deskripsi,
            'is_active' => $component->status === ActiveFlag::Active,
        ];
    }
}
