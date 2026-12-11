<?php

namespace App\Http\Resources\Examination;

use App\Models\Examination\RadiologyOrder;
use App\Models\MasterData\RadiologyGroup;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class RadiologyOrderResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        /** @var RadiologyOrder $order */
        $order = $this->resource;

        $items = [];
        $hasProgress = false;
        $hasIntegration = trim((string) ($order->ihs_id ?? '')) !== '';
        $estimatedTotal = 0;

        if ($order->relationLoaded('details')) {
            foreach ($order->details as $detail) {
                if ((string) $detail->status !== '1') {
                    continue;
                }
                if ((int) ($detail->status_pemeriksaan ?? 0) === 1 || (int) $detail->interpretasi === 1) {
                    $hasProgress = true;
                }

                $group = $detail->group;
                $groupPrice = $group instanceof RadiologyGroup
                    ? max(0, (int) ($group->harga ?? 0) + (int) ($group->harga_interpretasi ?? 0))
                    : 0;
                $estimatedTotal += $groupPrice;

                $catName = $group?->category !== null && $group->category->exists ? $group->category->nama : '';
                $typeName = $group?->type !== null && $group->type->exists ? $group->type->nama : '';

                $items[] = [
                    'id' => $detail->id,
                    'group_id' => $detail->id_grup_rad,
                    'group_name' => $group instanceof RadiologyGroup ? $group->nama : '',
                    'category_name' => $catName,
                    'type_name' => $typeName,
                    'note' => (string) ($detail->keterangan ?? ''),
                    'status_pemeriksaan' => $detail->status_pemeriksaan,
                    'interpretasi' => $detail->interpretasi,
                    'price' => $groupPrice,
                ];
            }
        }

        $isOrderProcess = strtolower((string) ($order->status_pemeriksaan ?? 'proses')) === 'proses';
        $canModify = $isOrderProcess && ! $hasProgress && ! $hasIntegration;

        return [
            'id' => $order->id,
            'visit_id' => $order->id_visit,
            'doctor_id' => $order->dokter_pengirim,
            'rad_doctor_id' => $order->dokter_rad,
            'radiographer_id' => $order->radiografer,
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
