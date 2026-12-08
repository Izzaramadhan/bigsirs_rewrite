<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Http\Requests\MasterData\RadiologyItem\ListRadiologyItemOptionsRequest;
use App\Http\Resources\LookupCollection;
use App\Http\Resources\MasterData\RadiologyItemOptionResource;
use App\Models\MasterData\RadiologyItem;
use Illuminate\Http\JsonResponse;

final class RadiologyItemOptionsController
{
    public function __invoke(ListRadiologyItemOptionsRequest $request): JsonResponse
    {
        $query = RadiologyItem::query()
            ->with('group:id,nama,status')
            ->select(['id', 'id_kelompok_item_rad', 'nama', 'status']);

        return LookupCollection::response($request->paginate($query), RadiologyItemOptionResource::class, $request);
    }
}
