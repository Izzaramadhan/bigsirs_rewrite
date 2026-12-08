<?php

namespace App\Http\Resources\MasterData;

use App\Models\MasterData\Ward;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class WardOptionResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        /** @var Ward $ward */
        $ward = $this->resource;

        $floor = $ward->floor;
        $building = $floor?->building;
        $floorDisplay = $floor ? ($building?->nama ? "{$floor->nama} - {$building->nama}" : (string) $floor->nama) : null;
        $displayName = $floorDisplay ? "{$ward->nama} ({$floorDisplay})" : (string) $ward->nama;

        return [
            'id' => $ward->id,
            'floor_id' => $ward->id_lantai,
            'building_id' => $floor?->id_gedung,
            'floor' => $floor === null ? null : [
                'id' => $floor->id,
                'building_id' => $floor->id_gedung,
                'name' => $floor->nama,
                'building' => $building === null ? null : [
                    'id' => $building->id,
                    'name' => $building->nama,
                ],
            ],
            'floor_display_name' => $floorDisplay,
            'ward_display_name' => $displayName,
            'display_name' => $displayName,
            'code' => ($ward->kode === null || $ward->kode === '') ? null : $ward->kode,
            'name' => $ward->nama,
            'description' => ($ward->deskripsi === null || $ward->deskripsi === '') ? null : $ward->deskripsi,
            'is_active' => $ward->isActive(),
        ];
    }
}
