<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Actions\MasterData\Building\DeleteBuilding;
use App\Actions\MasterData\Building\SaveBuilding;
use App\Enums\ActiveFlag;
use App\Http\Requests\MasterData\Building\ListBuildingsRequest;
use App\Http\Requests\MasterData\Building\SaveBuildingRequest;
use App\Http\Requests\MasterData\Building\UpdateBuildingStatusRequest;
use App\Http\Resources\MasterData\BuildingResource;
use App\Models\MasterData\Building;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

final class BuildingController
{
    public function index(ListBuildingsRequest $request): AnonymousResourceCollection
    {
        return BuildingResource::collection($request->paginate(Building::query()));
    }

    public function show(Building $building): BuildingResource
    {
        return BuildingResource::make($building);
    }

    public function store(SaveBuildingRequest $request, SaveBuilding $save): JsonResponse
    {
        $building = $save->handle($request->toColumns());

        return BuildingResource::make($building)->response()->setStatusCode(201);
    }

    public function update(
        SaveBuildingRequest $request,
        Building $building,
        SaveBuilding $save,
    ): BuildingResource {
        return BuildingResource::make($save->handle($request->toColumns(), $building));
    }

    public function status(
        UpdateBuildingStatusRequest $request,
        Building $building,
        SaveBuilding $save,
    ): BuildingResource {
        return BuildingResource::make($save->handle([
            'status' => $request->boolean('is_active') ? ActiveFlag::Active : ActiveFlag::Inactive,
        ], $building));
    }

    public function destroy(Building $building, DeleteBuilding $delete): Response
    {
        $delete->handle($building);

        return response()->noContent();
    }
}
