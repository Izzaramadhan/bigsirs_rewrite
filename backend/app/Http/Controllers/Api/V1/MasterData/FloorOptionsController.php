<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Http\Requests\MasterData\Floor\ListFloorOptionsRequest;
use App\Http\Resources\LookupCollection;
use App\Http\Resources\MasterData\FloorOptionResource;
use App\Models\MasterData\Floor;
use Illuminate\Http\JsonResponse;

final class FloorOptionsController
{
    public function __invoke(ListFloorOptionsRequest $request): JsonResponse
    {
        $query = Floor::query()
            ->with(['building:id,nama'])
            ->select(['id', 'id_gedung', 'nama', 'deskripsi', 'status']);

        return LookupCollection::response($request->paginate($query), FloorOptionResource::class, $request);
    }
}
