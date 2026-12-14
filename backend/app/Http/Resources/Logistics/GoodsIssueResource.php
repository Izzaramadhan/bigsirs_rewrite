<?php

namespace App\Http\Resources\Logistics;

use App\Models\Logistics\GoodsIssue;
use App\Models\Logistics\GoodsIssueDetail;
use App\Models\Logistics\GoodsIssueState;
use App\Models\Logistics\Invoice;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class GoodsIssueResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        /** @var GoodsIssue $issue */
        $issue = $this->resource;
        $employee = $issue->relationLoaded('employee') ? $issue->employee : null;
        $person = $employee !== null && $employee->relationLoaded('person') ? $employee->person : null;
        $position = $employee !== null && $employee->relationLoaded('position') ? $employee->position : null;
        $editor = $issue->relationLoaded('editor') ? $issue->editor : null;
        $state = $issue->relationLoaded('goodsIssueState') ? $issue->goodsIssueState : null;
        $status = $state->status ?? GoodsIssueState::HISTORICAL;
        $estimated = $state === null || $status === GoodsIssueState::HISTORICAL;

        $officerName = $person !== null && trim((string) $person->nama) !== ''
            ? $person->nama
            : ($issue->id_pegawai > 0 ? 'Pegawai #'.$issue->id_pegawai : '-');

        $recipientEmployee = $state !== null && $state->relationLoaded('recipientEmployee') ? $state->recipientEmployee : null;
        $recipientPerson = $recipientEmployee !== null && $recipientEmployee->relationLoaded('person') ? $recipientEmployee->person : null;
        $recipientName = $state?->recipient_name;
        if (($recipientName === null || trim($recipientName) === '') && $recipientPerson !== null && trim((string) $recipientPerson->nama) !== '') {
            $recipientName = $recipientPerson->nama;
        }

        $totalQty = 0.0;
        $totalValue = 0.0;
        $warehouseNames = [];
        $itemCount = 0;

        if ($issue->relationLoaded('items')) {
            $itemCount = $issue->items->count();
            foreach ($issue->items as $detail) {
                /** @var GoodsIssueDetail $detail */
                $qty = (float) ($detail->jumlah ?? 0);
                $stockLog = $detail->relationLoaded('stockLog') ? $detail->stockLog : null;
                $recordedPrice = $detail->recordedGoodsIssuePrice();
                $unitPrice = $recordedPrice ?? $detail->resolveUnitPrice();
                $estimated = $estimated || $recordedPrice === null;
                $totalQty += $qty;
                $totalValue += round($qty * $unitPrice, 2);

                if ($stockLog !== null && $stockLog->relationLoaded('warehouse') && $stockLog->warehouse !== null) {
                    $warehouseNames[$stockLog->id_gudang] = $stockLog->warehouse->nama ?? ('Gudang #'.$stockLog->id_gudang);
                }
            }
        }

        $dateStr = Invoice::normalizeDateValue($issue->tanggal);

        return [
            'id' => $issue->id,
            'status' => $status,
            'status_label' => GoodsIssueState::label($status),
            'completed_at' => $state?->completed_at?->toIso8601String(),
            'completed_by' => $state?->completed_by,
            'cancelled_at' => $state?->cancelled_at?->toIso8601String(),
            'cancelled_by' => $state?->cancelled_by,
            'cancel_reason' => $state?->cancel_reason,
            'issue_date' => $dateStr,
            'formatted_date' => $issue->formattedDate(),
            'officer_id' => $issue->id_pegawai,
            'officer_name' => $officerName,
            'officer_role' => $position !== null ? $position->jabatan : null,
            'recipient_name' => $recipientName !== null && trim($recipientName) !== '' ? $recipientName : null,
            'recipient_employee_id' => $state?->recipient_employee_id,
            'purpose' => $issue->keperluan !== null && trim($issue->keperluan) !== '' ? $issue->keperluan : '-',
            'notes' => $issue->keperluan ?? '',
            'flag' => $issue->flag,
            'warehouse_names' => array_values($warehouseNames),
            'warehouse_summary' => $warehouseNames !== [] ? implode(', ', $warehouseNames) : '-',
            'item_count' => $itemCount,
            'total_quantity' => round($totalQty, 2),
            'total_value' => round($totalValue, 2),
            'formatted_total_value' => 'Rp'.number_format($totalValue, 0, ',', '.'),
            'price_is_estimated' => $estimated,
            'price_source' => $estimated ? 'current_stock_or_master' : 'recorded',
            'editor_name' => $editor !== null ? $editor->nama : null,
            'created_at' => $issue->created_at?->toIso8601String(),
            'updated_at' => $issue->updated_at?->toIso8601String(),
            'items' => GoodsIssueDetailResource::collection($this->whenLoaded('items')),
        ];
    }
}
