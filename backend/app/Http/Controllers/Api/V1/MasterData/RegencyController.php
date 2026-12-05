<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Actions\MasterData\Regency\DeleteRegency;
use App\Actions\MasterData\Regency\SaveRegency;
use App\Http\Requests\MasterData\Regency\ListRegenciesRequest;
use App\Http\Requests\MasterData\Regency\SaveRegencyRequest;
use App\Http\Resources\MasterData\RegencyResource;
use App\Models\MasterData\Regency;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

final class RegencyController
{
    private const RELATION = 'province:id,nama';

    public function index(ListRegenciesRequest $request): AnonymousResourceCollection
    {
        return RegencyResource::collection($request->paginate(Regency::query()->with(self::RELATION)));
    }

    public function show(Regency $regency): RegencyResource
    {
        return RegencyResource::make($regency->load(self::RELATION));
    }

    public function store(SaveRegencyRequest $request, SaveRegency $save): JsonResponse
    {
        $regency = $save->handle($request->toColumns());

        return RegencyResource::make($regency->load(self::RELATION))->response()->setStatusCode(201);
    }

    public function update(SaveRegencyRequest $request, Regency $regency, SaveRegency $save): RegencyResource
    {
        return RegencyResource::make($save->handle($request->toColumns(), $regency)->load(self::RELATION));
    }

    public function destroy(Regency $regency, DeleteRegency $delete): Response
    {
        $delete->handle($regency);

        return response()->noContent();
    }
}
