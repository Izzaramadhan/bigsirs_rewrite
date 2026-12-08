<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Http\Requests\MasterData\MedicalProcedure\ListMedicalProcedureOptionsRequest;
use App\Http\Resources\LookupCollection;
use App\Http\Resources\MasterData\MedicalProcedureResource;
use App\Models\MasterData\MedicalProcedure;
use Illuminate\Http\JsonResponse;

final class MedicalProcedureOptionsController
{
    public function __invoke(ListMedicalProcedureOptionsRequest $request): JsonResponse
    {
        $query = MedicalProcedure::query()
            ->with([
                'category:id,kode,nama,status',
                'primaryTariffType:id,kode,nama,status',
                'icd9Cm:id,kode,nama,status',
                'tariffComponents.tariffTypeComponent.tariffType:id,kode,nama,status',
                'tariffComponents.tariffTypeComponent.component:id,kode,nama,status',
            ]);

        return LookupCollection::response($request->paginate($query), MedicalProcedureResource::class, $request);
    }
}
