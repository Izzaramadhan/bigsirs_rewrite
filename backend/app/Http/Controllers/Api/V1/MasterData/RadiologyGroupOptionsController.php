<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Http\Requests\MasterData\RadiologyGroup\ListRadiologyGroupOptionsRequest;
use App\Http\Resources\LookupCollection;
use App\Http\Resources\MasterData\RadiologyGroupOptionResource;
use App\Models\MasterData\RadiologyGroup;
use Illuminate\Http\JsonResponse;

final class RadiologyGroupOptionsController
{
    public function __invoke(ListRadiologyGroupOptionsRequest $request): JsonResponse
    {
        $query = RadiologyGroup::query()
            ->with([
                'category:id,nama,status',
                'type:id,nama,status',
            ])
            ->select([
                'id',
                'id_kategori_rad',
                'id_tipe_rad',
                'id_ref_jenis_kegiatan',
                'nama',
                'harga',
                'harga_interpretasi',
                'status',
            ]);

        return LookupCollection::response($request->paginate($query), RadiologyGroupOptionResource::class, $request);
    }
}
