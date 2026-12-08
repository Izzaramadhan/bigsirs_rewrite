<?php

namespace App\Http\Resources\MasterData;

use App\Models\MasterData\RadiologyItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class RadiologyItemOptionResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        /** @var RadiologyItem $item */
        $item = $this->resource;

        return [
            'id' => $item->id,
            'name' => $item->nama,
            'radiology_item_group_id' => $item->id_kelompok_item_rad,
            'group' => ($item->group === null || ! $item->group->exists) ? null : [
                'id' => $item->group->id,
                'name' => $item->group->nama,
                'is_active' => $item->group->isActive(),
            ],
            'is_active' => $item->isActive(),
        ];
    }
}
