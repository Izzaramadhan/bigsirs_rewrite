<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Http\Requests\MasterData\Doctor\ListDoctorOptionsRequest;
use App\Http\Resources\LookupCollection;
use App\Http\Resources\MasterData\DoctorOptionResource;
use App\Models\MasterData\Doctor;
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

        return LookupCollection::response($request->paginate($query), DoctorOptionResource::class, $request);
    }
}
