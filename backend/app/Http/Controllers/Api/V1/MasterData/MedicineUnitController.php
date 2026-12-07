<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Actions\MasterData\MedicineUnit\DeleteMedicineUnit;
use App\Actions\MasterData\MedicineUnit\SaveMedicineUnit;
use App\Http\Requests\MasterData\MedicineUnit\ListMedicineUnitsRequest;
use App\Http\Requests\MasterData\MedicineUnit\SaveMedicineUnitRequest;
use App\Http\Requests\MasterData\MedicineUnit\UpdateMedicineUnitStatusRequest;
use App\Http\Resources\MasterData\MedicineUnitResource;
use App\Models\MasterData\MedicineUnit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

final class MedicineUnitController
{
    public function index(ListMedicineUnitsRequest $request): AnonymousResourceCollection
    {
        return MedicineUnitResource::collection($request->paginate(MedicineUnit::query()));
    }

    public function show(MedicineUnit $medicineUnit): MedicineUnitResource
    {
        return MedicineUnitResource::make($medicineUnit);
    }

    public function store(SaveMedicineUnitRequest $request, SaveMedicineUnit $save): JsonResponse
    {
        $unit = $save->handle($request->toColumns());

        return MedicineUnitResource::make($unit)->response()->setStatusCode(201);
    }

    public function update(
        SaveMedicineUnitRequest $request,
        MedicineUnit $medicineUnit,
        SaveMedicineUnit $save,
    ): MedicineUnitResource {
        return MedicineUnitResource::make($save->handle($request->toColumns(), $medicineUnit));
    }

    public function status(
        UpdateMedicineUnitStatusRequest $request,
        MedicineUnit $medicineUnit,
        SaveMedicineUnit $save,
    ): MedicineUnitResource {
        return MedicineUnitResource::make($save->handle([
            'status' => $request->boolean('is_active') ? '1' : '0',
        ], $medicineUnit));
    }

    public function destroy(MedicineUnit $medicineUnit, DeleteMedicineUnit $delete): Response
    {
        $delete->handle($medicineUnit);

        return response()->noContent();
    }
}
