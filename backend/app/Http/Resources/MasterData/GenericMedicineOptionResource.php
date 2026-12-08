<?php

namespace App\Http\Resources\MasterData;

use App\Models\MasterData\GenericMedicine;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class GenericMedicineOptionResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        /** @var GenericMedicine $generic */
        $generic = $this->resource;

        return [
            'id' => $generic->id,
            'name' => $generic->nama_objek,
            'dosage_form' => ($generic->sediaan === null || $generic->sediaan === '') ? null : $generic->sediaan,
            'is_active' => $generic->isActive(),
        ];
    }
}
