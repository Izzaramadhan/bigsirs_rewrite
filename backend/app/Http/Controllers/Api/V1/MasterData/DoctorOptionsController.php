<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Http\Requests\MasterData\Doctor\ListDoctorOptionsRequest;
use App\Http\Resources\LookupCollection;
use App\Http\Resources\MasterData\DoctorOptionResource;
use App\Models\MasterData\Doctor;
use App\Models\MasterData\DoctorSchedule;
use DateTimeImmutable;
use DateTimeZone;
use Exception;
use Illuminate\Http\JsonResponse;

final class DoctorOptionsController
{
    public function __invoke(ListDoctorOptionsRequest $request): JsonResponse
    {
        $query = Doctor::query()
            ->leftJoin('master_person_index', 'master_person_index.id', '=', 'ref_dokter.id_mpi')
            ->select('ref_dokter.id', 'ref_dokter.id_mpi', 'ref_dokter.id_spesialisasi', 'ref_dokter.no_str', 'ref_dokter.sip', 'ref_dokter.kode_dpjp', 'ref_dokter.status')
            ->with([
                'person:id,nama',
                'specialization:id,kode,nama_spesialisasi,title',
            ]);

        $extraMeta = [];
        if (($polyclinicId = $request->polyclinicId()) !== null) {
            $baseScheduleQuery = DoctorSchedule::query()
                ->where('id_poliklinik', $polyclinicId)
                ->where('libur', false);

            $totalAssignedDoctors = (clone $baseScheduleQuery)
                ->distinct('id_dokter')
                ->count('id_dokter');

            $extraMeta = [
                'polyclinic_id' => $polyclinicId,
                'total_assigned_doctors' => $totalAssignedDoctors,
                'has_assigned_doctors' => $totalAssignedDoctors > 0,
            ];

            if ($totalAssignedDoctors === 0) {
                $query->whereRaw('1 = 0');
                $extraMeta['available_on_schedule'] = 0;
            } else {
                $scheduleQuery = clone $baseScheduleQuery;

                if (($rawDate = $request->scheduleDate()) !== null) {
                    $dt = $this->parseJakartaDate($rawDate);
                    $dayIndex = (int) $dt->format('N');
                    $dayName = DoctorSchedule::DAY_NAMES[$dayIndex];

                    $extraMeta['query_date'] = $dt->format('Y-m-d');
                    $extraMeta['query_day'] = $dayName;

                    $scheduleQuery->where(function ($dayFilter) use ($dayIndex, $dayName): void {
                        $dayFilter->where('index_hari', $dayIndex)
                            ->orWhereRaw('LOWER(hari_praktik) = ?', [strtolower($dayName)]);
                    });
                }

                $doctorIds = $scheduleQuery->pluck('id_dokter')
                    ->filter(static fn (mixed $id): bool => is_numeric($id) && (int) $id > 0)
                    ->map(static fn (mixed $id): int => (int) $id)
                    ->unique()
                    ->values()
                    ->all();

                $extraMeta['available_on_schedule'] = count($doctorIds);

                if ($doctorIds === []) {
                    $query->whereRaw('1 = 0');
                } else {
                    $query->whereIn('ref_dokter.id', $doctorIds);
                }
            }
        }

        return LookupCollection::response($request->paginate($query), DoctorOptionResource::class, $request, false, $extraMeta);
    }

    private function parseJakartaDate(string $rawDate): DateTimeImmutable
    {
        $tz = new DateTimeZone('Asia/Jakarta');

        if (preg_match('/^(\d{2})-(\d{2})-(\d{4})(?:\s+(\d{2}):(\d{2})(?::(\d{2}))?)?$/', $rawDate, $matches) === 1) {
            $timePart = isset($matches[4])
                ? " {$matches[4]}:{$matches[5]}".(isset($matches[6]) ? ":{$matches[6]}" : ':00')
                : '';

            try {
                return new DateTimeImmutable("{$matches[3]}-{$matches[2]}-{$matches[1]}{$timePart}", $tz);
            } catch (Exception) {
                return new DateTimeImmutable('now', $tz);
            }
        }

        try {
            return new DateTimeImmutable($rawDate, $tz);
        } catch (Exception) {
            return new DateTimeImmutable('now', $tz);
        }
    }
}
