<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Http\Requests\MasterData\LaboratoryItem\ListLaboratoryItemOptionsRequest;
use App\Http\Resources\LookupCollection;
use App\Http\Resources\MasterData\LaboratoryItemOptionResource;
use App\Models\MasterData\LaboratoryItem;
use Illuminate\Http\JsonResponse;

final class LaboratoryItemOptionsController
{
    public function __invoke(ListLaboratoryItemOptionsRequest $request): JsonResponse
    {
        $query = LaboratoryItem::query()
            ->select(['id', 'nama', 'standar_normal', 'satuan', 'status']);

        return LookupCollection::response($request->paginate($query), LaboratoryItemOptionResource::class, $request);
    }
}
