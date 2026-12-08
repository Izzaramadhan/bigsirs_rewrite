<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Http\Requests\MasterData\Icd9Cm\ListIcd9CmOptionsRequest;
use App\Http\Resources\LookupCollection;
use App\Http\Resources\MasterData\Icd9CmOptionResource;
use App\Models\MasterData\Icd9Cm;
use Illuminate\Http\JsonResponse;

final class Icd9CmOptionsController
{
    public function __invoke(ListIcd9CmOptionsRequest $request): JsonResponse
    {
        $query = Icd9Cm::query()
            ->select(['id', 'kode', 'nama', 'kode_inacbg', 'status']);

        return LookupCollection::response($request->paginate($query), Icd9CmOptionResource::class, $request);
    }
}
