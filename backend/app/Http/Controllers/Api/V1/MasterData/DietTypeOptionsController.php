<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Enums\ActiveFlag;
use App\Http\Requests\LookupRequest;
use App\Http\Requests\MasterData\DietType\ListDietTypeOptionsRequest;
use App\Http\Resources\MasterData\DietTypeOptionResource;
use App\Models\MasterData\DietType;
use Illuminate\Http\JsonResponse;

final class DietTypeOptionsController
{
    public function __invoke(ListDietTypeOptionsRequest $request): JsonResponse
    {
        $query = DietType::query()
            ->where('status', ActiveFlag::Active);

        return response()->json(['data' => DietTypeOptionResource::collection($request->apply($query)->limit(LookupRequest::MAX_PER_PAGE)->get(['id', 'nama', 'deskripsi']))->resolve($request)]);
    }
}
