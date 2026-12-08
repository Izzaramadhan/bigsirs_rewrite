<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Http\Requests\MasterData\RoomClass\ListRoomClassOptionsRequest;
use App\Http\Resources\LookupCollection;
use App\Http\Resources\MasterData\RoomClassOptionResource;
use App\Models\MasterData\RoomClass;
use Illuminate\Http\JsonResponse;

final class RoomClassOptionsController
{
    public function __invoke(ListRoomClassOptionsRequest $request): JsonResponse
    {
        $query = RoomClass::query()
            ->select(['id', 'kode', 'nama', 'deskripsi', 'status']);

        return LookupCollection::response($request->paginate($query), RoomClassOptionResource::class, $request);
    }
}
