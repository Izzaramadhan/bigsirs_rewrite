<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Http\Requests\MasterData\Village\ListVillageOptionsRequest;
use App\Http\Resources\LookupCollection;
use App\Http\Resources\MasterData\VillageOptionResource;
use App\Models\MasterData\Village;
use Illuminate\Http\JsonResponse;

final class VillageOptionsController
{
    public function __invoke(ListVillageOptionsRequest $request): JsonResponse
    {
        $query = Village::query()
            ->with(['district:id,id_kabupaten,nama', 'district.regency:id,nama'])
            ->where('status', 1)
            ->select(['id', 'kode_kelurahan', 'id_kecamatan', 'nama']);

        return LookupCollection::response($request->paginate($query), VillageOptionResource::class, $request, compact: true);
    }
}
