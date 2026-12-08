<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Http\Requests\MasterData\FollowUpHandling\ListFollowUpHandlingOptionsRequest;
use App\Http\Resources\LookupCollection;
use App\Http\Resources\MasterData\FollowUpHandlingOptionResource;
use App\Models\MasterData\FollowUpHandling;
use Illuminate\Http\JsonResponse;

final class FollowUpHandlingOptionsController
{
    public function __invoke(ListFollowUpHandlingOptionsRequest $request): JsonResponse
    {
        $query = FollowUpHandling::query()
            ->select(['id', 'nama', 'kode_inacbg', 'status']);

        return LookupCollection::response($request->paginate($query), FollowUpHandlingOptionResource::class, $request);
    }
}
