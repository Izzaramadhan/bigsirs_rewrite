<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Http\Requests\MasterData\Doctor\ListSpecializationOptionsRequest;
use App\Http\Resources\LookupCollection;
use App\Http\Resources\MasterData\SpecializationOptionResource;
use App\Models\MasterData\Specialization;
use Illuminate\Http\JsonResponse;

final class SpecializationOptionsController
{
    public function __invoke(ListSpecializationOptionsRequest $request): JsonResponse
    {
        $query = Specialization::query()
            ->select(['id', 'kode', 'nama_spesialisasi', 'title', 'status']);

        return LookupCollection::response($request->paginate($query), SpecializationOptionResource::class, $request, compact: true);
    }
}
