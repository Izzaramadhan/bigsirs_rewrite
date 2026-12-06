<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Actions\MasterData\LaboratoryCategory\DeleteLaboratoryCategory;
use App\Actions\MasterData\LaboratoryCategory\SaveLaboratoryCategory;
use App\Http\Requests\MasterData\LaboratoryCategory\ListLaboratoryCategoriesRequest;
use App\Http\Requests\MasterData\LaboratoryCategory\SaveLaboratoryCategoryRequest;
use App\Http\Requests\MasterData\LaboratoryCategory\UpdateLaboratoryCategoryStatusRequest;
use App\Http\Resources\MasterData\LaboratoryCategoryResource;
use App\Models\MasterData\LaboratoryCategory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

final class LaboratoryCategoryController
{
    public function index(ListLaboratoryCategoriesRequest $request): AnonymousResourceCollection
    {
        return LaboratoryCategoryResource::collection($request->paginate(LaboratoryCategory::query()));
    }

    public function show(LaboratoryCategory $laboratoryCategory): LaboratoryCategoryResource
    {
        return LaboratoryCategoryResource::make($laboratoryCategory);
    }

    public function store(SaveLaboratoryCategoryRequest $request, SaveLaboratoryCategory $save): JsonResponse
    {
        $category = $save->handle($request->toColumns());

        return LaboratoryCategoryResource::make($category)->response()->setStatusCode(201);
    }

    public function update(
        SaveLaboratoryCategoryRequest $request,
        LaboratoryCategory $laboratoryCategory,
        SaveLaboratoryCategory $save,
    ): LaboratoryCategoryResource {
        return LaboratoryCategoryResource::make($save->handle($request->toColumns(), $laboratoryCategory));
    }

    public function status(
        UpdateLaboratoryCategoryStatusRequest $request,
        LaboratoryCategory $laboratoryCategory,
        SaveLaboratoryCategory $save,
    ): LaboratoryCategoryResource {
        return LaboratoryCategoryResource::make($save->handle([
            'status' => $request->boolean('is_active') ? '1' : '0',
        ], $laboratoryCategory));
    }

    public function destroy(LaboratoryCategory $laboratoryCategory, DeleteLaboratoryCategory $delete): Response
    {
        $delete->handle($laboratoryCategory);

        return response()->noContent();
    }
}
