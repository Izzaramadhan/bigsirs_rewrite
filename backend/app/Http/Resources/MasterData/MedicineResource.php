<?php

namespace App\Http\Resources\MasterData;

use App\Models\MasterData\Medicine;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Medicine */
final class MedicineResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => ($this->kode === null || $this->kode === '') ? null : $this->kode,
            'name' => $this->nama,
            'kfa_code' => ($this->kode_kfa === null || $this->kode_kfa === '') ? null : $this->kode_kfa,
            'function' => ($this->fungsi === null || $this->fungsi === '') ? null : $this->fungsi,
            'description' => ($this->deskripsi === null || $this->deskripsi === '') ? null : $this->deskripsi,
            'medicine_unit_id' => $this->id_satuan_obat,
            'medicine_category_id' => $this->id_kategori_obat,
            'medicine_classification_id' => $this->id_golongan,
            'medicine_route_id' => $this->id_obat_jalur_masuk,
            'generic_medicine_id' => $this->id_generik,
            'selling_price_per_unit' => $this->harga_jual,
            'price' => $this->harga_jual,
            'unit' => $this->whenLoaded('unit', function (): ?array {
                if ($this->unit === null) {
                    return null;
                }

                return [
                    'id' => $this->unit->id,
                    'name' => $this->unit->nama,
                    'is_active' => $this->unit->isActive(),
                ];
            }),
            'category' => $this->whenLoaded('category', function (): ?array {
                if ($this->category === null) {
                    return null;
                }

                return [
                    'id' => $this->category->id,
                    'name' => $this->category->nama,
                    'is_active' => $this->category->isActive(),
                ];
            }),
            'classification' => $this->whenLoaded('classification', function (): ?array {
                if ($this->classification === null) {
                    return null;
                }

                return [
                    'id' => $this->classification->id,
                    'name' => $this->classification->name,
                    'is_active' => $this->classification->isActive(),
                ];
            }),
            'route' => $this->whenLoaded('route', function (): ?array {
                if ($this->route === null) {
                    return null;
                }

                return [
                    'id' => $this->route->id,
                    'name' => $this->route->rute_obat,
                    'is_active' => $this->route->isActive(),
                ];
            }),
            'generic' => $this->whenLoaded('generic', function (): ?array {
                if ($this->generic === null) {
                    return null;
                }

                return [
                    'id' => $this->generic->id,
                    'name' => $this->generic->nama_objek,
                    'is_active' => $this->generic->isActive(),
                ];
            }),
            'is_active' => $this->isActive(),
            'status' => $this->status,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
