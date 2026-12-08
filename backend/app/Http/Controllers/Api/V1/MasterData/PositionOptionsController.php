<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Http\Requests\MasterData\Position\ListPositionOptionsRequest;
use App\Http\Resources\LookupCollection;
use App\Http\Resources\MasterData\PositionOptionResource;
use App\Models\MasterData\Position;
use Illuminate\Http\JsonResponse;

final class PositionOptionsController
{
    public function __invoke(ListPositionOptionsRequest $request): JsonResponse
    {
        $query = Position::query()
            ->select(['id', 'kode', 'jabatan', 'deskripsi', 'status']);

        return LookupCollection::response($request->paginate($query), PositionOptionResource::class, $request);
    }
}
