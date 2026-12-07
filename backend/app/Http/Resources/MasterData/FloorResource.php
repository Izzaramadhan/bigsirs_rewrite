<?php

namespace App\Http\Resources\MasterData;

use App\Models\MasterData\Floor;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Floor */
final class FloorResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'building_id' => $this->id_gedung,
            'building' => $this->whenLoaded('building', function (): ?array {
                if ($this->building === null) {
                    return null;
                }

                return [
                    'id' => $this->building->id,
                    'name' => $this->building->nama,
                    'is_active' => $this->building->isActive(),
                ];
            }),
            'building_name' => $this->whenLoaded('building', fn (): ?string => $this->building?->nama),
            'display_name' => $this->whenLoaded('building', fn (): string => $this->building?->nama ? "{$this->nama} - {$this->building->nama}" : (string) $this->nama),
            'name' => $this->nama,
            'description' => ($this->deskripsi === null || $this->deskripsi === '') ? null : $this->deskripsi,
            'is_active' => $this->isActive(),
            'status' => $this->status->value,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
