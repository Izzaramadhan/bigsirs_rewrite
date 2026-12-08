<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Http\Requests\MasterData\TariffType\ListTariffTypeOptionsRequest;
use App\Http\Resources\LookupCollection;
use App\Http\Resources\MasterData\TariffTypeResource;
use App\Models\MasterData\TariffType;
use Illuminate\Http\JsonResponse;

final class TariffTypeOptionsController
{
    public function __invoke(ListTariffTypeOptionsRequest $request): JsonResponse
    {
        $query = TariffType::query()
            ->with('components.component:id,kode,nama,status')
            ->select(['id', 'kode', 'nama', 'deskripsi', 'status', 'created_at', 'updated_at']);

        return LookupCollection::response($request->paginate($query), TariffTypeResource::class, $request);
    }
}
