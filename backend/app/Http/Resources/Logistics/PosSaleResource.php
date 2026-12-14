<?php

namespace App\Http\Resources\Logistics;

use App\Models\Logistics\GoodsIssue;
use App\Models\Logistics\GoodsIssueDetail;
use App\Models\Logistics\Invoice;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class PosSaleResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        /** @var GoodsIssue $sale */
        $sale = $this->resource;
        $employee = $sale->relationLoaded('employee') ? $sale->employee : null;
        $person = $employee !== null && $employee->relationLoaded('person') ? $employee->person : null;
        $editor = $sale->relationLoaded('editor') ? $sale->editor : null;
        $state = $sale->relationLoaded('posSaleState') ? $sale->posSaleState : null;
        $customer = $state !== null && $state->relationLoaded('customer') ? $state->customer : null;
        $estimated = $state === null;

        $officerName = $person !== null && trim((string) $person->nama) !== ''
            ? $person->nama
            : ($sale->id_pegawai > 0 ? 'Pegawai #'.$sale->id_pegawai : '-');

        $totalQty = 0.0;
        $totalAmount = 0.0;
        $warehouseNames = [];
        $itemCount = 0;

        if ($sale->relationLoaded('items')) {
            $itemCount = $sale->items->count();
            foreach ($sale->items as $detail) {
                /** @var GoodsIssueDetail $detail */
                $qty = (float) ($detail->jumlah ?? 0);
                $stockLog = $detail->relationLoaded('stockLog') ? $detail->stockLog : null;
                $recordedPrice = $detail->recordedPosSalePrice();
                $unitPrice = $recordedPrice ?? $detail->resolveUnitPrice();
                $estimated = $estimated || $recordedPrice === null;
                $totalQty += $qty;
                $totalAmount += round($qty * $unitPrice, 2);

                if ($stockLog !== null && $stockLog->relationLoaded('warehouse') && $stockLog->warehouse !== null) {
                    $warehouseNames[$stockLog->id_gudang] = $stockLog->warehouse->nama ?? ('Gudang #'.$stockLog->id_gudang);
                }
            }
        }

        $dateStr = Invoice::normalizeDateValue($sale->tanggal);
        $txCode = 'POS-'.str_replace('-', '', $dateStr !== '' ? $dateStr : now()->format('Ymd')).'-'.str_pad((string) $sale->id, 4, '0', STR_PAD_LEFT);
        $buyerName = $sale->pembeli !== null && trim($sale->pembeli) !== '' ? $sale->pembeli : '-';

        return [
            'id' => $sale->id,
            'transaction_number' => $txCode,
            'sale_date' => $dateStr,
            'formatted_date' => $sale->formattedDate(),
            'buyer_name' => $buyerName,
            'customer_id' => $state?->customer_id,
            'customer' => $this->when($customer !== null, static fn () => [
                'code' => $customer?->nip,
                'profession' => $customer?->position?->jabatan,
            ]),
            'pembeli' => $buyerName,
            'officer_id' => $sale->id_pegawai,
            'officer_name' => $officerName,
            'flag' => $sale->flag,
            'status' => $state->status ?? 'historical',
            'payment_method' => $state?->payment_method,
            'paid_amount' => $state?->paid_amount !== null ? (float) $state->paid_amount : null,
            'formatted_paid_amount' => $state?->paid_amount !== null ? 'Rp '.number_format((float) $state->paid_amount, 0, ',', '.') : null,
            'change_amount' => $state?->change_amount !== null ? (float) $state->change_amount : null,
            'formatted_change_amount' => $state?->change_amount !== null ? 'Rp '.number_format((float) $state->change_amount, 0, ',', '.') : null,
            'completed_at' => $state?->completed_at?->toIso8601String(),
            'cancelled_at' => $state?->cancelled_at?->toIso8601String(),
            'cancel_reason' => $state?->cancel_reason,
            'warehouse_names' => array_values($warehouseNames),
            'warehouse_summary' => $warehouseNames !== [] ? implode(', ', $warehouseNames) : '-',
            'item_count' => $itemCount,
            'total_quantity' => round($totalQty, 2),
            'total_amount' => round($totalAmount, 2),
            'formatted_total_amount' => 'Rp '.number_format($totalAmount, 0, ',', '.'),
            'price_is_estimated' => $estimated,
            'price_source' => $estimated ? 'current_stock_or_master' : 'recorded',
            'editor_name' => $editor !== null ? $editor->nama : null,
            'created_at' => $sale->created_at?->toIso8601String(),
            'updated_at' => $sale->updated_at?->toIso8601String(),
            'items' => PosSaleDetailResource::collection($this->whenLoaded('items')),
        ];
    }
}
