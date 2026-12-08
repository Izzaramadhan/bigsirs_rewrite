<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Http\Requests\MasterData\RadiologyType\ListRadiologyTypeOptionsRequest;
use App\Http\Resources\LookupCollection;
use App\Http\Resources\MasterData\RadiologyTypeOptionResource;
use App\Models\MasterData\RadiologyType;
use Illuminate\Http\JsonResponse;

final class RadiologyTypeOptionsController
{
    public function __invoke(ListRadiologyTypeOptionsRequest $request): JsonResponse
    {
        $query = RadiologyType::query()
            ->select(['id', 'nama', 'deskripsi', 'status']);

        return LookupCollection::response($request->paginate($query), RadiologyTypeOptionResource::class, $request);
    }
}
