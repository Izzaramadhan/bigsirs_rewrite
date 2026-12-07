<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Actions\MasterData\Supplier\DeleteSupplier;
use App\Actions\MasterData\Supplier\SaveSupplier;
use App\Http\Requests\MasterData\Supplier\ListSuppliersRequest;
use App\Http\Requests\MasterData\Supplier\SaveSupplierRequest;
use App\Http\Requests\MasterData\Supplier\UpdateSupplierStatusRequest;
use App\Http\Resources\MasterData\SupplierResource;
use App\Models\MasterData\Supplier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

final class SupplierController
{
    public function index(ListSuppliersRequest $request): AnonymousResourceCollection
    {
        return SupplierResource::collection($request->paginate(Supplier::query()));
    }

    public function show(Supplier $supplier): SupplierResource
    {
        return SupplierResource::make($supplier);
    }

    public function store(SaveSupplierRequest $request, SaveSupplier $save): JsonResponse
    {
        $supplier = $save->handle($request->toColumns());

        return SupplierResource::make($supplier)->response()->setStatusCode(201);
    }

    public function update(
        SaveSupplierRequest $request,
        Supplier $supplier,
        SaveSupplier $save,
    ): SupplierResource {
        return SupplierResource::make($save->handle($request->toColumns(), $supplier));
    }

    public function status(
        UpdateSupplierStatusRequest $request,
        Supplier $supplier,
        SaveSupplier $save,
    ): SupplierResource {
        return SupplierResource::make($save->handle([
            'status' => $request->boolean('is_active') ? 1 : 0,
        ], $supplier));
    }

    public function destroy(Supplier $supplier, DeleteSupplier $delete): Response
    {
        $delete->handle($supplier);

        return response()->noContent();
    }
}
