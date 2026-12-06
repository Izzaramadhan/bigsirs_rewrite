<?php

namespace App\Http\Resources\MasterData;

use App\Models\MasterData\LaboratoryGroup;
use App\Models\MasterData\LaboratoryItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin LaboratoryGroup */
final class LaboratoryGroupResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->nama,
            'laboratory_category_id' => $this->id_kategori_lab,
            'laboratory_item_id' => $this->whenLoaded('items', fn (): ?int => $this->items->first()?->id),
            'laboratory_item_ids' => $this->whenLoaded(
                'items',
                fn (): array => $this->items->pluck('id')->map(static fn (mixed $id): int => (int) $id)->values()->all(),
            ),
            'description' => ($this->deskripsi === null || $this->deskripsi === '') ? null : $this->deskripsi,
            'price' => $this->harga,
            'discount' => $this->diskon,
            'harga_jaspel' => $this->harga_jaspel,
            'is_active' => $this->isActive(),
            'status' => $this->status,
            'loinc_code' => ($this->loinc_code === null || $this->loinc_code === '') ? null : $this->loinc_code,
            'loinc_url' => ($this->loinc_url === null || $this->loinc_url === '') ? null : $this->loinc_url,
            'snomed_code' => ($this->snomed_code === null || $this->snomed_code === '') ? null : $this->snomed_code,
            'snomed_url' => ($this->snomed_url === null || $this->snomed_url === '') ? null : $this->snomed_url,
            'category' => $this->whenLoaded('category', fn (): ?array => $this->category !== null ? [
                'id' => $this->category->id,
                'name' => $this->category->nama,
                'type' => ($this->category->tipe === null || $this->category->tipe === '') ? null : $this->category->tipe,
                'loinc_code' => ($this->category->loinc_code === null || $this->category->loinc_code === '') ? null : $this->category->loinc_code,
                'loinc_url' => ($this->category->loinc_url === null || $this->category->loinc_url === '') ? null : $this->category->loinc_url,
                'snomed_code' => ($this->category->snomed_code === null || $this->category->snomed_code === '') ? null : $this->category->snomed_code,
                'snomed_url' => ($this->category->snomed_url === null || $this->category->snomed_url === '') ? null : $this->category->snomed_url,
                'is_active' => $this->category->isActive(),
            ] : null),
            'items' => $this->whenLoaded('items', fn (): array => $this->items->map(
                static fn (LaboratoryItem $item): array => [
                    'id' => $item->id,
                    'name' => $item->nama,
                    'reference_value' => ($item->standar_normal === null || $item->standar_normal === '') ? null : $item->standar_normal,
                    'unit' => ($item->satuan === null || $item->satuan === '') ? null : $item->satuan,
                    'is_active' => $item->isActive(),
                ],
            )->values()->all()),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
