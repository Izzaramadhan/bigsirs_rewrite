<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Actions\MasterData\RadiologyGroup\DeleteRadiologyGroup;
use App\Actions\MasterData\RadiologyGroup\SaveRadiologyGroup;
use App\Http\Requests\MasterData\RadiologyGroup\ListRadiologyGroupsRequest;
use App\Http\Requests\MasterData\RadiologyGroup\SaveRadiologyGroupRequest;
use App\Http\Requests\MasterData\RadiologyGroup\UpdateRadiologyGroupStatusRequest;
use App\Http\Resources\MasterData\RadiologyGroupResource;
use App\Models\MasterData\RadiologyGroup;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

final class RadiologyGroupController
{
    private const RELATIONS = [
        'category:id,nama,status',
        'type:id,nama,status',
        'activityType:id,nama,status',
        'itemGroups:id,nama,status',
    ];

    public function index(ListRadiologyGroupsRequest $request): AnonymousResourceCollection
    {
        return RadiologyGroupResource::collection(
            $request->paginate(RadiologyGroup::query()->with(self::RELATIONS)),
        );
    }

    public function show(RadiologyGroup $radiologyGroup): RadiologyGroupResource
    {
        return RadiologyGroupResource::make($radiologyGroup->load(self::RELATIONS));
    }

    public function store(SaveRadiologyGroupRequest $request, SaveRadiologyGroup $save): JsonResponse
    {
        $group = $save->handle($request->toColumns(), $request->toItemGroupIds())->load(self::RELATIONS);

        return RadiologyGroupResource::make($group)->response()->setStatusCode(201);
    }

    public function update(
        SaveRadiologyGroupRequest $request,
        RadiologyGroup $radiologyGroup,
        SaveRadiologyGroup $save,
    ): RadiologyGroupResource {
        return RadiologyGroupResource::make(
            $save->handle($request->toColumns(), $request->toItemGroupIds(), $radiologyGroup)->load(self::RELATIONS),
        );
    }

    public function status(
        UpdateRadiologyGroupStatusRequest $request,
        RadiologyGroup $radiologyGroup,
        SaveRadiologyGroup $save,
    ): RadiologyGroupResource {
        return RadiologyGroupResource::make(
            $save->handle([
                'status' => $request->boolean('is_active') ? 1 : 0,
            ], null, $radiologyGroup)->load(self::RELATIONS),
        );
    }

    public function destroy(RadiologyGroup $radiologyGroup, DeleteRadiologyGroup $delete): Response
    {
        $delete->handle($radiologyGroup);

        return response()->noContent();
    }
}
