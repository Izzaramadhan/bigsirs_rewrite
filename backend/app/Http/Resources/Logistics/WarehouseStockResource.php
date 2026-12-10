<?php

namespace App\Http\Resources\Logistics;

use App\Models\Logistics\Invoice;
use App\Models\Logistics\StockLog;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class WarehouseStockResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        /** @var StockLog $stockLog */
        $stockLog = $this->resource;
        $detail = $stockLog->relationLoaded('fakturDetail') ? $stockLog->fakturDetail : null;
        $medicine = $detail !== null && $detail->relationLoaded('medicine') ? $detail->medicine : null;
        $unit = $medicine !== null && $medicine->relationLoaded('unit') ? $medicine->unit : null;
        $warehouse = $stockLog->relationLoaded('warehouse') ? $stockLog->warehouse : null;

        $sellingPrice = (float) $stockLog->harga_jual;
        if ($sellingPrice <= 0 && $medicine !== null) {
            $sellingPrice = (float) ($medicine->harga_jual ?? 0);
        }
        if ($sellingPrice <= 0 && $detail !== null) {
            $sellingPrice = (float) $detail->harga_beli;
        }
        $sellingPrice = max(0.0, $sellingPrice);

        return [
            'id' => $stockLog->id,
            'faktur_detail_id' => $stockLog->id_lgs_faktur_detail,
            'warehouse_id' => $stockLog->id_gudang,
            'warehouse_name' => $warehouse !== null ? $warehouse->nama : null,
            'medicine_id' => $detail !== null ? $detail->id_obat : null,
            'medicine_code' => $medicine !== null ? $medicine->kode : null,
            'medicine_name' => $medicine !== null ? $medicine->nama : null,
            'unit' => $unit !== null ? $unit->nama : null,
            'batch_number' => $detail !== null ? $detail->batch : null,
            'expired_date' => $detail !== null ? Invoice::normalizeDateValue($detail->ed) : null,
            'available_stock' => $stockLog->qty,
            'purchase_price' => $detail !== null ? (float) $detail->harga_beli : 0.0,
            'selling_price' => $sellingPrice,
            'pos_sale_unit_price' => $stockLog->posSaleUnitPrice(),
        ];
    }
}
