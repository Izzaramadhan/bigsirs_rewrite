<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Http\Requests\MasterData\MedicationSigna\ListMedicationSignaOptionsRequest;
use App\Http\Resources\LookupCollection;
use App\Http\Resources\MasterData\MedicationSignaOptionResource;
use App\Models\MasterData\MedicationSigna;
use Illuminate\Http\JsonResponse;

final class MedicationSignaOptionsController
{
    public function __invoke(ListMedicationSignaOptionsRequest $request): JsonResponse
    {
        $query = MedicationSigna::query()
            ->select(['id', 'nama', 'status']);

        return LookupCollection::response($request->paginate($query), MedicationSignaOptionResource::class, $request);
    }
}
