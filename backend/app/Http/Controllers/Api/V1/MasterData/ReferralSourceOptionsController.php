<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Http\Requests\MasterData\ReferralSource\ListReferralSourceOptionsRequest;
use App\Http\Resources\LookupCollection;
use App\Http\Resources\MasterData\ReferralSourceOptionResource;
use App\Models\MasterData\ReferralSource;
use Illuminate\Http\JsonResponse;

final class ReferralSourceOptionsController
{
    public function __invoke(ListReferralSourceOptionsRequest $request): JsonResponse
    {
        $query = ReferralSource::query()
            ->select(['id', 'kode', 'nama', 'is_inacbg', 'status']);

        return LookupCollection::response($request->paginate($query), ReferralSourceOptionResource::class, $request);
    }
}
