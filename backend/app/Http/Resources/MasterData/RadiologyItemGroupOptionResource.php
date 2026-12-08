<?php

namespace App\Http\Resources\MasterData;

use App\Models\MasterData\RadiologyItemGroup;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class RadiologyItemGroupOptionResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        /** @var RadiologyItemGroup $group */
        $group = $this->resource;

        return [
            'id' => $group->id,
            'name' => $group->nama,
            'description' => ($group->deskripsi === null || $group->deskripsi === '') ? null : $group->deskripsi,
            'is_active' => $group->isActive(),
        ];
    }
}
