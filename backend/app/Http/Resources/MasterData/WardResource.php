<?php

namespace App\Http\Resources\MasterData;

use App\Models\MasterData\Ward;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Ward */
final class WardResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'floor_id' => $this->id_lantai,
            'floor' => $this->whenLoaded('floor', function (): ?array {
                if ($this->floor === null) {
                    return null;
                }

                $data = [
                    'id' => $this->floor->id,
                    'building_id' => $this->floor->id_gedung,
                    'name' => $this->floor->nama,
                    'is_active' => $this->floor->isActive(),
                ];

                if ($this->floor->relationLoaded('building')) {
                    $data['building'] = $this->floor->building === null ? null : [
                        'id' => $this->floor->building->id,
                        'name' => $this->floor->building->nama,
                        'is_active' => $this->floor->building->isActive(),
                    ];
                }

                return $data;
            }),
            'floor_display_name' => $this->whenLoaded('floor', fn (): ?string => $this->formatFloorDisplayName()),
            'ward_display_name' => $this->whenLoaded('floor', fn (): string => $this->formatWardDisplayName()),
            'display_name' => $this->whenLoaded('floor', fn (): string => $this->formatWardDisplayName()),
            'code' => ($this->kode === null || $this->kode === '') ? null : $this->kode,
            'name' => $this->nama,
            'description' => ($this->deskripsi === null || $this->deskripsi === '') ? null : $this->deskripsi,
            'is_active' => $this->isActive(),
            'status' => $this->status->value,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }

    private function formatFloorDisplayName(): ?string
    {
        if ($this->floor === null) {
            return null;
        }

        $buildingName = $this->floor->relationLoaded('building') ? $this->floor->building?->nama : null;

        return $buildingName ? "{$this->floor->nama} - {$buildingName}" : $this->floor->nama;
    }

    private function formatWardDisplayName(): string
    {
        $floorDisplay = $this->formatFloorDisplayName();
        $wardName = (string) $this->nama;

        return $floorDisplay ? "{$wardName} ({$floorDisplay})" : $wardName;
    }
}
