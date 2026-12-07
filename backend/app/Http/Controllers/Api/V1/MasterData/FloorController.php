<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Actions\MasterData\Floor\DeleteFloor;
use App\Actions\MasterData\Floor\SaveFloor;
use App\Enums\ActiveFlag;
use App\Http\Requests\MasterData\Floor\ListFloorsRequest;
use App\Http\Requests\MasterData\Floor\SaveFloorRequest;
use App\Http\Requests\MasterData\Floor\UpdateFloorStatusRequest;
use App\Http\Resources\MasterData\FloorResource;
use App\Models\MasterData\Floor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

final class FloorController
{
    /** @var array<int, string> */
    private const RELATIONS = ['building:id,nama,status'];

    public function index(ListFloorsRequest $request): AnonymousResourceCollection
    {
        return FloorResource::collection($request->paginate(Floor::query()->with(self::RELATIONS)));
    }

    public function show(Floor $floor): FloorResource
    {
        return FloorResource::make($floor->load(self::RELATIONS));
    }

    public function store(SaveFloorRequest $request, SaveFloor $save): JsonResponse
    {
        $floor = $save->handle($request->toColumns());

        return FloorResource::make($floor->load(self::RELATIONS))->response()->setStatusCode(201);
    }

    public function update(
        SaveFloorRequest $request,
        Floor $floor,
        SaveFloor $save,
    ): FloorResource {
        return FloorResource::make($save->handle($request->toColumns(), $floor)->load(self::RELATIONS));
    }

    public function status(
        UpdateFloorStatusRequest $request,
        Floor $floor,
        SaveFloor $save,
    ): FloorResource {
        return FloorResource::make($save->handle([
            'status' => $request->boolean('is_active') ? ActiveFlag::Active : ActiveFlag::Inactive,
        ], $floor)->load(self::RELATIONS));
    }

    public function destroy(Floor $floor, DeleteFloor $delete): Response
    {
        $delete->handle($floor);

        return response()->noContent();
    }
}
