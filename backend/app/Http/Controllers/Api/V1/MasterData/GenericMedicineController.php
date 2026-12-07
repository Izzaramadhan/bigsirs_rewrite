<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Actions\MasterData\GenericMedicine\SaveGenericMedicine;
use App\Http\Requests\MasterData\GenericMedicine\ListGenericMedicinesRequest;
use App\Http\Requests\MasterData\GenericMedicine\SaveGenericMedicineRequest;
use App\Http\Resources\MasterData\GenericMedicineResource;
use App\Models\MasterData\GenericMedicine;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class GenericMedicineController
{
    public function index(ListGenericMedicinesRequest $request): AnonymousResourceCollection
    {
        return GenericMedicineResource::collection($request->paginate(GenericMedicine::query()));
    }

    public function show(GenericMedicine $genericMedicine): GenericMedicineResource
    {
        return GenericMedicineResource::make($genericMedicine);
    }

    public function store(SaveGenericMedicineRequest $request, SaveGenericMedicine $save): JsonResponse
    {
        $generic = $save->handle($request->toColumns());

        return GenericMedicineResource::make($generic)->response()->setStatusCode(201);
    }
}
