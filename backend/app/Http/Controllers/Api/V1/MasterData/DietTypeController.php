<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Actions\MasterData\DietType\DeleteDietType;
use App\Actions\MasterData\DietType\SaveDietType;
use App\Enums\ActiveFlag;
use App\Http\Requests\MasterData\DietType\ListDietTypesRequest;
use App\Http\Requests\MasterData\DietType\SaveDietTypeRequest;
use App\Http\Requests\MasterData\DietType\UpdateDietTypeStatusRequest;
use App\Http\Resources\MasterData\DietTypeResource;
use App\Models\MasterData\DietType;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

final class DietTypeController
{
    public function index(ListDietTypesRequest $request): AnonymousResourceCollection
    {
        return DietTypeResource::collection($request->paginate(DietType::query()));
    }

    public function show(DietType $dietType): DietTypeResource
    {
        return DietTypeResource::make($dietType);
    }

    public function store(SaveDietTypeRequest $request, SaveDietType $save): JsonResponse
    {
        $dietType = $save->handle($request->toColumns());

        return DietTypeResource::make($dietType)->response()->setStatusCode(201);
    }

    public function update(SaveDietTypeRequest $request, DietType $dietType, SaveDietType $save): DietTypeResource
    {
        return DietTypeResource::make($save->handle($request->toColumns(), $dietType));
    }

    public function status(
        UpdateDietTypeStatusRequest $request,
        DietType $dietType,
        SaveDietType $save,
    ): DietTypeResource {
        $status = $request->boolean('is_active') ? ActiveFlag::Active : ActiveFlag::Inactive;

        return DietTypeResource::make($save->handle([
            'nama' => $dietType->nama,
            'status' => $status,
        ], $dietType));
    }

    public function destroy(DietType $dietType, DeleteDietType $delete): Response
    {
        $delete->handle($dietType);

        return response()->noContent();
    }
}
