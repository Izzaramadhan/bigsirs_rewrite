<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Http\Requests\MasterData\Medicine\ListMedicineClassificationOptionsRequest;
use App\Http\Resources\LookupCollection;
use App\Http\Resources\MasterData\MedicineClassificationOptionResource;
use App\Models\MasterData\MedicineClassification;
use Illuminate\Http\JsonResponse;

final class MedicineClassificationOptionsController
{
    public function __invoke(ListMedicineClassificationOptionsRequest $request): JsonResponse
    {
        $query = MedicineClassification::query()
            ->select(['id', 'name', 'description', 'status']);

        return LookupCollection::response($request->paginate($query), MedicineClassificationOptionResource::class, $request);
    }
}
