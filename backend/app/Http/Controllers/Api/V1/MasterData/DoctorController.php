<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Actions\MasterData\Doctor\DeleteDoctor;
use App\Actions\MasterData\Doctor\SaveDoctor;
use App\Actions\MasterData\Doctor\UpdateDoctorStatus;
use App\Http\Requests\MasterData\Doctor\ListDoctorsRequest;
use App\Http\Requests\MasterData\Doctor\SaveDoctorRequest;
use App\Http\Requests\MasterData\Doctor\UpdateDoctorStatusRequest;
use App\Http\Resources\MasterData\DoctorResource;
use App\Models\MasterData\Doctor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

final class DoctorController
{
    private const LIST_RELATIONS = [
        'person:id,no_ktp,nama,tempat_lahir,tgl_lahir,gender,gol_darah,agama,status_perkawinan,kebangsaan,alergi_obat,alergi_lainnya,alamat,kode_pos,no_hp,email,ihs_id,id_pendidikan,id_pekerjaan,id_provinsi,id_kabupaten,id_kecamatan,id_kelurahan',
        'specialization:id,kode,nama_spesialisasi,title,status',
    ];

    private const DETAIL_RELATIONS = [
        'person.province:id,nama',
        'person.regency:id,nama,status',
        'person.district:id,nama,status',
        'person.village:id,nama,status',
        'person.education:id,pendidikan,status',
        'person.occupation:id,pekerjaan,status',
        'specialization:id,kode,nama_spesialisasi,title,status',
    ];

    public function index(ListDoctorsRequest $request): AnonymousResourceCollection
    {
        $query = Doctor::query()
            ->leftJoin('master_person_index', 'master_person_index.id', '=', 'ref_dokter.id_mpi')
            ->select('ref_dokter.*')
            ->with(self::LIST_RELATIONS);

        return DoctorResource::collection($request->paginate($query));
    }

    public function show(Doctor $doctor): DoctorResource
    {
        return DoctorResource::make($doctor->load(self::DETAIL_RELATIONS));
    }

    public function store(SaveDoctorRequest $request, SaveDoctor $save): JsonResponse
    {
        $doctor = $save->handle(
            $request->toPersonColumns(),
            $request->toDoctorColumns(),
            signature: $request->signatureFile(),
        );

        return DoctorResource::make($doctor->load(self::DETAIL_RELATIONS))
            ->response()
            ->setStatusCode(201);
    }

    public function update(SaveDoctorRequest $request, Doctor $doctor, SaveDoctor $save): DoctorResource
    {
        $updated = $save->handle(
            $request->toPersonColumns(),
            $request->toDoctorColumns(),
            $doctor,
            $request->signatureFile(),
            $request->shouldRemoveSignature(),
        );

        return DoctorResource::make($updated->load(self::DETAIL_RELATIONS));
    }

    public function status(UpdateDoctorStatusRequest $request, Doctor $doctor, UpdateDoctorStatus $updateStatus): DoctorResource
    {
        $updated = $updateStatus->handle($doctor, $request->boolean('is_active'));

        return DoctorResource::make($updated->load(self::DETAIL_RELATIONS));
    }

    public function destroy(Doctor $doctor, DeleteDoctor $delete): Response
    {
        $delete->handle($doctor);

        return response()->noContent();
    }
}
