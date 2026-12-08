<?php

namespace App\Http\Resources\MasterData;

use App\Models\MasterData\RadiologyGroup;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class RadiologyGroupOptionResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        /** @var RadiologyGroup $group */
        $group = $this->resource;

        return [
            'id' => $group->id,
            'name' => $group->nama,
            'radiology_category_id' => $group->id_kategori_rad,
            'radiology_type_id' => $group->id_tipe_rad,
            'activity_type_id' => $group->id_ref_jenis_kegiatan,
            'price' => $group->harga,
            'interpretation_price' => $group->harga_interpretasi,
            'category' => ($group->category === null || ! $group->category->exists) ? null : [
                'id' => $group->category->id,
                'name' => $group->category->nama,
                'is_active' => $group->category->isActive(),
            ],
            'type' => ($group->type === null || ! $group->type->exists) ? null : [
                'id' => $group->type->id,
                'name' => $group->type->nama,
                'is_active' => $group->type->isActive(),
            ],
            'is_active' => $group->isActive(),
        ];
    }
}
