<?php

namespace App\Http\Resources\Logistics;

use App\Models\Logistics\StockOpnameCount;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class StockOpnameCountResource extends JsonResource
{
    public const RELATIONS = ['stock.warehouse', 'stock.fakturDetail.medicine.unit', 'editor', 'creator', 'applier'];

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        /** @var StockOpnameCount $count */
        $count = $this->resource;
        $stock = $count->stock;
        $detail = $stock?->fakturDetail;
        $available = $stock !== null && $stock->status === 1 && ! $stock->isDeleted()
            && $detail !== null && $detail->status === 1 && ! $detail->isDeleted();
        $isApplied = $count->applied_at !== null;
        $isUnprovenLegacy = $isApplied || (int) $count->version > 1;
        $hasVerifiedCreator = $count->created_by !== null && (bool) $count->recorder_verified;
        $recorderId = $hasVerifiedCreator
            ? $count->created_by
            : ($isUnprovenLegacy ? null : $count->id_user);
        $recorderName = $hasVerifiedCreator
            ? $count->creator?->nama
            : ($isUnprovenLegacy ? 'Tidak diketahui' : $count->editor?->nama);

        return [
            'id' => $count->id,
            'stock_id' => $count->id_lgs_log_stok,
            'warehouse_name' => $stock?->warehouse?->nama,
            'medicine_name' => $detail?->medicine?->nama,
            'batch_number' => $detail?->batch,
            'unit_name' => $detail?->medicine?->unit?->nama,
            'system_quantity' => $count->system_quantity,
            'counted_quantity' => $count->counted_quantity,
            'difference' => $count->counted_quantity - $count->system_quantity,
            'current_quantity' => $available ? $stock->qty : null,
            'notes' => $count->notes,
            'status' => $count->applied_at === null ? 'draft' : 'applied',
            'version' => $count->version,
            'recorder_id' => $recorderId,
            'recorder_name' => $recorderName,
            'applied_by_id' => $count->applied_by,
            'applied_by_name' => $count->applier?->nama,
            'editor_id' => $count->id_user,
            'editor_name' => $count->editor?->nama,
            'created_at' => $count->created_at?->toIso8601String(),
            'applied_at' => $count->applied_at?->toIso8601String(),
        ];
    }
}
