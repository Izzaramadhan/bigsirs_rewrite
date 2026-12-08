<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Http\Requests\MasterData\Icd10Code\ListIcd10CodeOptionsRequest;
use App\Http\Resources\LookupCollection;
use App\Http\Resources\MasterData\Icd10CodeOptionResource;
use App\Models\MasterData\Icd10Code;
use Illuminate\Http\JsonResponse;

final class Icd10CodeOptionsController
{
    public function __invoke(ListIcd10CodeOptionsRequest $request): JsonResponse
    {
        $query = Icd10Code::query()
            ->select([
                'id',
                'code',
                'nama',
                'nama_en',
                'kode_inacbg',
                'riwayat_penyakit',
                'status',
            ]);

        return LookupCollection::response($request->paginate($query), Icd10CodeOptionResource::class, $request);
    }
}
