<?php

namespace App\Http\Resources\MasterData;

use App\Models\MasterData\LaboratoryGroup;
use App\Models\MasterData\LaboratoryItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class LaboratoryGroupOptionResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        /** @var LaboratoryGroup $group */
        $group = $this->resource;
        $netPrice = max(0, (int) round((float) ($group->harga ?? 0) - (float) ($group->diskon ?? 0)));

        $data = [
            'id' => $group->id,
            'name' => $group->nama,
            'laboratory_category_id' => $group->id_kategori_lab,
            'price' => $netPrice,
            'gross_price' => $group->harga,
            'discount' => $group->diskon ?? 0,
            'harga_jaspel' => $group->harga_jaspel,
            'is_active' => $group->isActive(),
        ];

        if ($group->relationLoaded('category')) {
            $data['category_name'] = $group->category !== null && $group->category->exists ? $group->category->nama : '';
        }

        if ($group->relationLoaded('items')) {
            $data['items'] = $group->items
                ->filter(static fn (LaboratoryItem $item): bool => $item->isActive())
                ->values()
                ->map(static fn (LaboratoryItem $item): array => [
                    'id' => $item->id,
                    'name' => $item->nama,
                    'unit' => $item->satuan,
                ])
                ->all();
        }

        return $data;
    }
}
