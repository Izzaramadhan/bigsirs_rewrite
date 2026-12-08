<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Http\Requests\MasterData\Village\ListDistrictOptionsRequest;
use App\Http\Resources\LookupCollection;
use App\Http\Resources\MasterData\DistrictOptionResource;
use App\Models\MasterData\District;
use Illuminate\Http\JsonResponse;

final class DistrictOptionsController
{
    public function __invoke(ListDistrictOptionsRequest $request): JsonResponse
    {
        $query = District::query()->where('status', 1)
            ->select(['id', 'nama', 'kode_kecamatan', 'id_kabupaten']);

        return LookupCollection::response($request->paginate($query), DistrictOptionResource::class, $request, compact: true);
    }
}
