<?php

namespace App\Http\Resources\MasterData;

use App\Models\MasterData\LaboratoryCategory;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin LaboratoryCategory */
final class LaboratoryCategoryResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->nama,
            'description' => ($this->deskripsi === null || $this->deskripsi === '') ? null : $this->deskripsi,
            'type' => ($this->tipe === null || $this->tipe === '') ? null : $this->tipe,
            'loinc_code' => ($this->loinc_code === null || $this->loinc_code === '') ? null : $this->loinc_code,
            'loinc_url' => ($this->loinc_url === null || $this->loinc_url === '') ? null : $this->loinc_url,
            'snomed_code' => ($this->snomed_code === null || $this->snomed_code === '') ? null : $this->snomed_code,
            'snomed_url' => ($this->snomed_url === null || $this->snomed_url === '') ? null : $this->snomed_url,
            'is_active' => $this->isActive(),
            'status' => $this->status,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
