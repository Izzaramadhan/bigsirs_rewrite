<?php

namespace App\Http\Resources\MasterData;

use App\Models\MasterData\RoomClass;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class RoomClassOptionResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        /** @var RoomClass $roomClass */
        $roomClass = $this->resource;

        return [
            'id' => $roomClass->id,
            'code' => ($roomClass->kode === null || $roomClass->kode === '') ? null : $roomClass->kode,
            'name' => $roomClass->nama,
            'description' => ($roomClass->deskripsi === null || $roomClass->deskripsi === '') ? null : $roomClass->deskripsi,
            'is_active' => $roomClass->isActive(),
        ];
    }
}
