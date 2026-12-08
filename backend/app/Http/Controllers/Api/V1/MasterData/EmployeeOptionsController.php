<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Http\Requests\MasterData\Employee\ListEmployeeOptionsRequest;
use App\Http\Resources\LookupCollection;
use App\Http\Resources\MasterData\EmployeeOptionResource;
use App\Models\MasterData\Employee;
use Illuminate\Http\JsonResponse;

final class EmployeeOptionsController
{
    public function __invoke(ListEmployeeOptionsRequest $request): JsonResponse
    {
        $query = Employee::query()
            ->leftJoin('master_person_index', 'master_person_index.id', '=', 'ref_pegawai.id_mpi')
            ->select('ref_pegawai.id', 'ref_pegawai.id_mpi', 'ref_pegawai.nip', 'ref_pegawai.id_jabatan', 'ref_pegawai.status')
            ->with([
                'person:id,nama',
                'position:id,kode,jabatan',
            ]);

        return LookupCollection::response($request->paginate($query), EmployeeOptionResource::class, $request);
    }
}
