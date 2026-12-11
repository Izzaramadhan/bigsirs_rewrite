<?php

namespace App\Http\Resources\MasterData;

use App\Enums\ActiveFlag;
use App\Models\MasterData\MedicinePackage;
use App\Models\MasterData\MedicinePackageItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class MedicinePackageOptionResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        /** @var MedicinePackage $package */
        $package = $this->resource;

        $data = [
            'id' => $package->id,
            'name' => $package->nama,
            'price' => $package->harga,
            'quantity' => $package->jumlah,
            'is_active' => $package->isActive(),
        ];

        if ($package->relationLoaded('items')) {
            $data['items'] = $package->items
                ->filter(static fn (MedicinePackageItem $item): bool => $item->status === ActiveFlag::Active)
                ->values()
                ->map(static function (MedicinePackageItem $item): array {
                    $med = $item->medicine;
                    $unit = $med?->unit;

                    return [
                        'id' => $item->id,
                        'medicine_id' => $item->id_ref_obat,
                        'medicine_code' => $med !== null ? (string) ($med->kode ?? '') : '',
                        'medicine_name' => $med !== null ? (string) ($med->nama ?? '') : '',
                        'unit' => $unit !== null ? (string) ($unit->nama ?? 'Unit') : 'Unit',
                        'qty' => (int) ($item->jumlah ?? 1),
                        'subtotal' => (int) ($item->sub_total ?? 0),
                    ];
                })
                ->all();
        }

        return $data;
    }
}
