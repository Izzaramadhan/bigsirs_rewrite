<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Actions\MasterData\DoctorSchedule\DeleteDoctorSchedule;
use App\Actions\MasterData\DoctorSchedule\SaveDoctorSchedule;
use App\Http\Requests\MasterData\DoctorSchedule\ListDoctorSchedulesRequest;
use App\Http\Requests\MasterData\DoctorSchedule\SaveDoctorScheduleRequest;
use App\Http\Resources\MasterData\DoctorScheduleResource;
use App\Models\MasterData\DoctorSchedule;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

final class DoctorScheduleController
{
    private const RELATIONS = [
        'doctor:id,id_mpi,id_spesialisasi,status',
        'doctor.person:id,nama',
        'doctor.specialization:id,nama_spesialisasi',
        'polyclinic:id,kode,nama,status',
    ];

    public function index(ListDoctorSchedulesRequest $request): AnonymousResourceCollection
    {
        $query = DoctorSchedule::query()
            ->leftJoin('ref_dokter', 'ref_dokter.id', '=', 'trx_jadwal_dokter.id_dokter')
            ->leftJoin('master_person_index', 'master_person_index.id', '=', 'ref_dokter.id_mpi')
            ->leftJoin('ref_poliklinik', 'ref_poliklinik.id', '=', 'trx_jadwal_dokter.id_poliklinik')
            ->select('trx_jadwal_dokter.*')
            ->with(self::RELATIONS);

        return DoctorScheduleResource::collection($request->paginate($query));
    }

    public function recap(): AnonymousResourceCollection
    {
        $schedules = DoctorSchedule::query()
            ->with(self::RELATIONS)
            ->orderBy('index_hari')
            ->orderBy('jam_mulai')
            ->orderBy('id')
            ->get();

        return DoctorScheduleResource::collection($schedules);
    }

    public function show(DoctorSchedule $doctorSchedule): DoctorScheduleResource
    {
        return DoctorScheduleResource::make($doctorSchedule->load(self::RELATIONS));
    }

    public function store(SaveDoctorScheduleRequest $request, SaveDoctorSchedule $save): JsonResponse
    {
        $schedule = $save->handle($request->toColumns());

        return DoctorScheduleResource::make($schedule->load(self::RELATIONS))
            ->response()
            ->setStatusCode(201);
    }

    public function update(
        SaveDoctorScheduleRequest $request,
        DoctorSchedule $doctorSchedule,
        SaveDoctorSchedule $save,
    ): DoctorScheduleResource {
        $updated = $save->handle($request->toColumns(), $doctorSchedule);

        return DoctorScheduleResource::make($updated->load(self::RELATIONS));
    }

    public function destroy(DoctorSchedule $doctorSchedule, DeleteDoctorSchedule $delete): Response
    {
        $delete->handle($doctorSchedule);

        return response()->noContent();
    }
}
