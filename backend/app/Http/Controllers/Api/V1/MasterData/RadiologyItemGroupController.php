<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Actions\MasterData\RadiologyItemGroup\DeleteRadiologyItemGroup;
use App\Actions\MasterData\RadiologyItemGroup\SaveRadiologyItemGroup;
use App\Http\Requests\MasterData\RadiologyItemGroup\ListRadiologyItemGroupsRequest;
use App\Http\Requests\MasterData\RadiologyItemGroup\SaveRadiologyItemGroupRequest;
use App\Http\Requests\MasterData\RadiologyItemGroup\UpdateRadiologyItemGroupStatusRequest;
use App\Http\Resources\MasterData\RadiologyItemGroupResource;
use App\Models\MasterData\RadiologyItemGroup;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

final class RadiologyItemGroupController
{
    public function index(ListRadiologyItemGroupsRequest $request): AnonymousResourceCollection
    {
        return RadiologyItemGroupResource::collection($request->paginate(RadiologyItemGroup::query()));
    }

    public function show(RadiologyItemGroup $radiologyItemGroup): RadiologyItemGroupResource
    {
        return RadiologyItemGroupResource::make($radiologyItemGroup);
    }

    public function store(SaveRadiologyItemGroupRequest $request, SaveRadiologyItemGroup $save): JsonResponse
    {
        $group = $save->handle($request->toColumns());

        return RadiologyItemGroupResource::make($group)->response()->setStatusCode(201);
    }

    public function update(
        SaveRadiologyItemGroupRequest $request,
        RadiologyItemGroup $radiologyItemGroup,
        SaveRadiologyItemGroup $save,
    ): RadiologyItemGroupResource {
        return RadiologyItemGroupResource::make($save->handle($request->toColumns(), $radiologyItemGroup));
    }

    public function status(
        UpdateRadiologyItemGroupStatusRequest $request,
        RadiologyItemGroup $radiologyItemGroup,
        SaveRadiologyItemGroup $save,
    ): RadiologyItemGroupResource {
        return RadiologyItemGroupResource::make($save->handle([
            'status' => $request->boolean('is_active') ? '1' : '0',
        ], $radiologyItemGroup));
    }

    public function destroy(RadiologyItemGroup $radiologyItemGroup, DeleteRadiologyItemGroup $delete): Response
    {
        $delete->handle($radiologyItemGroup);

        return response()->noContent();
    }
}
