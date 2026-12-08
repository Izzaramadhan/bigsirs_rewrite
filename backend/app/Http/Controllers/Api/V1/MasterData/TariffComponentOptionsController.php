<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Http\Requests\MasterData\TariffComponent\ListTariffComponentOptionsRequest;
use App\Http\Resources\LookupCollection;
use App\Http\Resources\MasterData\TariffComponentOptionResource;
use App\Models\MasterData\TariffComponent;
use Illuminate\Http\JsonResponse;

final class TariffComponentOptionsController
{
    public function __invoke(ListTariffComponentOptionsRequest $request): JsonResponse
    {
        $query = TariffComponent::query()
            ->select(['id', 'kode', 'nama', 'deskripsi', 'status']);

        return LookupCollection::response($request->paginate($query), TariffComponentOptionResource::class, $request);
    }
}
