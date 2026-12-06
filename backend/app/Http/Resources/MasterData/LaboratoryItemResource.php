<?php

namespace App\Http\Resources\MasterData;

use App\Models\MasterData\LaboratoryItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin LaboratoryItem */
final class LaboratoryItemResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->nama,
            'reference_value' => ($this->standar_normal === null || $this->standar_normal === '') ? null : $this->standar_normal,
            'unit' => ($this->satuan === null || $this->satuan === '') ? null : $this->satuan,
            'lionic_code' => ($this->lionic_code === null || $this->lionic_code === '') ? null : $this->lionic_code,
            'lionic_name' => ($this->lionic_name === null || $this->lionic_name === '') ? null : $this->lionic_name,
            'lionic_link' => ($this->lionic_link === null || $this->lionic_link === '') ? null : $this->lionic_link,
            'is_active' => $this->isActive(),
            'status' => $this->status,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
