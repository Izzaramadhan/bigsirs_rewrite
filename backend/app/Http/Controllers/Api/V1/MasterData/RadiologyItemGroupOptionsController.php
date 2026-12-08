<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Http\Requests\MasterData\RadiologyItemGroup\ListRadiologyItemGroupOptionsRequest;
use App\Http\Resources\LookupCollection;
use App\Http\Resources\MasterData\RadiologyItemGroupOptionResource;
use App\Models\MasterData\RadiologyItemGroup;
use Illuminate\Http\JsonResponse;

final class RadiologyItemGroupOptionsController
{
    public function __invoke(ListRadiologyItemGroupOptionsRequest $request): JsonResponse
    {
        $query = RadiologyItemGroup::query()
            ->select(['id', 'nama', 'deskripsi', 'status']);

        return LookupCollection::response($request->paginate($query), RadiologyItemGroupOptionResource::class, $request);
    }
}
