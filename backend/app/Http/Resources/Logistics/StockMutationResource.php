<?php

namespace App\Http\Resources\Logistics;

use App\Models\Logistics\StockMutation;
use App\Models\Logistics\StockMutationState;
use App\Models\Logistics\StockMutationStatusLog;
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
        $state = $mutation->relationLoaded('state') ? $mutation->state : null;
        $workflowStatus = $state !== null ? $state->status : StockMutationState::HISTORICAL;
        $itemsLoaded = $mutation->relationLoaded('items');
        $logsLoaded = $mutation->relationLoaded('statusLogs');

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
            'workflow_status' => $workflowStatus,
            'status_label' => StockMutationState::label($workflowStatus),
            'submitted_at' => $state?->submitted_at?->toIso8601String(),
            'submitted_by_name' => $state?->submitter?->nama,
            'approved_at' => $state?->approved_at?->toIso8601String(),
            'approved_by_name' => $state?->approver?->nama,
            'shipped_at' => $state?->shipped_at?->toIso8601String(),
            'shipped_by_name' => $state?->shipper?->nama,
            'received_at' => $state?->received_at?->toIso8601String(),
            'received_by_name' => $state?->receiver?->nama,
            'rejected_at' => $state?->rejected_at?->toIso8601String(),
            'rejected_by_name' => $state?->rejector?->nama,
            'reject_reason' => $state?->reject_reason,
            'cancelled_at' => $state?->cancelled_at?->toIso8601String(),
            'cancelled_by_name' => $state?->canceller?->nama,
            'cancel_reason' => $state?->cancel_reason,
            'reversed_mutation_id' => $state?->reversed_mutation_id,
            'reversal_mutation_id' => $state?->reversal_mutation_id,
            'reversal_reason' => $state?->reversal_reason,
            'status_logs' => $this->when($logsLoaded, static fn () => $mutation->statusLogs->map(static fn (StockMutationStatusLog $log): array => [
                'id' => $log->id,
                'from_status' => $log->from_status,
                'from_status_label' => $log->from_status !== null ? StockMutationState::label($log->from_status) : null,
                'to_status' => $log->to_status,
                'to_status_label' => StockMutationState::label($log->to_status),
                'actor_id' => $log->id_user,
                'actor_name' => $log->actor?->nama,
                'note' => $log->note,
                'created_at' => $log->created_at->toIso8601String(),
            ])->values()),
            'items' => StockMutationDetailResource::collection($this->whenLoaded('items')),
            'created_at' => $mutation->created_at?->toIso8601String(),
        ];
    }
}
