<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Actions\MasterData\RadiologyType\DeleteRadiologyType;
use App\Actions\MasterData\RadiologyType\SaveRadiologyType;
use App\Http\Requests\MasterData\RadiologyType\ListRadiologyTypesRequest;
use App\Http\Requests\MasterData\RadiologyType\SaveRadiologyTypeRequest;
use App\Http\Requests\MasterData\RadiologyType\UpdateRadiologyTypeStatusRequest;
use App\Http\Resources\MasterData\RadiologyTypeResource;
use App\Models\MasterData\RadiologyType;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

final class RadiologyTypeController
{
    public function index(ListRadiologyTypesRequest $request): AnonymousResourceCollection
    {
        return RadiologyTypeResource::collection($request->paginate(RadiologyType::query()));
    }

    public function show(RadiologyType $radiologyType): RadiologyTypeResource
    {
        return RadiologyTypeResource::make($radiologyType);
    }

    public function store(SaveRadiologyTypeRequest $request, SaveRadiologyType $save): JsonResponse
    {
        $type = $save->handle($request->toColumns());

        return RadiologyTypeResource::make($type)->response()->setStatusCode(201);
    }

    public function update(
        SaveRadiologyTypeRequest $request,
        RadiologyType $radiologyType,
        SaveRadiologyType $save,
    ): RadiologyTypeResource {
        return RadiologyTypeResource::make($save->handle($request->toColumns(), $radiologyType));
    }

    public function status(
        UpdateRadiologyTypeStatusRequest $request,
        RadiologyType $radiologyType,
        SaveRadiologyType $save,
    ): RadiologyTypeResource {
        return RadiologyTypeResource::make($save->handle([
            'status' => $request->boolean('is_active') ? 1 : 0,
        ], $radiologyType));
    }

    public function destroy(RadiologyType $radiologyType, DeleteRadiologyType $delete): Response
    {
        $delete->handle($radiologyType);

        return response()->noContent();
    }
}
