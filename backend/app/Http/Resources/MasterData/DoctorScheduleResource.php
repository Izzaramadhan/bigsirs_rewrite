<?php

namespace App\Http\Resources\MasterData;

use App\Enums\ActiveFlag;
use App\Models\MasterData\DoctorSchedule;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin DoctorSchedule */
final class DoctorScheduleResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $dayOfWeek = $this->index_hari ?? $this->resolveDayIndex($this->hari_praktik);

        return [
            'id' => $this->id,
            'doctor_id' => $this->id_dokter,
            'polyclinic_id' => $this->id_poliklinik,
            'day_of_week' => $dayOfWeek,
            'day_name' => $this->hari_praktik,
            'start_time' => $this->formatTime($this->jam_mulai),
            'end_time' => $this->formatTime($this->jam_selesai),
            'is_holiday' => (bool) $this->libur,
            'online_quota' => $this->kuota_online,
            'is_active' => $this->status === ActiveFlag::Active,
            'doctor' => $this->whenLoaded('doctor', function (): ?array {
                if ($this->doctor === null) {
                    return null;
                }

                $specName = $this->doctor->relationLoaded('specialization')
                    ? $this->doctor->specialization?->nama_spesialisasi
                    : null;

                return [
                    'id' => $this->doctor->id,
                    'name' => $this->doctor->relationLoaded('person') ? $this->doctor->person?->nama : null,
                    'specialization' => $specName,
                    'specialization_name' => $specName,
                    'is_active' => $this->doctor->status === ActiveFlag::Active,
                ];
            }),
            'polyclinic' => $this->whenLoaded('polyclinic', function (): ?array {
                if ($this->polyclinic === null) {
                    return null;
                }

                return [
                    'id' => $this->polyclinic->id,
                    'code' => $this->polyclinic->kode,
                    'name' => $this->polyclinic->nama,
                    'is_active' => $this->polyclinic->status === ActiveFlag::Active,
                ];
            }),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }

    private function formatTime(?string $time): ?string
    {
        if ($time === null || $time === '') {
            return null;
        }

        return substr($time, 0, 5);
    }

    private function resolveDayIndex(?string $dayName): ?int
    {
        if ($dayName === null) {
            return null;
        }

        $found = array_search($dayName, DoctorSchedule::DAY_NAMES, true);

        return $found === false ? null : $found;
    }
}
