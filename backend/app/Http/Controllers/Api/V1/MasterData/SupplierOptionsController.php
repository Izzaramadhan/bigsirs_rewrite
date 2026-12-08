<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Http\Requests\MasterData\Supplier\ListSupplierOptionsRequest;
use App\Http\Resources\LookupCollection;
use App\Http\Resources\MasterData\SupplierOptionResource;
use App\Models\MasterData\Supplier;
use Illuminate\Http\JsonResponse;

final class SupplierOptionsController
{
    public function __invoke(ListSupplierOptionsRequest $request): JsonResponse
    {
        $query = Supplier::query()
            ->select(['id', 'nama', 'telp', 'alamat', 'status']);

        return LookupCollection::response($request->paginate($query), SupplierOptionResource::class, $request);
    }
}
