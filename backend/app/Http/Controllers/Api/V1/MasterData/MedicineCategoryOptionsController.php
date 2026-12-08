<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Http\Requests\MasterData\MedicineCategory\ListMedicineCategoryOptionsRequest;
use App\Http\Resources\LookupCollection;
use App\Http\Resources\MasterData\MedicineCategoryOptionResource;
use App\Models\MasterData\MedicineCategory;
use Illuminate\Http\JsonResponse;

final class MedicineCategoryOptionsController
{
    public function __invoke(ListMedicineCategoryOptionsRequest $request): JsonResponse
    {
        $query = MedicineCategory::query()
            ->select(['id', 'nama', 'deskripsi', 'status']);

        return LookupCollection::response($request->paginate($query), MedicineCategoryOptionResource::class, $request);
    }
}
