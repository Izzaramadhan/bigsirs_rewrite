<?php

namespace App\Http\Resources\MasterData;

use App\Models\MasterData\LaboratoryGroup;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class LaboratoryGroupOptionResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        /** @var LaboratoryGroup $group */
        $group = $this->resource;

        return [
            'id' => $group->id,
            'name' => $group->nama,
            'laboratory_category_id' => $group->id_kategori_lab,
            'price' => $group->harga,
            'harga_jaspel' => $group->harga_jaspel,
            'is_active' => $group->isActive(),
        ];
    }
}
