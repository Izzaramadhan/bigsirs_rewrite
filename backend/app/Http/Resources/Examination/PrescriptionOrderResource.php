<?php

namespace App\Http\Resources\Examination;

use App\Models\Examination\PrescriptionCompound;
use App\Models\Examination\PrescriptionOrder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class PrescriptionOrderResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        /** @var PrescriptionOrder $order */
        $order = $this->resource;

        $items = [];
        $compoundsMap = [];
        $hasFarmasiCheck = false;
        $hasIntegrationId = trim((string) ($order->ihs_id ?? '')) !== '';
        $estimatedTotal = 0;

        if ($order->relationLoaded('details')) {
            foreach ($order->details as $detail) {
                if ((int) $detail->status !== 1) {
                    continue;
                }
                if ((string) $detail->cek_farmasi === '1') {
                    $hasFarmasiCheck = true;
                }
                if (trim((string) ($detail->ihs_id ?? '')) !== '') {
                    $hasIntegrationId = true;
                }

                $stockLog = $detail->stockLog;
                $invDetail = $stockLog?->invoiceDetail;
                $medicine = $invDetail?->medicine;
                $warehouse = $stockLog?->warehouse;
                $unit = $medicine?->unit;

                $unitPrice = max(0, (int) (($stockLog !== null ? $stockLog->harga_jual : null) ?? ($medicine !== null ? $medicine->harga_jual : null) ?? 0));
                $qty = max(0, (int) $detail->jml_item);
                $lineSubtotal = $unitPrice * $qty;
                $estimatedTotal += $lineSubtotal;

                $compound = $detail->compound;
                if ($compound instanceof PrescriptionCompound) {
                    if (! isset($compoundsMap[$compound->id])) {
                        $compoundsMap[$compound->id] = [
                            'compound_id' => $compound->id,
                            'name' => $compound->name,
                            'qty' => (int) $compound->jml_item,
                            'signa' => (string) ($detail->signa ?? $compound->signa ?? ''),
                            'usage_rule' => (string) ($detail->aturan_pakai ?? $compound->aturan_pakai ?? ''),
                            'note' => (string) ($compound->catatan ?: $detail->catatan),
                            'price' => (int) ($compound->harga ?? 0),
                            'ingredients' => [],
                        ];
                    }

                    $compoundsMap[$compound->id]['ingredients'][] = [
                        'id' => $detail->id,
                        'stock_log_id' => $detail->id_lgs_log_stok,
                        'medicine_id' => $medicine?->id,
                        'code' => $medicine !== null ? (string) ($medicine->kode ?? '') : '',
                        'name' => $medicine !== null ? (string) ($medicine->nama ?? '') : '',
                        'warehouse_id' => $stockLog?->id_gudang,
                        'warehouse_name' => $warehouse !== null ? (string) ($warehouse->nama ?? '') : '',
                        'unit' => $unit !== null ? (string) ($unit->nama ?? 'Unit') : 'Unit',
                        'qty' => $qty,
                        'price' => $unitPrice,
                        'subtotal' => $lineSubtotal,
                        'note' => $detail->catatan,
                    ];

                    continue;
                }

                $items[] = [
                    'id' => $detail->id,
                    'stock_log_id' => $detail->id_lgs_log_stok,
                    'medicine_id' => $medicine?->id,
                    'code' => $medicine !== null ? (string) ($medicine->kode ?? '') : '',
                    'name' => $medicine !== null ? (string) ($medicine->nama ?? '') : '',
                    'warehouse_id' => $stockLog?->id_gudang,
                    'warehouse_name' => $warehouse !== null ? (string) ($warehouse->nama ?? '') : '',
                    'unit' => $unit !== null ? (string) ($unit->nama ?? 'Tablet') : 'Tablet',
                    'qty' => $qty,
                    'signa' => (string) ($detail->signa ?? ''),
                    'usage_rule' => (string) ($detail->aturan_pakai ?? ''),
                    'note' => $detail->catatan,
                    'type' => (string) ($detail->jenis ?? 'satuan'),
                    'is_chronic' => (string) $detail->obat_kronis === '1',
                    'price' => $unitPrice,
                    'subtotal' => $lineSubtotal,
                ];
            }
        }

        $isDelivered = strtolower((string) $order->penyerahan_obat) === 'sudah';
        $isStatusOrder = strtolower((string) ($order->status_resep ?? 'order')) === 'order';
        $canModify = $isStatusOrder && ! $isDelivered && ! $hasFarmasiCheck && ! $hasIntegrationId;

        return [
            'id' => $order->id,
            'visit_id' => $order->id_visit,
            'doctor_id' => $order->dokter_pengirim,
            'status_resep' => (string) ($order->status_resep ?? 'order'),
            'penyerahan_obat' => (string) ($order->penyerahan_obat ?? 'Belum'),
            'dibawa_pulang' => (string) ($order->dibawa_pulang ?? 'tidak') === 'ya',
            'notes' => (string) ($order->keterangan ?? ''),
            'referral_detail' => (string) ($order->detail_rujukan ?? ''),
            'narrative' => (string) ($order->naratif ?? ''),
            'estimated_total' => $estimatedTotal,
            'can_edit' => $canModify,
            'can_cancel' => $canModify,
            'items' => $items,
            'compounds' => array_values($compoundsMap),
            'created_at' => $order->created_at->format('Y-m-d H:i:s'),
        ];
    }
}
