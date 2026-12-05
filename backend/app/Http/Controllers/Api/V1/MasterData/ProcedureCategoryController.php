<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Actions\MasterData\ProcedureCategory\DeleteProcedureCategory;
use App\Actions\MasterData\ProcedureCategory\SaveProcedureCategory;
use App\Http\Requests\MasterData\ProcedureCategory\ListProcedureCategoriesRequest;
use App\Http\Requests\MasterData\ProcedureCategory\SaveProcedureCategoryRequest;
use App\Http\Requests\MasterData\ProcedureCategory\UpdateProcedureCategoryStatusRequest;
use App\Http\Resources\MasterData\ProcedureCategoryResource;
use App\Models\MasterData\ProcedureCategory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

final class ProcedureCategoryController
{
    public function index(ListProcedureCategoriesRequest $request): AnonymousResourceCollection
    {
        return ProcedureCategoryResource::collection($request->paginate(ProcedureCategory::query()));
    }

    public function show(ProcedureCategory $procedureCategory): ProcedureCategoryResource
    {
        return ProcedureCategoryResource::make($procedureCategory);
    }

    public function store(SaveProcedureCategoryRequest $request, SaveProcedureCategory $save): JsonResponse
    {
        $category = $save->handle($request->toColumns());

        return ProcedureCategoryResource::make($category)->response()->setStatusCode(201);
    }

    public function update(
        SaveProcedureCategoryRequest $request,
        ProcedureCategory $procedureCategory,
        SaveProcedureCategory $save,
    ): ProcedureCategoryResource {
        return ProcedureCategoryResource::make($save->handle($request->toColumns(), $procedureCategory));
    }

    public function status(
        UpdateProcedureCategoryStatusRequest $request,
        ProcedureCategory $procedureCategory,
        SaveProcedureCategory $save,
    ): ProcedureCategoryResource {
        return ProcedureCategoryResource::make($save->handle([
            'status' => $request->boolean('is_active') ? 1 : 0,
        ], $procedureCategory));
    }

    public function destroy(ProcedureCategory $procedureCategory, DeleteProcedureCategory $delete): Response
    {
        $delete->handle($procedureCategory);

        return response()->noContent();
    }
}
