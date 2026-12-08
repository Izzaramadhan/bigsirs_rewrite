<?php

namespace App\Http\Resources\MasterData;

use App\Enums\ActiveFlag;
use App\Models\MasterData\Polyclinic;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class PolyclinicOptionResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        /** @var Polyclinic $polyclinic */
        $polyclinic = $this->resource;

        return [
            'id' => $polyclinic->id,
            'code' => ($polyclinic->kode === null || $polyclinic->kode === '') ? null : $polyclinic->kode,
            'name' => $polyclinic->nama,
            'service_type' => $polyclinic->jenis?->value,
            'is_active' => $polyclinic->status === ActiveFlag::Active,
        ];
    }
}
