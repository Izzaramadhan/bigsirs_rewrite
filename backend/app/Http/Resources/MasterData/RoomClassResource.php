<?php

namespace App\Http\Resources\MasterData;

use App\Models\MasterData\RoomClass;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin RoomClass */
final class RoomClassResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $price = $this->harga === null ? null : (int) $this->harga;

        return [
            'id' => $this->id,
            'code' => ($this->kode === null || $this->kode === '') ? null : $this->kode,
            'name' => $this->nama,
            'price' => $price,
            'formatted_price' => 'Rp'.number_format($price ?? 0, 0, ',', '.'),
            'description' => ($this->deskripsi === null || $this->deskripsi === '') ? null : $this->deskripsi,
            'aplicare_code' => ($this->kode_aplicares === null || $this->kode_aplicares === '') ? null : $this->kode_aplicares,
            'sirs_code' => ($this->kode_sirs === null || $this->kode_sirs === '') ? null : $this->kode_sirs,
            'is_active' => $this->isActive(),
            'status' => $this->status->value,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
