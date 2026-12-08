<?php

namespace App\Http\Resources\MasterData;

use App\Models\MasterData\Building;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class BuildingOptionResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        /** @var Building $building */
        $building = $this->resource;

        return [
            'id' => $building->id,
            'name' => $building->nama,
            'description' => ($building->deskripsi === null || $building->deskripsi === '') ? null : $building->deskripsi,
            'is_active' => $building->isActive(),
        ];
    }
}
