<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Http\Requests\MasterData\Ward\ListWardOptionsRequest;
use App\Http\Resources\LookupCollection;
use App\Http\Resources\MasterData\WardOptionResource;
use App\Models\MasterData\Ward;
use Illuminate\Http\JsonResponse;

final class WardOptionsController
{
    public function __invoke(ListWardOptionsRequest $request): JsonResponse
    {
        $query = Ward::query()
            ->with(['floor:id,id_gedung,nama', 'floor.building:id,nama'])
            ->select(['id', 'id_lantai', 'kode', 'nama', 'deskripsi', 'status']);

        return LookupCollection::response($request->paginate($query), WardOptionResource::class, $request);
    }
}
