<?php

namespace App\Http\Resources\Examination;

use App\Models\Examination\SurgerySchedule;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class SurgeryScheduleResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        /** @var SurgerySchedule $schedule */
        $schedule = $this->resource;

        $bed = $schedule->relationLoaded('bed') ? $schedule->bed : null;
        $room = $bed?->room;
        $ward = $room?->ward;
        $roomClass = $room?->roomClass;
        $spec = $schedule->relationLoaded('specialization') ? $schedule->specialization : null;
        $poly = $schedule->relationLoaded('polyclinic') ? $schedule->polyclinic : null;

        $isPerformed = (int) ($schedule->terlaksana ?? 0) === 1;

        return [
            'id' => $schedule->id,
            'visit_id' => $schedule->id_visit,
            'bed_id' => $schedule->id_bed,
            'bed_name' => $bed !== null ? (string) ($bed->nama ?? '') : '',
            'room_id' => $room?->id,
            'room_name' => $room !== null ? (string) ($room->nama ?? '') : '',
            'ward_name' => $ward !== null ? (string) ($ward->nama ?? '') : '',
            'room_class_id' => $roomClass?->id,
            'room_class_name' => $roomClass !== null ? (string) ($roomClass->nama ?? '') : '',
            'specialization_id' => $schedule->id_spesialisasi,
            'specialization_name' => $spec !== null ? (string) ($spec->nama_spesialisasi ?? '') : '',
            'polyclinic_id' => $schedule->id_poliklinik,
            'polyclinic_name' => $poly !== null ? (string) ($poly->nama ?? '') : '',
            'scheduled_at' => $schedule->waktu?->format('Y-m-d H:i:s'),
            'booking_code' => (string) ($schedule->kode_booking ?? ''),
            'procedure_type' => (string) ($schedule->jenis_tindakan ?? ''),
            'is_performed' => $isPerformed,
            'can_edit' => ! $isPerformed,
            'can_cancel' => ! $isPerformed,
            'created_at' => $schedule->created_at?->format('Y-m-d H:i:s'),
        ];
    }
}
