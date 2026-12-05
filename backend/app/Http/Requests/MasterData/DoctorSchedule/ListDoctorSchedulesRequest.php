<?php

namespace App\Http\Requests\MasterData\DoctorSchedule;

use App\Http\Requests\ListRequest;
use App\Models\MasterData\DoctorSchedule;
use Illuminate\Database\Eloquent\Builder;

final class ListDoctorSchedulesRequest extends ListRequest
{
    protected function prepareForValidation(): void
    {
        match ($this->query('is_holiday')) {
            'true', '1' => $this->merge(['is_holiday' => true]),
            'false', '0' => $this->merge(['is_holiday' => false]),
            default => null,
        };
    }

    protected function sorts(): array
    {
        return [
            'id' => 'trx_jadwal_dokter.id',
            'doctor_id' => 'master_person_index.nama',
            'polyclinic_id' => 'ref_poliklinik.nama',
            'day_of_week' => 'trx_jadwal_dokter.index_hari',
            'start_time' => 'trx_jadwal_dokter.jam_mulai',
            'is_holiday' => 'trx_jadwal_dokter.libur',
        ];
    }

    protected function defaultSort(): array
    {
        return ['id', 'desc'];
    }

    protected function searchColumns(): array
    {
        return [
            'master_person_index.nama',
            'ref_poliklinik.nama',
            'trx_jadwal_dokter.hari_praktik',
        ];
    }

    protected function filters(): array
    {
        return [
            'doctor_id' => 'trx_jadwal_dokter.id_dokter',
            'polyclinic_id' => 'trx_jadwal_dokter.id_poliklinik',
            'day_of_week' => static function (Builder $query, mixed $day): void {
                $dayIndex = (int) $day;
                $dayName = DoctorSchedule::DAY_NAMES[$dayIndex] ?? null;

                $query->where(static function (Builder $nested) use ($dayIndex, $dayName): void {
                    $nested->where('trx_jadwal_dokter.index_hari', $dayIndex);

                    if ($dayName !== null) {
                        $nested->orWhere(static function (Builder $legacy) use ($dayName): void {
                            $legacy->whereNull('trx_jadwal_dokter.index_hari')
                                ->where('trx_jadwal_dokter.hari_praktik', $dayName);
                        });
                    }
                });
            },
            'is_holiday' => static function (Builder $query, mixed $holiday): void {
                $query->where('trx_jadwal_dokter.libur', $holiday ? 1 : 0);
            },
        ];
    }

    protected function filterRules(): array
    {
        return [
            'doctor_id' => ['integer', 'min:1'],
            'polyclinic_id' => ['integer', 'min:1'],
            'day_of_week' => ['integer', 'between:1,7'],
            'is_holiday' => ['boolean'],
        ];
    }
}
