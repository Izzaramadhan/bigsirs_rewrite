<?php

namespace App\Http\Resources\MasterData;

use App\Enums\ActiveFlag;
use App\Models\MasterData\ProcedurePackage;
use App\Models\MasterData\ProcedurePackageItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin ProcedurePackage */
final class ProcedurePackageResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $itemsLoaded = $this->relationLoaded('items');
        $totalAmount = 0;

        if ($itemsLoaded) {
            foreach ($this->items as $item) {
                $proc = $item->procedure;
                $totalAmount += $proc !== null ? (int) ($proc->harga ?? 0) : 0;
            }
        }

        return [
            'id' => $this->id,
            'name' => (string) ($this->nama ?? ''),
            'is_active' => $this->status === ActiveFlag::Active,
            'total_amount' => $totalAmount,
            'items_count' => $itemsLoaded ? $this->items->count() : $this->whenCounted('items'),
            'items_summary' => $this->whenLoaded('items', fn (): array => $this->items->map(
                static function (ProcedurePackageItem $item): array {
                    $proc = $item->procedure;
                    $price = $proc !== null ? (int) ($proc->harga ?? 0) : 0;

                    return [
                        'id' => $item->id,
                        'medical_procedure_id' => $item->id_ref_tarif_tindakan,
                        'procedure_code' => ($proc?->kode === null || $proc->kode === '') ? null : $proc->kode,
                        'procedure_name' => $proc !== null ? ($proc->nama ?? 'Unknown') : 'Unknown',
                        'quantity' => 1,
                        'subtotal_amount' => $price,
                    ];
                },
            )->values()->all()),
            'items' => $this->whenLoaded('items', fn (): array => $this->items->values()->map(
                static function (ProcedurePackageItem $item, int $index) use ($request): array {
                    $proc = $item->procedure;
                    $price = $proc !== null ? (int) ($proc->harga ?? 0) : 0;

                    return [
                        'id' => $item->id,
                        'medical_procedure_id' => $item->id_ref_tarif_tindakan,
                        'medical_procedure_tariff_id' => $proc?->id_jenis_tarif,
                        'quantity' => 1,
                        'unit_amount' => $price,
                        'subtotal_amount' => $price,
                        'sort_order' => $index + 1,
                        'procedure' => $proc !== null ? MedicalProcedureResource::make($proc)->resolve($request) : null,
                    ];
                },
            )->all()),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
