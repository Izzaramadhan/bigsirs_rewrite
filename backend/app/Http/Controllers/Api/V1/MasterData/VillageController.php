<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Actions\MasterData\Village\DeleteVillage;
use App\Actions\MasterData\Village\SaveVillage;
use App\Http\Requests\MasterData\Village\ListVillagesRequest;
use App\Http\Requests\MasterData\Village\SaveVillageRequest;
use App\Http\Resources\MasterData\VillageResource;
use App\Models\MasterData\Village;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

final class VillageController
{
    /** @var array<int, string> */
    private const RELATIONS = ['district:id,id_kabupaten,nama', 'district.regency:id,nama'];

    public function index(ListVillagesRequest $request): AnonymousResourceCollection
    {
        return VillageResource::collection($request->paginate(Village::query()->with(self::RELATIONS)));
    }

    public function show(Village $village): VillageResource
    {
        return VillageResource::make($village->load(self::RELATIONS));
    }

    public function store(SaveVillageRequest $request, SaveVillage $save): JsonResponse
    {
        $village = $save->handle($request->toColumns());

        return VillageResource::make($village->load(self::RELATIONS))->response()->setStatusCode(201);
    }

    public function update(SaveVillageRequest $request, Village $village, SaveVillage $save): VillageResource
    {
        return VillageResource::make($save->handle($request->toColumns(), $village)->load(self::RELATIONS));
    }

    public function destroy(Village $village, DeleteVillage $delete): Response
    {
        $delete->handle($village);

        return response()->noContent();
    }
}
