<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Http\Requests\MasterData\LaboratoryCategory\ListLaboratoryCategoryOptionsRequest;
use App\Http\Resources\LookupCollection;
use App\Http\Resources\MasterData\LaboratoryCategoryOptionResource;
use App\Models\MasterData\LaboratoryCategory;
use Illuminate\Http\JsonResponse;

final class LaboratoryCategoryOptionsController
{
    public function __invoke(ListLaboratoryCategoryOptionsRequest $request): JsonResponse
    {
        $query = LaboratoryCategory::query()
            ->select(['id', 'nama', 'deskripsi', 'tipe', 'loinc_code', 'snomed_code', 'status']);

        return LookupCollection::response($request->paginate($query), LaboratoryCategoryOptionResource::class, $request);
    }
}
