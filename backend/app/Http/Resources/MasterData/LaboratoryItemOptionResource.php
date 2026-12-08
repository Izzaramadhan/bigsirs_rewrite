<?php

namespace App\Http\Resources\MasterData;

use App\Models\MasterData\LaboratoryItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class LaboratoryItemOptionResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        /** @var LaboratoryItem $item */
        $item = $this->resource;

        return [
            'id' => $item->id,
            'name' => $item->nama,
            'reference_value' => ($item->standar_normal === null || $item->standar_normal === '') ? null : $item->standar_normal,
            'unit' => ($item->satuan === null || $item->satuan === '') ? null : $item->satuan,
            'is_active' => $item->isActive(),
        ];
    }
}
