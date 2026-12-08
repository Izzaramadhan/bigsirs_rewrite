<?php

namespace App\Http\Resources\MasterData;

use App\Models\MasterData\LetterType;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class LetterTypeOptionResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        /** @var LetterType $letterType */
        $letterType = $this->resource;

        return [
            'id' => $letterType->id,
            'name' => $letterType->nama,
            'description' => ($letterType->deskripsi === null || $letterType->deskripsi === '') ? null : $letterType->deskripsi,
            'legacy_resource' => ($letterType->resource === null || $letterType->resource === '') ? null : $letterType->resource,
        ];
    }
}
