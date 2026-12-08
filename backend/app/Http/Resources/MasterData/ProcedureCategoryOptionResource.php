<?php

namespace App\Http\Resources\MasterData;

use App\Models\MasterData\ProcedureCategory;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class ProcedureCategoryOptionResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        /** @var ProcedureCategory $category */
        $category = $this->resource;

        return [
            'id' => $category->id,
            'code' => ($category->kode === null || $category->kode === '') ? null : $category->kode,
            'name' => $category->nama,
            'description' => $category->deskripsi === '' ? null : $category->deskripsi,
            'is_active' => $category->status === 1,
        ];
    }
}
