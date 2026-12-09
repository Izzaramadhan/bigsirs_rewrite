<?php

namespace App\Http\Resources\Logistics;

use App\Models\Logistics\Invoice;
use App\Models\Logistics\StockLog;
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
        $mutation = $item->relationLoaded('mutation') ? $item->mutation : null;
        $detail = $item->relationLoaded('fakturDetail') ? $item->fakturDetail : null;
        $medicine = $detail !== null && $detail->relationLoaded('medicine') ? $detail->medicine : null;
        $unit = $medicine !== null && $medicine->relationLoaded('unit') ? $medicine->unit : null;

        $lotAllocation = $item->relationLoaded('lotAllocation') ? $item->lotAllocation : null;
        $stockLog = null;

        if ($lotAllocation !== null) {
            $unitPrice = max(0.0, (float) $lotAllocation->harga_satuan);
        } else {
            if ($detail !== null) {
                if ($detail->relationLoaded('stockLogs')) {
                    $sortedLogs = $detail->stockLogs
                        ->filter(static fn (StockLog $log): bool => (int) ($log->status ?? 0) === 1 && $log->harga_jual > 0)
                        ->sortBy('id');
                    if ($mutation !== null) {
                        $stockLog = $sortedLogs->first(
                            static fn (StockLog $log): bool => $log->id_gudang === $mutation->id_gudang_asal
                        );
                    }
                    $stockLog ??= $sortedLogs->first();
                } elseif ($detail->relationLoaded('stockLog')) {
                    $candidateLog = $detail->stockLog;
                    if ($candidateLog !== null && (int) ($candidateLog->status ?? 0) === 1 && $candidateLog->harga_jual > 0) {
                        $stockLog = $candidateLog;
                    }
                }
            }

            $unitPrice = 0.0;
            if ($stockLog !== null && $stockLog->harga_jual > 0) {
                $unitPrice = (float) $stockLog->harga_jual;
            } elseif ($medicine !== null && ($medicine->harga_jual ?? 0) > 0) {
                $unitPrice = (float) $medicine->harga_jual;
            } elseif ($detail !== null && $detail->harga_beli > 0) {
                $unitPrice = (float) $detail->harga_beli;
            }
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
