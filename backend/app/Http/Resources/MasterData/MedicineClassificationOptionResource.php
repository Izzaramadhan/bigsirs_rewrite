<?php

namespace App\Http\Resources\MasterData;

use App\Models\MasterData\MedicineClassification;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class MedicineClassificationOptionResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        /** @var MedicineClassification $classification */
        $classification = $this->resource;

        return [
            'id' => $classification->id,
            'name' => $classification->name,
            'description' => ($classification->description === null || $classification->description === '') ? null : $classification->description,
            'is_active' => $classification->isActive(),
        ];
    }
}
