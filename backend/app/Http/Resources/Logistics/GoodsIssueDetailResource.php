<?php

namespace App\Http\Resources\Logistics;

use App\Models\Logistics\GoodsIssueDetail;
use App\Models\Logistics\Invoice;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class GoodsIssueDetailResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        /** @var GoodsIssueDetail $detail */
        $detail = $this->resource;
        $stockLog = $detail->relationLoaded('stockLog') ? $detail->stockLog : null;
        $warehouse = $stockLog !== null && $stockLog->relationLoaded('warehouse') ? $stockLog->warehouse : null;
        $fakturDetail = $stockLog !== null && $stockLog->relationLoaded('fakturDetail') ? $stockLog->fakturDetail : null;
        $medicine = $fakturDetail !== null && $fakturDetail->relationLoaded('medicine') ? $fakturDetail->medicine : null;
        $unit = $medicine !== null && $medicine->relationLoaded('unit') ? $medicine->unit : null;

        $recordedPrice = $detail->recordedGoodsIssuePrice();
        $unitPrice = $recordedPrice ?? $detail->resolveUnitPrice();

        $quantity = (float) ($detail->jumlah ?? 0);
        $subtotal = round($quantity * $unitPrice, 2);
        $unitName = $unit !== null ? ($unit->nama ?? 'Unit') : 'Unit';

        return [
            'id' => $detail->id,
            'goods_issue_id' => $detail->id_lgs_pengeluaran,
            'warehouse_stock_id' => $detail->id_lgs_log_stok,
            'warehouse_id' => $stockLog !== null ? $stockLog->id_gudang : null,
            'warehouse_name' => $warehouse !== null ? $warehouse->nama : null,
            'medicine_id' => $fakturDetail !== null ? $fakturDetail->id_obat : null,
            'medicine_code' => $medicine !== null ? $medicine->kode : null,
            'medicine_name' => $medicine !== null ? $medicine->nama : null,
            'unit' => $unitName,
            'batch_number' => $fakturDetail !== null ? $fakturDetail->batch : null,
            'expired_date' => $fakturDetail !== null ? Invoice::normalizeDateValue($fakturDetail->ed) : null,
            'available_stock' => $stockLog !== null ? $stockLog->qty : 0,
            'quantity' => $quantity,
            'unit_price' => $unitPrice,
            'formatted_price' => 'Rp'.number_format($unitPrice, 0, ',', '.'),
            'subtotal' => $subtotal,
            'formatted_subtotal' => 'Rp'.number_format($subtotal, 0, ',', '.'),
            'price_is_estimated' => $recordedPrice === null,
            'price_source' => $recordedPrice === null ? 'current_stock_or_master' : 'recorded',
        ];
    }
}
