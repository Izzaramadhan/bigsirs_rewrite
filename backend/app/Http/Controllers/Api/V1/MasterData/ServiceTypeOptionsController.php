<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Enums\ActiveFlag;
use App\Http\Requests\LookupRequest;
use App\Http\Requests\MasterData\ServiceType\ListServiceTypeOptionsRequest;
use App\Http\Resources\MasterData\ServiceTypeOptionResource;
use App\Models\MasterData\ServiceType;
use Illuminate\Http\JsonResponse;

final class ServiceTypeOptionsController
{
    public function __invoke(ListServiceTypeOptionsRequest $request): JsonResponse
    {
        $query = ServiceType::query()
            ->where('status', ActiveFlag::Active);

        return response()->json(['data' => ServiceTypeOptionResource::collection($request->apply($query)->limit(LookupRequest::MAX_PER_PAGE)->get(['id', 'nama', 'tipe']))->resolve($request)]);
    }
}
