<?php

namespace App\Http\Resources\MasterData;

use App\Models\MasterData\DietType;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class DietTypeOptionResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        /** @var DietType $dietType */
        $dietType = $this->resource;

        return [
            'id' => $dietType->id,
            'name' => $dietType->nama,
            'description' => ($dietType->deskripsi === null || $dietType->deskripsi === '') ? null : $dietType->deskripsi,
        ];
    }
}
