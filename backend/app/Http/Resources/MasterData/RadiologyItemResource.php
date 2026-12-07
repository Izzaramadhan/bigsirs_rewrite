<?php

namespace App\Http\Resources\MasterData;

use App\Models\MasterData\RadiologyItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin RadiologyItem */
final class RadiologyItemResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->nama,
            'radiology_item_group_id' => $this->id_kelompok_item_rad,
            'group' => $this->whenLoaded('group', function (): ?array {
                if ($this->group === null || ! $this->group->exists) {
                    return null;
                }

                return [
                    'id' => $this->group->id,
                    'name' => $this->group->nama,
                    'is_active' => $this->group->isActive(),
                ];
            }),
            'is_active' => $this->isActive(),
            'status' => $this->status,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
