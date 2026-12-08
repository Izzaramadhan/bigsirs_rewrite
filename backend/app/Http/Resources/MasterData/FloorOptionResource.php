<?php

namespace App\Http\Resources\MasterData;

use App\Models\MasterData\Floor;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class FloorOptionResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        /** @var Floor $floor */
        $floor = $this->resource;

        $buildingName = $floor->building?->nama;
        $displayName = $buildingName ? "{$floor->nama} - {$buildingName}" : (string) $floor->nama;

        return [
            'id' => $floor->id,
            'building_id' => $floor->id_gedung,
            'building' => $floor->building === null ? null : [
                'id' => $floor->building->id,
                'name' => $floor->building->nama,
            ],
            'building_name' => $buildingName,
            'name' => $floor->nama,
            'display_name' => $displayName,
            'description' => ($floor->deskripsi === null || $floor->deskripsi === '') ? null : $floor->deskripsi,
            'is_active' => $floor->isActive(),
        ];
    }
}
