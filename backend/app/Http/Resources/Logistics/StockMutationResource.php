<?php

namespace App\Http\Resources\Logistics;

use App\Models\Logistics\StockMutation;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class StockMutationResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        /** @var StockMutation $mutation */
        $mutation = $this->resource;
        $sourceWarehouse = $mutation->relationLoaded('sourceWarehouse') ? $mutation->sourceWarehouse : null;
        $targetWarehouse = $mutation->relationLoaded('targetWarehouse') ? $mutation->targetWarehouse : null;
        $editor = $mutation->relationLoaded('editor') ? $mutation->editor : null;
        $itemsLoaded = $mutation->relationLoaded('items');

        $totalQuantity = 0;
        $totalValue = 0.0;
        if ($itemsLoaded) {
            foreach ($mutation->items as $item) {
                $totalQuantity += $item->qty;
                $resolvedItem = StockMutationDetailResource::make($item)->resolve($request);
                $totalValue += (float) ($resolvedItem['subtotal'] ?? 0.0);
            }
        }

        return [
            'id' => $mutation->id,
            'mutation_number' => $mutation->mutationNumber(),
            'mutation_date' => $mutation->formattedDate(),
            'source_warehouse_id' => $mutation->id_gudang_asal,
            'source_warehouse' => $sourceWarehouse !== null ? ($sourceWarehouse->nama ?? ('Gudang #'.$mutation->id_gudang_asal)) : null,
            'target_warehouse_id' => $mutation->id_gudang_tujuan,
            'target_warehouse' => $targetWarehouse !== null ? ($targetWarehouse->nama ?? ('Gudang #'.$mutation->id_gudang_tujuan)) : null,
            'notes' => $mutation->note === '' ? null : $mutation->note,
            'item_count' => $itemsLoaded ? $mutation->items->count() : null,
            'total_quantity' => $itemsLoaded ? $totalQuantity : null,
            'total_value' => $itemsLoaded ? round($totalValue, 2) : null,
            'created_by' => $editor !== null ? $editor->nama : null,
            'status' => $mutation->status,
            'items' => StockMutationDetailResource::collection($this->whenLoaded('items')),
            'created_at' => $mutation->created_at?->toIso8601String(),
        ];
    }
}
