<?php

namespace App\Http\Resources\MasterData;

use App\Models\MasterData\GenericMedicine;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin GenericMedicine */
final class GenericMedicineResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->nama_objek,
            'dosage_form' => ($this->sediaan === null || $this->sediaan === '') ? null : $this->sediaan,
            'is_active' => $this->isActive(),
            'status' => $this->status,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
