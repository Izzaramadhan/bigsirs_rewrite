<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Http\Requests\MasterData\Medicine\ListMedicineOptionsRequest;
use App\Http\Resources\LookupCollection;
use App\Http\Resources\MasterData\MedicineOptionResource;
use App\Models\MasterData\Medicine;
use Illuminate\Http\JsonResponse;

final class MedicineOptionsController
{
    public function __invoke(ListMedicineOptionsRequest $request): JsonResponse
    {
        $query = Medicine::query()
            ->select(['id', 'kode', 'nama', 'id_satuan_obat', 'harga_jual', 'status'])
            ->with(['unit:id,nama']);

        return LookupCollection::response($request->paginate($query), MedicineOptionResource::class, $request);
    }
}
