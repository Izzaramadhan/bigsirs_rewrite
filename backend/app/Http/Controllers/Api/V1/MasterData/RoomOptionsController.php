<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Http\Requests\MasterData\Room\ListRoomOptionsRequest;
use App\Http\Resources\LookupCollection;
use App\Http\Resources\MasterData\RoomOptionResource;
use App\Models\MasterData\Room;
use Illuminate\Http\JsonResponse;

final class RoomOptionsController
{
    public function __invoke(ListRoomOptionsRequest $request): JsonResponse
    {
        $query = Room::query()
            ->with([
                'ward:id,id_lantai,kode,nama',
                'ward.floor:id,id_gedung,nama',
                'ward.floor.building:id,nama',
                'roomClass:id,kode,nama',
            ])
            ->select(['id', 'id_bangsal', 'id_kelas', 'kode', 'nama', 'deskripsi', 'status']);

        return LookupCollection::response($request->paginate($query), RoomOptionResource::class, $request);
    }
}
