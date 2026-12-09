<?php

namespace App\Http\Resources\Logistics;

use App\Models\Logistics\Invoice;
use App\Models\Logistics\StockMutationDetail;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class StockMutationDetailResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        /** @var StockMutationDetail $item */
        $item = $this->resource;
        $detail = $item->relationLoaded('fakturDetail') ? $item->fakturDetail : null;
        $medicine = $detail !== null && $detail->relationLoaded('medicine') ? $detail->medicine : null;
        $unit = $medicine !== null && $medicine->relationLoaded('unit') ? $medicine->unit : null;
        $stockLog = $detail !== null && $detail->relationLoaded('stockLog') ? $detail->stockLog : null;

        $unitPrice = 0.0;
        if ($stockLog !== null && $stockLog->harga_jual > 0) {
            $unitPrice = (float) $stockLog->harga_jual;
        } elseif ($medicine !== null && ($medicine->harga_jual ?? 0) > 0) {
            $unitPrice = (float) $medicine->harga_jual;
        } elseif ($detail !== null) {
            $unitPrice = (float) $detail->harga_beli;
        }

        $subtotal = round($item->qty * $unitPrice, 2);

        return [
            'id' => $item->id,
            'faktur_detail_id' => $item->id_lgs_faktur_detail,
            'medicine_id' => $detail !== null ? $detail->id_obat : null,
            'medicine_code' => $medicine !== null ? $medicine->kode : null,
            'medicine_name' => $medicine !== null ? ($medicine->nama ?? ('Obat #'.$detail->id_obat)) : ('Detail Faktur #'.$item->id_lgs_faktur_detail),
            'unit' => $unit !== null ? $unit->nama : null,
            'batch_number' => $detail !== null ? $detail->batch : null,
            'expired_date' => $detail !== null ? Invoice::normalizeDateValue($detail->ed) : null,
            'quantity' => $item->qty,
            'unit_price' => $unitPrice,
            'subtotal' => $subtotal,
        ];
    }
}
