<?php

namespace App\Http\Resources\MasterData;

use App\Models\MasterData\MedicinePackage;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin MedicinePackage */
final class MedicinePackageResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->nama,
            'price' => $this->harga,
            'quantity' => $this->jumlah,
            'description' => ($this->deskripsi === null || $this->deskripsi === '') ? null : $this->deskripsi,
            'is_active' => $this->isActive(),
            'status' => $this->status?->value,
            'version' => $this->stateVersion(),
            'items_count' => $this->relationLoaded('items')
                ? $this->items->count()
                : $this->whenCounted('items'),
            'items' => MedicinePackageItemResource::collection($this->whenLoaded('items')),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
