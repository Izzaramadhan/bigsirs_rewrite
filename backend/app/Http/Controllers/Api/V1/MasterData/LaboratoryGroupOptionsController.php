<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Http\Requests\MasterData\LaboratoryGroup\ListLaboratoryGroupOptionsRequest;
use App\Http\Resources\LookupCollection;
use App\Http\Resources\MasterData\LaboratoryGroupOptionResource;
use App\Models\MasterData\LaboratoryGroup;
use Illuminate\Http\JsonResponse;

final class LaboratoryGroupOptionsController
{
    public function __invoke(ListLaboratoryGroupOptionsRequest $request): JsonResponse
    {
        $query = LaboratoryGroup::query()
            ->with([
                'category:id,nama,status',
                'items:ref_item_lab.id,ref_item_lab.nama,ref_item_lab.satuan,ref_item_lab.status',
            ])
            ->select(['id', 'nama', 'id_kategori_lab', 'harga', 'diskon', 'harga_jaspel', 'status']);

        return LookupCollection::response($request->paginate($query), LaboratoryGroupOptionResource::class, $request);
    }
}
