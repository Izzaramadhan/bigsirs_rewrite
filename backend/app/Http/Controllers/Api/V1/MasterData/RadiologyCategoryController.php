<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Actions\MasterData\RadiologyCategory\DeleteRadiologyCategory;
use App\Actions\MasterData\RadiologyCategory\SaveRadiologyCategory;
use App\Http\Requests\MasterData\RadiologyCategory\ListRadiologyCategoriesRequest;
use App\Http\Requests\MasterData\RadiologyCategory\SaveRadiologyCategoryRequest;
use App\Http\Requests\MasterData\RadiologyCategory\UpdateRadiologyCategoryStatusRequest;
use App\Http\Resources\MasterData\RadiologyCategoryResource;
use App\Models\MasterData\RadiologyCategory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

final class RadiologyCategoryController
{
    public function index(ListRadiologyCategoriesRequest $request): AnonymousResourceCollection
    {
        return RadiologyCategoryResource::collection($request->paginate(RadiologyCategory::query()));
    }

    public function show(RadiologyCategory $radiologyCategory): RadiologyCategoryResource
    {
        return RadiologyCategoryResource::make($radiologyCategory);
    }

    public function store(SaveRadiologyCategoryRequest $request, SaveRadiologyCategory $save): JsonResponse
    {
        $category = $save->handle($request->toColumns());

        return RadiologyCategoryResource::make($category)->response()->setStatusCode(201);
    }

    public function update(
        SaveRadiologyCategoryRequest $request,
        RadiologyCategory $radiologyCategory,
        SaveRadiologyCategory $save,
    ): RadiologyCategoryResource {
        return RadiologyCategoryResource::make($save->handle($request->toColumns(), $radiologyCategory));
    }

    public function status(
        UpdateRadiologyCategoryStatusRequest $request,
        RadiologyCategory $radiologyCategory,
        SaveRadiologyCategory $save,
    ): RadiologyCategoryResource {
        return RadiologyCategoryResource::make($save->handle([
            'status' => $request->boolean('is_active') ? '1' : '0',
        ], $radiologyCategory));
    }

    public function destroy(RadiologyCategory $radiologyCategory, DeleteRadiologyCategory $delete): Response
    {
        $delete->handle($radiologyCategory);

        return response()->noContent();
    }
}
