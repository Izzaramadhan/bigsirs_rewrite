<?php

namespace App\Http\Resources\MasterData;

use App\Models\MasterData\RadiologyType;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class RadiologyTypeOptionResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        /** @var RadiologyType $type */
        $type = $this->resource;

        return [
            'id' => $type->id,
            'name' => $type->nama,
            'description' => ($type->deskripsi === null || $type->deskripsi === '') ? null : $type->deskripsi,
            'is_active' => $type->isActive(),
        ];
    }
}
