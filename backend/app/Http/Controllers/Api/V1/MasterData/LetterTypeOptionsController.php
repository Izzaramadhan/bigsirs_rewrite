<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Enums\ActiveFlag;
use App\Http\Requests\LookupRequest;
use App\Http\Requests\MasterData\LetterType\ListLetterTypeOptionsRequest;
use App\Http\Resources\MasterData\LetterTypeOptionResource;
use App\Models\MasterData\LetterType;
use Illuminate\Http\JsonResponse;

final class LetterTypeOptionsController
{
    public function __invoke(ListLetterTypeOptionsRequest $request): JsonResponse
    {
        $query = LetterType::query()
            ->where('status', ActiveFlag::Active);

        return response()->json(['data' => LetterTypeOptionResource::collection($request->apply($query)->limit(LookupRequest::MAX_PER_PAGE)->get(['id', 'nama', 'deskripsi', 'resource']))->resolve($request)]);
    }
}
