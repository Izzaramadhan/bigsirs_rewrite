<?php

namespace App\Http\Resources\MasterData;

use App\Enums\ActiveFlag;
use App\Models\MasterData\Position;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class PositionOptionResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        /** @var Position $position */
        $position = $this->resource;

        return [
            'id' => $position->id,
            'code' => $position->kode,
            'name' => $position->jabatan,
            'description' => $position->deskripsi,
            'is_active' => $position->status === ActiveFlag::Active,
        ];
    }
}
