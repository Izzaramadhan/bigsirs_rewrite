<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Actions\MasterData\RoomClass\DeleteRoomClass;
use App\Actions\MasterData\RoomClass\SaveRoomClass;
use App\Enums\ActiveFlag;
use App\Http\Requests\MasterData\RoomClass\ListRoomClassesRequest;
use App\Http\Requests\MasterData\RoomClass\SaveRoomClassRequest;
use App\Http\Requests\MasterData\RoomClass\UpdateRoomClassStatusRequest;
use App\Http\Resources\MasterData\RoomClassResource;
use App\Models\MasterData\RoomClass;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

final class RoomClassController
{
    public function index(ListRoomClassesRequest $request): AnonymousResourceCollection
    {
        return RoomClassResource::collection($request->paginate(RoomClass::query()));
    }

    public function show(RoomClass $roomClass): RoomClassResource
    {
        return RoomClassResource::make($roomClass);
    }

    public function store(SaveRoomClassRequest $request, SaveRoomClass $save): JsonResponse
    {
        $roomClass = $save->handle($request->toColumns());

        return RoomClassResource::make($roomClass)->response()->setStatusCode(201);
    }

    public function update(
        SaveRoomClassRequest $request,
        RoomClass $roomClass,
        SaveRoomClass $save,
    ): RoomClassResource {
        return RoomClassResource::make($save->handle($request->toColumns(), $roomClass));
    }

    public function status(
        UpdateRoomClassStatusRequest $request,
        RoomClass $roomClass,
        SaveRoomClass $save,
    ): RoomClassResource {
        return RoomClassResource::make($save->handle([
            'status' => $request->boolean('is_active') ? ActiveFlag::Active : ActiveFlag::Inactive,
        ], $roomClass));
    }

    public function destroy(RoomClass $roomClass, DeleteRoomClass $delete): Response
    {
        $delete->handle($roomClass);

        return response()->noContent();
    }
}
