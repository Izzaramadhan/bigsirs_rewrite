<?php

namespace App\Http\Resources\MasterData;

use App\Models\MasterData\RadiologyCategory;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class RadiologyCategoryOptionResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        /** @var RadiologyCategory $category */
        $category = $this->resource;

        return [
            'id' => $category->id,
            'name' => $category->nama,
            'description' => ($category->deskripsi === null || $category->deskripsi === '') ? null : $category->deskripsi,
            'loinc_code' => ($category->loinc_code === null || $category->loinc_code === '') ? null : $category->loinc_code,
            'snomed_code' => ($category->snomed_code === null || $category->snomed_code === '') ? null : $category->snomed_code,
            'is_active' => $category->isActive(),
        ];
    }
}
