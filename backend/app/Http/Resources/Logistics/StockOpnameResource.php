<?php

namespace App\Http\Resources\Logistics;

use App\Models\Logistics\Invoice;
use App\Models\Logistics\StockLog;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class StockOpnameResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        /** @var StockLog $stockLog */
        $stockLog = $this->resource;

        $warehouse = $stockLog->relationLoaded('warehouse') ? $stockLog->warehouse : null;
        $detail = $stockLog->relationLoaded('fakturDetail') ? $stockLog->fakturDetail : null;
        $medicine = $detail !== null && $detail->relationLoaded('medicine') ? $detail->medicine : null;
        $unit = $medicine !== null && $medicine->relationLoaded('unit') ? $medicine->unit : null;
        $editor = $stockLog->relationLoaded('editor') ? $stockLog->editor : null;

        $expDateString = $detail !== null ? Invoice::normalizeDateValue($detail->ed) : null;
        $expDateDisplay = '-';
        $isExpired = false;
        $isExpiringSoon = false;
        $daysUntilExpiration = null;

        if ($expDateString !== null) {
            $expCarbon = Carbon::parse($expDateString)->startOfDay();
            $expDateDisplay = $expCarbon->format('d/m/Y');
            $daysUntilExpiration = (int) now()->startOfDay()->diffInDays($expCarbon, false);
            if ($daysUntilExpiration < 0) {
                $isExpired = true;
            } elseif ($daysUntilExpiration <= 90) {
                $isExpiringSoon = true;
            }
        }

        $sellingPrice = (float) $stockLog->harga_jual;
        if ($sellingPrice <= 0 && $medicine !== null) {
            $sellingPrice = (float) ($medicine->harga_jual ?? 0);
        }

        $medicineId = $detail !== null ? $detail->id_obat : null;
        $medicineCode = $medicine !== null ? ($medicine->kode ?? '') : '';
        $medicineName = $medicine !== null ? ($medicine->nama ?? 'Sediaan') : 'Sediaan';
        $warehouseName = $warehouse !== null ? ($warehouse->nama ?? 'Gudang Logistik') : 'Gudang Logistik';
        $warehouseCode = $warehouse !== null ? ($warehouse->kode ?? '') : '';
        $unitName = $unit !== null ? ($unit->nama ?? 'Unit') : 'Unit';
        $batchNumber = $detail !== null && trim((string) $detail->batch) !== '' ? $detail->batch : '-';

        return [
            'id' => $stockLog->id,
            'faktur_detail_id' => $stockLog->id_lgs_faktur_detail,
            'warehouse_id' => $stockLog->id_gudang,
            'warehouse_name' => $warehouseName,
            'warehouse' => $this->whenLoaded('warehouse', static fn () => [
                'id' => $stockLog->id_gudang,
                'code' => $warehouseCode,
                'name' => $warehouseName,
            ]),
            'medicine_id' => $medicineId,
            'medicine_code' => $medicineCode,
            'medicine_name' => $medicineName,
            'medicine' => $medicine !== null ? [
                'id' => $medicineId,
                'code' => $medicineCode,
                'name' => $medicineName,
            ] : null,
            'unit_id' => $unit !== null ? $unit->id : null,
            'unit_name' => $unitName,
            'unit' => $unit !== null ? [
                'id' => $unit->id,
                'name' => $unitName,
            ] : null,
            'batch_number' => $batchNumber,
            'expiration_date' => $expDateString,
            'expiration_date_display' => $expDateDisplay,
            'purchase_price' => $detail !== null ? (float) $detail->harga_beli : 0.0,
            'selling_price' => $sellingPrice,
            'formatted_selling_price' => 'Rp'.number_format($sellingPrice, 0, ',', '.'),
            'stock' => $stockLog->qty,
            'quantity' => $stockLog->qty,
            'is_expired' => $isExpired,
            'is_expiring_soon' => $isExpiringSoon,
            'days_until_expiration' => $daysUntilExpiration,
            'transaction_date' => Invoice::normalizeDateValue($stockLog->tanggal_transaksi),
            'editor_name' => $editor !== null ? $editor->nama : null,
            'created_at' => $stockLog->created_at->toIso8601String(),
            'updated_at' => Invoice::normalizeDateValue($stockLog->updated_at),
        ];
    }
}
