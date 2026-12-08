<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Http\Requests\MasterData\Polyclinic\ListPolyclinicOptionsRequest;
use App\Http\Resources\LookupCollection;
use App\Http\Resources\MasterData\PolyclinicOptionResource;
use App\Models\MasterData\Polyclinic;
use Illuminate\Http\JsonResponse;

final class PolyclinicOptionsController
{
    public function __invoke(ListPolyclinicOptionsRequest $request): JsonResponse
    {
        $query = Polyclinic::query()
            ->select(['id', 'kode', 'nama', 'jenis', 'status']);

        return LookupCollection::response($request->paginate($query), PolyclinicOptionResource::class, $request);
    }
}
