<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Http\Requests\MasterData\MedicinePackage\ListMedicinePackageOptionsRequest;
use App\Http\Resources\LookupCollection;
use App\Http\Resources\MasterData\MedicinePackageOptionResource;
use App\Models\MasterData\MedicinePackage;
use Illuminate\Http\JsonResponse;

final class MedicinePackageOptionsController
{
    public function __invoke(ListMedicinePackageOptionsRequest $request): JsonResponse
    {
        $query = MedicinePackage::query()
            ->select(['id', 'nama', 'harga', 'jumlah', 'status']);

        return LookupCollection::response($request->paginate($query), MedicinePackageOptionResource::class, $request);
    }
}
