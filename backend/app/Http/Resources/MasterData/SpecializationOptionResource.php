<?php

namespace App\Http\Resources\MasterData;

use App\Enums\ActiveFlag;
use App\Models\MasterData\Specialization;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class SpecializationOptionResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        /** @var Specialization $spec */
        $spec = $this->resource;

        return [
            'id' => $spec->id,
            'code' => ($spec->kode === null || $spec->kode === '') ? null : $spec->kode,
            'name' => $spec->nama_spesialisasi,
            'title' => $spec->title,
            'is_active' => $spec->status === ActiveFlag::Active,
        ];
    }
}
