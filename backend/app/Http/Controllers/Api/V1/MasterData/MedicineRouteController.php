<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Actions\MasterData\MedicineRoute\DeleteMedicineRoute;
use App\Actions\MasterData\MedicineRoute\SaveMedicineRoute;
use App\Http\Requests\MasterData\MedicineRoute\ListMedicineRoutesRequest;
use App\Http\Requests\MasterData\MedicineRoute\SaveMedicineRouteRequest;
use App\Http\Requests\MasterData\MedicineRoute\UpdateMedicineRouteStatusRequest;
use App\Http\Resources\MasterData\MedicineRouteResource;
use App\Models\MasterData\MedicineRoute;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

final class MedicineRouteController
{
    public function index(ListMedicineRoutesRequest $request): AnonymousResourceCollection
    {
        return MedicineRouteResource::collection($request->paginate(MedicineRoute::query()));
    }

    public function show(MedicineRoute $medicineRoute): MedicineRouteResource
    {
        return MedicineRouteResource::make($medicineRoute);
    }

    public function store(SaveMedicineRouteRequest $request, SaveMedicineRoute $save): JsonResponse
    {
        $route = $save->handle($request->toColumns());

        return MedicineRouteResource::make($route)->response()->setStatusCode(201);
    }

    public function update(
        SaveMedicineRouteRequest $request,
        MedicineRoute $medicineRoute,
        SaveMedicineRoute $save,
    ): MedicineRouteResource {
        return MedicineRouteResource::make($save->handle($request->toColumns(), $medicineRoute));
    }

    public function status(
        UpdateMedicineRouteStatusRequest $request,
        MedicineRoute $medicineRoute,
        SaveMedicineRoute $save,
    ): MedicineRouteResource {
        return MedicineRouteResource::make($save->handle([
            'status' => $request->boolean('is_active') ? 1 : 0,
        ], $medicineRoute));
    }

    public function destroy(MedicineRoute $medicineRoute, DeleteMedicineRoute $delete): Response
    {
        $delete->handle($medicineRoute);

        return response()->noContent();
    }
}
