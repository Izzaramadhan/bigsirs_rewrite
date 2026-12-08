<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Http\Requests\MasterData\ProcedureCategory\ListProcedureCategoryOptionsRequest;
use App\Http\Resources\LookupCollection;
use App\Http\Resources\MasterData\ProcedureCategoryOptionResource;
use App\Models\MasterData\ProcedureCategory;
use Illuminate\Http\JsonResponse;

final class ProcedureCategoryOptionsController
{
    public function __invoke(ListProcedureCategoryOptionsRequest $request): JsonResponse
    {
        $query = ProcedureCategory::query()
            ->select(['id', 'kode', 'nama', 'deskripsi', 'status']);

        return LookupCollection::response($request->paginate($query), ProcedureCategoryOptionResource::class, $request);
    }
}
