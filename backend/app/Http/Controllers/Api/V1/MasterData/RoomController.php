<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Actions\MasterData\Room\DeleteRoom;
use App\Actions\MasterData\Room\SaveRoom;
use App\Enums\ActiveFlag;
use App\Http\Requests\MasterData\Room\ListRoomsRequest;
use App\Http\Requests\MasterData\Room\SaveRoomRequest;
use App\Http\Requests\MasterData\Room\UpdateRoomStatusRequest;
use App\Http\Resources\MasterData\RoomResource;
use App\Models\MasterData\Room;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

final class RoomController
{
    /** @var array<int, string> */
    private const RELATIONS = [
        'ward:id,id_lantai,kode,nama,status',
        'ward.floor:id,id_gedung,nama,status',
        'ward.floor.building:id,nama,status',
        'roomClass:id,kode,nama,status',
    ];

    public function index(ListRoomsRequest $request): AnonymousResourceCollection
    {
        return RoomResource::collection($request->paginate(Room::query()->with(self::RELATIONS)));
    }

    public function show(Room $room): RoomResource
    {
        return RoomResource::make($room->load(self::RELATIONS));
    }

    public function store(SaveRoomRequest $request, SaveRoom $save): JsonResponse
    {
        $room = $save->handle($request->toColumns());

        return RoomResource::make($room->load(self::RELATIONS))->response()->setStatusCode(201);
    }

    public function update(
        SaveRoomRequest $request,
        Room $room,
        SaveRoom $save,
    ): RoomResource {
        return RoomResource::make($save->handle($request->toColumns(), $room)->load(self::RELATIONS));
    }

    public function status(
        UpdateRoomStatusRequest $request,
        Room $room,
        SaveRoom $save,
    ): RoomResource {
        return RoomResource::make($save->handle([
            'status' => $request->boolean('is_active') ? ActiveFlag::Active : ActiveFlag::Inactive,
        ], $room)->load(self::RELATIONS));
    }

    public function destroy(Room $room, DeleteRoom $delete): Response
    {
        $delete->handle($room);

        return response()->noContent();
    }
}
