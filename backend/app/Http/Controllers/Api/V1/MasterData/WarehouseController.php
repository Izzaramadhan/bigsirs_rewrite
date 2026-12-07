<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Actions\MasterData\Warehouse\DeleteWarehouse;
use App\Actions\MasterData\Warehouse\SaveWarehouse;
use App\Enums\ActiveFlag;
use App\Http\Requests\MasterData\Warehouse\ListWarehousesRequest;
use App\Http\Requests\MasterData\Warehouse\SaveWarehouseRequest;
use App\Http\Requests\MasterData\Warehouse\UpdateWarehouseStatusRequest;
use App\Http\Resources\MasterData\WarehouseDetailResource;
use App\Models\MasterData\Warehouse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

final class WarehouseController
{
    public function index(ListWarehousesRequest $request): AnonymousResourceCollection
    {
        return WarehouseDetailResource::collection($request->paginate(Warehouse::query()));
    }

    public function show(Warehouse $warehouse): WarehouseDetailResource
    {
        return WarehouseDetailResource::make($warehouse);
    }

    public function store(SaveWarehouseRequest $request, SaveWarehouse $save): JsonResponse
    {
        $warehouse = $save->handle($request->toColumns());

        return WarehouseDetailResource::make($warehouse)->response()->setStatusCode(201);
    }

    public function update(
        SaveWarehouseRequest $request,
        Warehouse $warehouse,
        SaveWarehouse $save,
    ): WarehouseDetailResource {
        return WarehouseDetailResource::make($save->handle($request->toColumns(), $warehouse));
    }

    public function status(
        UpdateWarehouseStatusRequest $request,
        Warehouse $warehouse,
        SaveWarehouse $save,
    ): WarehouseDetailResource {
        return WarehouseDetailResource::make($save->handle([
            'status' => $request->boolean('is_active') ? ActiveFlag::Active : ActiveFlag::Inactive,
        ], $warehouse));
    }

    public function destroy(Warehouse $warehouse, DeleteWarehouse $delete): Response
    {
        $delete->handle($warehouse);

        return response()->noContent();
    }
}
