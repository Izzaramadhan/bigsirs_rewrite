<?php

namespace App\Http\Resources\MasterData;

use App\Models\MasterData\MedicinePackage;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class MedicinePackageOptionResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        /** @var MedicinePackage $package */
        $package = $this->resource;

        return [
            'id' => $package->id,
            'name' => $package->nama,
            'price' => $package->harga,
            'quantity' => $package->jumlah,
            'is_active' => $package->isActive(),
        ];
    }
}
