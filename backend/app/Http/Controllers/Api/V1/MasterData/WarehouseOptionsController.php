<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Enums\ActiveFlag;
use App\Http\Requests\ListRequest;
use App\Http\Resources\MasterData\WarehouseResource;
use App\Models\MasterData\Warehouse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class WarehouseOptionsController
{
    public function __invoke(): AnonymousResourceCollection
    {
        $warehouses = Warehouse::query()
            ->where('status', ActiveFlag::Active)
            ->orderBy('nama')
            ->orderBy('id')
            ->limit(ListRequest::MAX_PER_PAGE)
            ->get(['id', 'kode', 'nama']);

        return WarehouseResource::collection($warehouses);
    }
}
