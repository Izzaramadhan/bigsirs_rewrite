<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Http\Requests\MasterData\Medicine\ListMedicineRouteOptionsRequest;
use App\Http\Resources\LookupCollection;
use App\Http\Resources\MasterData\MedicineRouteOptionResource;
use App\Models\MasterData\MedicineRoute;
use Illuminate\Http\JsonResponse;

final class MedicineRouteOptionsController
{
    public function __invoke(ListMedicineRouteOptionsRequest $request): JsonResponse
    {
        $query = MedicineRoute::query()
            ->select(['id', 'rute_obat', 'status']);

        return LookupCollection::response($request->paginate($query), MedicineRouteOptionResource::class, $request);
    }
}
