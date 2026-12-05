<?php

namespace App\Actions\MasterData\DoctorSchedule;

use App\Enums\ActiveFlag;
use App\Models\MasterData\DoctorSchedule;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class SaveDoctorSchedule
{
    /**
     * @param  array{
     *     id_dokter?: int,
     *     id_poliklinik?: int,
     *     index_hari?: int,
     *     hari_praktik?: string,
     *     jam_mulai?: string,
     *     jam_selesai?: string,
     *     libur?: int,
     *     kuota_online?: ?int,
     * }  $columns
     */
    public function handle(array $columns, ?DoctorSchedule $schedule = null): DoctorSchedule
    {
        return DB::transaction(function () use ($columns, $schedule): DoctorSchedule {
            $locked = $schedule === null
                ? null
                : DoctorSchedule::query()->whereKey($schedule->id)->lockForUpdate()->firstOrFail();

            $doctorId = $columns['id_dokter'] ?? $locked?->id_dokter;
            $dayOfWeek = $columns['index_hari'] ?? $locked->index_hari ?? $this->resolveDayIndex($locked?->hari_praktik);
            $startTime = $columns['jam_mulai'] ?? $locked?->jam_mulai;
            $endTime = $columns['jam_selesai'] ?? $locked?->jam_selesai;

            if ($startTime !== null && $endTime !== null && $endTime <= $startTime) {
                throw ValidationException::withMessages([
                    'end_time' => 'Jam selesai harus lebih besar dari jam mulai.',
                ]);
            }

            if ($doctorId !== null && $dayOfWeek !== null && $startTime !== null && $endTime !== null) {
                $this->ensureNoOverlap($doctorId, $dayOfWeek, $startTime, $endTime, $locked?->id);
            }

            $record = $locked ?? new DoctorSchedule([
                'status' => ActiveFlag::Active,
                'libur' => 0,
                'kuota_online' => 0,
            ]);
            $record->fill($columns)->save();

            return $record;
        }, 3);
    }

    private function ensureNoOverlap(int $doctorId, int $dayOfWeek, string $startTime, string $endTime, ?int $ignoreId): void
    {
        $dayName = DoctorSchedule::DAY_NAMES[$dayOfWeek] ?? null;

        $conflict = DoctorSchedule::query()
            ->where('id_dokter', $doctorId)
            ->where(function ($query) use ($dayOfWeek, $dayName): void {
                $query->where('index_hari', $dayOfWeek);
                if ($dayName !== null) {
                    $query->orWhere('hari_praktik', $dayName);
                }
            })
            ->where('jam_mulai', '<', $endTime)
            ->where('jam_selesai', '>', $startTime);

        if ($ignoreId !== null) {
            $conflict->whereKeyNot($ignoreId);
        }

        if ($conflict->lockForUpdate()->first(['id']) !== null) {
            throw ValidationException::withMessages([
                'start_time' => 'Jadwal dokter bentrok dengan sesi praktik lain pada hari yang sama.',
            ]);
        }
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
