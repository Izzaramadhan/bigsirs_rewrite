<?php

namespace App\Http\Resources\MasterData;

use App\Models\MasterData\MedicineUnit;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class MedicineUnitOptionResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        /** @var MedicineUnit $unit */
        $unit = $this->resource;

        return [
            'id' => $unit->id,
            'name' => $unit->nama,
            'description' => ($unit->deskripsi === null || $unit->deskripsi === '') ? null : $unit->deskripsi,
            'is_active' => $unit->isActive(),
        ];
    }
}
