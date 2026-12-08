<?php

namespace App\Http\Resources\MasterData;

use App\Models\MasterData\MedicationSigna;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class MedicationSignaOptionResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        /** @var MedicationSigna $signa */
        $signa = $this->resource;

        return [
            'id' => $signa->id,
            'name' => $signa->nama,
            'is_active' => $signa->isActive(),
        ];
    }
}
