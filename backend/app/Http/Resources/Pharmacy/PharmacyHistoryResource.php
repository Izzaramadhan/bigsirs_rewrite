<?php

namespace App\Http\Resources\Pharmacy;

use App\Models\Examination\PrescriptionCompound;
use App\Models\Examination\PrescriptionOrder;
use App\Support\Pharmacy\PharmacyStatus;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class PharmacyHistoryResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        /** @var PrescriptionOrder $order */
        $order = $this->resource;

        $polyclinic = $order->visit?->polyclinic;
        $doctor = $order->senderDoctor?->person;

        $items = [];
        $seenCompounds = [];

        foreach ($order->details as $detail) {
            if ((int) $detail->status !== 1) {
                continue;
            }

            $compound = $detail->compound;
            if ($compound instanceof PrescriptionCompound) {
                if (isset($seenCompounds[$compound->id])) {
                    continue;
                }
                $seenCompounds[$compound->id] = true;

                $cmpQty = (string) $compound->cek_farmasi === '1' && $compound->jml_item_farmasi !== null
                    ? max(0, (int) $compound->jml_item_farmasi)
                    : max(0, (int) $compound->jml_item);

                $items[] = [
                    'type' => 'racikan',
                    'name' => 'Racikan: '.(string) $compound->name,
                    'qty' => $cmpQty,
                    'unit' => 'Bungkus',
                    'signa' => (string) ($compound->signa ?: $detail->signa ?: ''),
                    'usage_rule' => (string) ($compound->aturan_pakai ?: $detail->aturan_pakai ?: ''),
                ];

                continue;
            }

            $medicine = $detail->stockLog?->invoiceDetail?->medicine;
            $unit = $medicine?->unit;
            $effectiveQty = (string) $detail->cek_farmasi === '1' && $detail->jml_item_farmasi !== null
                ? max(0, (int) $detail->jml_item_farmasi)
                : max(0, (int) $detail->jml_item);

            $items[] = [
                'type' => (string) ($detail->jenis ?? 'satuan'),
                'name' => $medicine !== null ? (string) ($medicine->nama ?? 'Obat Resep') : 'Obat Resep',
                'qty' => $effectiveQty,
                'unit' => $unit !== null ? (string) ($unit->nama ?? 'Tablet') : 'Tablet',
                'signa' => (string) ($detail->signa ?? ''),
                'usage_rule' => (string) ($detail->aturan_pakai ?? ''),
            ];
        }

        $hasDoctor = $order->dokter_pengirim !== null && (int) $order->dokter_pengirim > 0;

        return [
            'id' => (string) $order->id,
            'order_id' => (int) $order->id,
            'date' => $order->created_at->format('Y-m-d'),
            'order_at' => $order->created_at->format('Y-m-d H:i:s'),
            'clinic' => $polyclinic?->nama !== null ? (string) $polyclinic->nama : null,
            'doctor' => $hasDoctor && $doctor?->nama !== null ? (string) $doctor->nama : null,
            'status_code' => (string) ($order->status_resep ?? ''),
            'status' => PharmacyStatus::prescriptionLabel($order->status_resep),
            'items' => $items,
        ];
    }
}
