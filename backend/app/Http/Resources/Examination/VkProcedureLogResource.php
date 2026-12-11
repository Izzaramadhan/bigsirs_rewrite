<?php

namespace App\Http\Resources\Examination;

use App\Models\Examination\VkProcedureLog;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class VkProcedureLogResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        /** @var VkProcedureLog $log */
        $log = $this->resource;

        $procOrder = $log->relationLoaded('procedureOrder') ? $log->procedureOrder : null;
        $proc = $procOrder?->procedure;

        return [
            'id' => $log->id,
            'visit_id' => $log->id_visit,
            'procedure_order_id' => $log->id_trx_tindakan,
            'procedure_code' => $proc !== null ? (string) ($proc->kode ?? '') : '',
            'procedure_name' => $proc !== null ? (string) ($proc->nama ?? '') : '',
            'qty' => (int) $log->jml,
            'time' => (string) $log->jam,
            'response_time' => (string) $log->response,
            'morning_qty' => (int) $log->jml_tdk_pagi,
            'morning_time' => (string) $log->jam_tdk_pagi,
            'morning_response' => (string) $log->response_tdk_pagi,
            'afternoon_qty' => (int) $log->jml_tdk_siang,
            'afternoon_time' => (string) $log->jam_tdk_siang,
            'afternoon_response' => (string) $log->response_tdk_siang,
            'night_qty' => (int) $log->jml_tdk_malam,
            'night_time' => (string) $log->jam_tdk_malam,
            'night_response' => (string) $log->response_tdk_malam,
            'updated_at' => $log->updated_at?->format('Y-m-d H:i:s'),
        ];
    }
}
