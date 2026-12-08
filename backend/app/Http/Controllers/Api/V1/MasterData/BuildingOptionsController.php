<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Http\Requests\MasterData\Building\ListBuildingOptionsRequest;
use App\Http\Resources\LookupCollection;
use App\Http\Resources\MasterData\BuildingOptionResource;
use App\Models\MasterData\Building;
use Illuminate\Http\JsonResponse;

final class BuildingOptionsController
{
    public function __invoke(ListBuildingOptionsRequest $request): JsonResponse
    {
        $query = Building::query()
            ->select(['id', 'nama', 'deskripsi', 'status']);

        return LookupCollection::response($request->paginate($query), BuildingOptionResource::class, $request);
    }
}
