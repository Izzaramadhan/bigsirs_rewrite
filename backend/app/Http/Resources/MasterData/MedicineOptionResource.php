<?php

namespace App\Http\Resources\MasterData;

use App\Models\MasterData\Medicine;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class MedicineOptionResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        /** @var Medicine $medicine */
        $medicine = $this->resource;

        return [
            'id' => $medicine->id,
            'code' => ($medicine->kode === null || $medicine->kode === '') ? null : $medicine->kode,
            'name' => $medicine->nama,
            'unit' => $medicine->unit?->nama,
            'price' => $medicine->harga_jual,
            'selling_price_per_unit' => $medicine->harga_jual,
            'is_active' => $medicine->isActive(),
        ];
    }
}
