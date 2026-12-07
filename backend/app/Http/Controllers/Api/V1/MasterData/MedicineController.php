<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Actions\MasterData\Medicine\DeleteMedicine;
use App\Actions\MasterData\Medicine\SaveMedicine;
use App\Http\Requests\MasterData\Medicine\ListMedicinesRequest;
use App\Http\Requests\MasterData\Medicine\SaveMedicineRequest;
use App\Http\Requests\MasterData\Medicine\UpdateMedicineStatusRequest;
use App\Http\Resources\MasterData\MedicineResource;
use App\Models\MasterData\Medicine;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

final class MedicineController
{
    public function index(ListMedicinesRequest $request): AnonymousResourceCollection
    {
        return MedicineResource::collection(
            $request->paginate(Medicine::query()->with(SaveMedicine::RELATIONS)),
        );
    }

    public function show(Medicine $medicine): MedicineResource
    {
        return MedicineResource::make($medicine->load(SaveMedicine::RELATIONS));
    }

    public function store(SaveMedicineRequest $request, SaveMedicine $save): JsonResponse
    {
        $medicine = $save->handle($request->toColumns());

        return MedicineResource::make($medicine)->response()->setStatusCode(201);
    }

    public function update(
        SaveMedicineRequest $request,
        Medicine $medicine,
        SaveMedicine $save,
    ): MedicineResource {
        return MedicineResource::make($save->handle($request->toColumns(), $medicine));
    }

    public function status(
        UpdateMedicineStatusRequest $request,
        Medicine $medicine,
        SaveMedicine $save,
    ): MedicineResource {
        return MedicineResource::make($save->handle([
            'status' => $request->boolean('is_active') ? '1' : '0',
        ], $medicine));
    }

    public function destroy(Medicine $medicine, DeleteMedicine $delete): Response
    {
        $delete->handle($medicine);

        return response()->noContent();
    }
}
