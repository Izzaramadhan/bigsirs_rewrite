<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Http\Requests\MasterData\MedicineUnit\ListMedicineUnitOptionsRequest;
use App\Http\Resources\LookupCollection;
use App\Http\Resources\MasterData\MedicineUnitOptionResource;
use App\Models\MasterData\MedicineUnit;
use Illuminate\Http\JsonResponse;

final class MedicineUnitOptionsController
{
    public function __invoke(ListMedicineUnitOptionsRequest $request): JsonResponse
    {
        $query = MedicineUnit::query()
            ->select(['id', 'nama', 'deskripsi', 'status']);

        return LookupCollection::response($request->paginate($query), MedicineUnitOptionResource::class, $request);
    }
}
