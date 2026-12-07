<?php

namespace App\Http\Resources\MasterData;

use App\Models\MasterData\RadiologyGroup;
use App\Models\MasterData\RadiologyItemGroup;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin RadiologyGroup */
final class RadiologyGroupResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->nama,
            'radiology_category_id' => $this->id_kategori_rad,
            'radiology_type_id' => $this->id_tipe_rad,
            'activity_type_id' => $this->id_ref_jenis_kegiatan,
            'radiology_item_group_ids' => $this->whenLoaded(
                'itemGroups',
                fn (): array => $this->itemGroups->pluck('id')->map(static fn (mixed $id): int => (int) $id)->values()->all(),
            ),
            'description' => ($this->deskripsi === null || $this->deskripsi === '') ? null : $this->deskripsi,
            'price' => $this->harga,
            'interpretation_price' => $this->harga_interpretasi,
            'is_active' => $this->isActive(),
            'status' => $this->status,
            'loinc_code' => ($this->loinc_code === null || $this->loinc_code === '') ? null : $this->loinc_code,
            'loinc_url' => ($this->loinc_url === null || $this->loinc_url === '') ? null : $this->loinc_url,
            'category' => $this->whenLoaded('category', function (): ?array {
                if ($this->category === null || ! $this->category->exists) {
                    return null;
                }

                return [
                    'id' => $this->category->id,
                    'name' => $this->category->nama,
                    'is_active' => $this->category->isActive(),
                ];
            }),
            'type' => $this->whenLoaded('type', function (): ?array {
                if ($this->type === null || ! $this->type->exists) {
                    return null;
                }

                return [
                    'id' => $this->type->id,
                    'name' => $this->type->nama,
                    'is_active' => $this->type->isActive(),
                ];
            }),
            'activity_type' => $this->whenLoaded('activityType', function (): ?array {
                if ($this->activityType === null || ! $this->activityType->exists) {
                    return null;
                }

                return [
                    'id' => $this->activityType->id,
                    'name' => $this->activityType->nama,
                    'is_active' => $this->activityType->isActive(),
                ];
            }),
            'item_groups' => $this->whenLoaded('itemGroups', fn (): array => $this->itemGroups->map(
                static fn (RadiologyItemGroup $itemGroup): array => [
                    'id' => $itemGroup->id,
                    'name' => $itemGroup->nama,
                    'is_active' => $itemGroup->isActive(),
                ],
            )->values()->all()),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
