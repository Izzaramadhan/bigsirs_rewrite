<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Actions\MasterData\Employee\DeleteEmployee;
use App\Actions\MasterData\Employee\SaveEmployee;
use App\Actions\MasterData\Employee\UpdateEmployeeStatus;
use App\Http\Requests\MasterData\Employee\ListEmployeesRequest;
use App\Http\Requests\MasterData\Employee\SaveEmployeeRequest;
use App\Http\Requests\MasterData\Employee\UpdateEmployeeStatusRequest;
use App\Http\Resources\MasterData\EmployeeResource;
use App\Models\MasterData\Employee;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

final class EmployeeController
{
    private const LIST_RELATIONS = [
        'person:id,no_ktp,nama,tempat_lahir,tgl_lahir,gender,gol_darah,agama,status_perkawinan,kebangsaan,alergi_obat,alergi_lainnya,alamat,kode_pos,no_hp,email,ihs_id,id_pendidikan,id_pekerjaan,id_provinsi,id_kabupaten,id_kecamatan,id_kelurahan',
        'position:id,kode,jabatan,status',
    ];

    private const DETAIL_RELATIONS = [
        'person.province:id,nama',
        'person.regency:id,nama,status',
        'person.district:id,nama,status',
        'person.village:id,nama,status',
        'person.education:id,pendidikan,status',
        'person.occupation:id,pekerjaan,status',
        'position:id,kode,jabatan,status',
    ];

    public function index(ListEmployeesRequest $request): AnonymousResourceCollection
    {
        $query = Employee::query()
            ->leftJoin('master_person_index', 'master_person_index.id', '=', 'ref_pegawai.id_mpi')
            ->leftJoin('ref_jabatan', 'ref_jabatan.id', '=', 'ref_pegawai.id_jabatan')
            ->select('ref_pegawai.*')
            ->with(self::LIST_RELATIONS);

        return EmployeeResource::collection($request->paginate($query));
    }

    public function show(Employee $employee): EmployeeResource
    {
        return EmployeeResource::make($employee->load(self::DETAIL_RELATIONS));
    }

    public function store(SaveEmployeeRequest $request, SaveEmployee $save): JsonResponse
    {
        $employee = $save->handle(
            $request->toPersonColumns(),
            $request->toEmployeeColumns(),
            signature: $request->signatureFile(),
        );

        return EmployeeResource::make($employee->load(self::DETAIL_RELATIONS))
            ->response()
            ->setStatusCode(201);
    }

    public function update(SaveEmployeeRequest $request, Employee $employee, SaveEmployee $save): EmployeeResource
    {
        $updated = $save->handle(
            $request->toPersonColumns(),
            $request->toEmployeeColumns(),
            $employee,
            $request->signatureFile(),
            $request->shouldRemoveSignature(),
        );

        return EmployeeResource::make($updated->load(self::DETAIL_RELATIONS));
    }

    public function status(
        UpdateEmployeeStatusRequest $request,
        Employee $employee,
        UpdateEmployeeStatus $updateStatus,
    ): EmployeeResource {
        $updated = $updateStatus->handle($employee, $request->boolean('is_active'));

        return EmployeeResource::make($updated->load(self::DETAIL_RELATIONS));
    }

    public function destroy(Employee $employee, DeleteEmployee $delete): Response
    {
        $delete->handle($employee);

        return response()->noContent();
    }
}
