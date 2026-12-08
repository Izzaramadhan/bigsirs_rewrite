<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Enums\ActiveFlag;
use App\Http\Requests\LookupRequest;
use App\Http\Requests\MasterData\Education\ListEducationOptionsRequest;
use App\Http\Resources\MasterData\EducationOptionResource;
use App\Models\MasterData\Education;
use Illuminate\Http\JsonResponse;

final class EducationOptionsController
{
    public function __invoke(ListEducationOptionsRequest $request): JsonResponse
    {
        $query = Education::query()
            ->where('status', ActiveFlag::Active);

        return response()->json(['data' => EducationOptionResource::collection($request->apply($query)->limit(LookupRequest::MAX_PER_PAGE)->get(['id', 'pendidikan']))->resolve($request)]);
    }
}
