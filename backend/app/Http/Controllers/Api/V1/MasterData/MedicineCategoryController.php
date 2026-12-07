<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Actions\MasterData\MedicineCategory\DeleteMedicineCategory;
use App\Actions\MasterData\MedicineCategory\SaveMedicineCategory;
use App\Http\Requests\MasterData\MedicineCategory\ListMedicineCategoriesRequest;
use App\Http\Requests\MasterData\MedicineCategory\SaveMedicineCategoryRequest;
use App\Http\Requests\MasterData\MedicineCategory\UpdateMedicineCategoryStatusRequest;
use App\Http\Resources\MasterData\MedicineCategoryResource;
use App\Models\MasterData\MedicineCategory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

final class MedicineCategoryController
{
    public function index(ListMedicineCategoriesRequest $request): AnonymousResourceCollection
    {
        return MedicineCategoryResource::collection($request->paginate(MedicineCategory::query()));
    }

    public function show(MedicineCategory $medicineCategory): MedicineCategoryResource
    {
        return MedicineCategoryResource::make($medicineCategory);
    }

    public function store(SaveMedicineCategoryRequest $request, SaveMedicineCategory $save): JsonResponse
    {
        $category = $save->handle($request->toColumns());

        return MedicineCategoryResource::make($category)->response()->setStatusCode(201);
    }

    public function update(
        SaveMedicineCategoryRequest $request,
        MedicineCategory $medicineCategory,
        SaveMedicineCategory $save,
    ): MedicineCategoryResource {
        return MedicineCategoryResource::make($save->handle($request->toColumns(), $medicineCategory));
    }

    public function status(
        UpdateMedicineCategoryStatusRequest $request,
        MedicineCategory $medicineCategory,
        SaveMedicineCategory $save,
    ): MedicineCategoryResource {
        return MedicineCategoryResource::make($save->handle([
            'status' => $request->boolean('is_active') ? '1' : '0',
        ], $medicineCategory));
    }

    public function destroy(MedicineCategory $medicineCategory, DeleteMedicineCategory $delete): Response
    {
        $delete->handle($medicineCategory);

        return response()->noContent();
    }
}
