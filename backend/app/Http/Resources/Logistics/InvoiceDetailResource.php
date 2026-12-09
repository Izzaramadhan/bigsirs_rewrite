<?php

namespace App\Http\Resources\Logistics;

use App\Models\Logistics\InvoiceDetail;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class InvoiceDetailResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        /** @var InvoiceDetail $detail */
        $detail = $this->resource;
        $headerDiscount = $detail->relationLoaded('invoice') ? (float) $detail->invoice->diskon : null;
        $breakdown = $detail->discountBreakdown($headerDiscount);

        $medicineLoaded = $detail->relationLoaded('medicine') && $detail->medicine !== null;
        $medicineName = $detail->relationLoaded('medicine')
            ? ($detail->medicine !== null ? ($detail->medicine->nama ?? ('Obat #'.$detail->id_obat)) : ('Obat #'.$detail->id_obat))
            : null;
        $medicineCode = $medicineLoaded ? $detail->medicine->kode : null;
        $unitName = $medicineLoaded && $detail->medicine->relationLoaded('unit') && $detail->medicine->unit !== null
            ? $detail->medicine->unit->nama
            : null;

        $stockLog = $detail->relationLoaded('stockLog') ? $detail->stockLog : null;
        $sellingPrice = $stockLog !== null ? (float) $stockLog->harga_jual : null;
        $margin = ($stockLog !== null && $detail->harga_beli > 0)
            ? round(($stockLog->harga_jual - $detail->harga_beli) / $detail->harga_beli, 4)
            : null;

        return [
            'id' => $detail->id,
            'medicine_id' => $detail->id_obat,
            'medicine_code' => $medicineCode,
            'medicine_name' => $medicineName,
            'unit' => $unitName,
            'quantity' => $detail->qty,
            'qty_send' => $detail->qty_send,
            'price' => (float) $detail->harga_beli,
            'discount_type' => $breakdown['discount_type'],
            'discount' => $breakdown['discount'],
            'discount_amount' => $breakdown['discount_amount'],
            'subtotal' => $breakdown['subtotal'],
            'is_repack' => (int) ($detail->repackaged_status ?? 0) === 1,
            'margin' => $margin,
            'selling_price' => $sellingPrice,
            'warehouse_id' => $stockLog?->id_gudang,
            'warehouse_name' => $stockLog !== null && $stockLog->relationLoaded('warehouse')
                ? $stockLog->warehouse?->nama
                : null,
            'batch_number' => $detail->batch,
            'expired_date' => $detail->ed,
        ];
    }
}
