<?php

namespace App\Http\Resources\MasterData;

use App\Models\MasterData\MedicineCategory;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class MedicineCategoryOptionResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        /** @var MedicineCategory $category */
        $category = $this->resource;

        return [
            'id' => $category->id,
            'name' => $category->nama,
            'description' => ($category->deskripsi === null || $category->deskripsi === '') ? null : $category->deskripsi,
            'is_active' => $category->isActive(),
        ];
    }
}
