<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Enums\ActiveFlag;
use App\Http\Requests\LookupRequest;
use App\Http\Requests\MasterData\Occupation\ListOccupationOptionsRequest;
use App\Http\Resources\MasterData\OccupationOptionResource;
use App\Models\MasterData\Occupation;
use Illuminate\Http\JsonResponse;

final class OccupationOptionsController
{
    public function __invoke(ListOccupationOptionsRequest $request): JsonResponse
    {
        $query = Occupation::query()
            ->where('status', ActiveFlag::Active);

        return response()->json(['data' => OccupationOptionResource::collection($request->apply($query)->limit(LookupRequest::MAX_PER_PAGE)->get(['id', 'pekerjaan']))->resolve($request)]);
    }
}
