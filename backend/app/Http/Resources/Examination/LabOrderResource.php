<?php

namespace App\Http\Resources\Examination;

use App\Models\Examination\LabOrder;
use App\Models\MasterData\LaboratoryGroup;
use App\Models\MasterData\LaboratoryItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class LabOrderResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        /** @var LabOrder $order */
        $order = $this->resource;

        $items = [];
        $hasResultsOrProgress = false;
        $hasIntegration = trim((string) ($order->ihs_id ?? '')) !== '';
        $billedGroupIds = [];
        $estimatedTotal = 0;

        if ($order->relationLoaded('details')) {
            foreach ($order->details as $detail) {
                if ((int) $detail->status !== 1) {
                    continue;
                }
                if (strtolower((string) $detail->status_pemeriksaan) !== 'proses'
                    || trim((string) ($detail->hasil ?? '')) !== '') {
                    $hasResultsOrProgress = true;
                }
                if (trim((string) ($detail->fhir_id ?? '')) !== '' || trim((string) ($detail->observation_id ?? '')) !== '') {
                    $hasIntegration = true;
                }

                $group = $detail->group;
                $item = $detail->item;
                $groupPrice = $group instanceof LaboratoryGroup ? max(0, (int) ($group->harga ?? 0) - (int) ($group->diskon ?? 0)) : 0;

                if ($group instanceof LaboratoryGroup && ! isset($billedGroupIds[$group->id])) {
                    $billedGroupIds[$group->id] = true;
                    $estimatedTotal += $groupPrice;
                }

                $items[] = [
                    'id' => $detail->id,
                    'group_id' => $detail->id_grup_lab,
                    'group_name' => $group instanceof LaboratoryGroup ? $group->nama : ($detail->nama_grup_lab ?? ''),
                    'category_id' => $group?->id_kategori_lab,
                    'item_id' => $detail->id_item_lab,
                    'item_name' => $item instanceof LaboratoryItem ? $item->nama : '',
                    'unit' => $item instanceof LaboratoryItem ? $item->satuan : '',
                    'result' => $detail->hasil,
                    'status_pemeriksaan' => $detail->status_pemeriksaan,
                    'note' => (string) ($detail->catatan ?? $detail->keterangan ?? ''),
                    'price' => $groupPrice,
                ];
            }
        }

        $isOrderProcess = strtolower((string) ($order->status_pemeriksaan ?? 'proses')) === 'proses';
        $canModify = $isOrderProcess && ! $hasResultsOrProgress && ! $hasIntegration;

        return [
            'id' => $order->id,
            'visit_id' => $order->id_visit,
            'doctor_id' => $order->dokter_pengirim,
            'lab_doctor_id' => $order->dokter_lab,
            'laboran_id' => $order->laboran,
            'status_pemeriksaan' => (string) ($order->status_pemeriksaan ?? 'proses'),
            'notes' => (string) ($order->keterangan ?? ''),
            'referral_detail' => (string) ($order->detail_rujukan ?? ''),
            'estimated_total' => $estimatedTotal,
            'can_edit' => $canModify,
            'can_cancel' => $canModify,
            'items' => $items,
            'created_at' => $order->created_at->format('Y-m-d H:i:s'),
        ];
    }
}
