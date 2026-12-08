<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Http\Requests\MasterData\Medicine\ListGenericMedicineOptionsRequest;
use App\Http\Resources\LookupCollection;
use App\Http\Resources\MasterData\GenericMedicineOptionResource;
use App\Models\MasterData\GenericMedicine;
use Illuminate\Http\JsonResponse;

final class GenericMedicineOptionsController
{
    public function __invoke(ListGenericMedicineOptionsRequest $request): JsonResponse
    {
        $query = GenericMedicine::query()
            ->select(['id', 'nama_objek', 'sediaan', 'status']);

        return LookupCollection::response($request->paginate($query), GenericMedicineOptionResource::class, $request);
    }
}
