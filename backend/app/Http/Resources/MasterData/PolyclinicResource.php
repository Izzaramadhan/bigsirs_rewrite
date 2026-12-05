<?php

namespace App\Http\Resources\MasterData;

use App\Enums\ActiveFlag;
use App\Enums\PolyclinicServiceType;
use App\Models\MasterData\Polyclinic;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Polyclinic */
final class PolyclinicResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $serviceType = $this->jenis ?? PolyclinicServiceType::RawatJalan;

        return [
            'id' => $this->id,
            'code' => $this->kode,
            'name' => $this->nama,
            'service_type' => $serviceType->value,
            'service_type_label' => $serviceType->label(),
            'description' => $this->deskripsi,
            'warehouse_id' => $this->id_gudang,
            'warehouse' => $this->whenLoaded('warehouse', fn () => WarehouseResource::make($this->warehouse)),
            'bpjs_code' => $this->kode_bpjs,
            'is_visible' => $this->tampil,
            'is_online_visible' => $this->tampil_online ?? false,
            'quota' => $this->kuota ?? 0,
            'jkn_quota' => $this->kuota_jkn ?? 0,
            'is_active' => $this->status === ActiveFlag::Active,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
