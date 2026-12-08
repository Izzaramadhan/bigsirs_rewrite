<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Http\Requests\LookupRequest;
use App\Http\Requests\MasterData\Guarantor\ListGuarantorOptionsRequest;
use App\Http\Resources\MasterData\GuarantorOptionResource;
use App\Models\MasterData\Guarantor;
use Illuminate\Http\JsonResponse;

final class GuarantorOptionsController
{
    public function __invoke(ListGuarantorOptionsRequest $request): JsonResponse
    {
        $query = Guarantor::query()
            ->where('status', 1);

        return response()->json(['data' => GuarantorOptionResource::collection($request->apply($query)->limit(LookupRequest::MAX_PER_PAGE)->get(['id', 'jenis_asuransi', 'kode', 'pemerintah', 'id_inacbg', 'type']))->resolve($request)]);
    }
}
