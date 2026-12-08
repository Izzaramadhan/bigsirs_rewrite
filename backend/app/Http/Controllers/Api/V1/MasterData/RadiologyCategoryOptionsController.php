<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Http\Requests\MasterData\RadiologyCategory\ListRadiologyCategoryOptionsRequest;
use App\Http\Resources\LookupCollection;
use App\Http\Resources\MasterData\RadiologyCategoryOptionResource;
use App\Models\MasterData\RadiologyCategory;
use Illuminate\Http\JsonResponse;

final class RadiologyCategoryOptionsController
{
    public function __invoke(ListRadiologyCategoryOptionsRequest $request): JsonResponse
    {
        $query = RadiologyCategory::query()
            ->select(['id', 'nama', 'deskripsi', 'loinc_code', 'snomed_code', 'status']);

        return LookupCollection::response($request->paginate($query), RadiologyCategoryOptionResource::class, $request);
    }
}
