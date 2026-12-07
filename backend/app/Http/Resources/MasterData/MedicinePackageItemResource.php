<?php

namespace App\Http\Resources\MasterData;

use App\Enums\ActiveFlag;
use App\Models\MasterData\MedicinePackageItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin MedicinePackageItem */
final class MedicinePackageItemResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $medicineLoaded = $this->relationLoaded('medicine');
        $medicine = $medicineLoaded ? $this->medicine : null;
        $quantity = $this->jumlah ?? 1;
        $unitPrice = null;

        if ($quantity > 0 && $this->sub_total !== null) {
            $unitPrice = (int) round($this->sub_total / $quantity);
        } elseif ($medicine !== null) {
            $unitPrice = $medicine->harga_jual;
        }

        $subtotal = $this->sub_total ?? ($unitPrice !== null ? (int) ($quantity * $unitPrice) : null);

        return [
            'id' => $this->id,
            'medicine_package_id' => $this->id_ref_paket_obat,
            'medicine_id' => $this->id_ref_obat,
            'quantity' => $quantity,
            'unit_price' => $unitPrice,
            'subtotal' => $subtotal,
            'is_active' => $this->status === ActiveFlag::Active,
            'medicine' => $this->whenLoaded('medicine', function () use ($medicine): ?array {
                if ($medicine === null) {
                    return null;
                }

                $unitLoaded = $medicine->relationLoaded('unit');
                $unit = $unitLoaded ? $medicine->unit : null;

                return [
                    'id' => $medicine->id,
                    'code' => ($medicine->kode === null || $medicine->kode === '') ? null : $medicine->kode,
                    'name' => $medicine->nama,
                    'selling_price_per_unit' => $medicine->harga_jual,
                    'unit' => $unitLoaded && $unit !== null ? [
                        'id' => $unit->id,
                        'name' => $unit->nama,
                    ] : null,
                ];
            }),
        ];
    }
}
