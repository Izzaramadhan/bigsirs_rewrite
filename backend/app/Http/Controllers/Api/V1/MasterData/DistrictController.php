<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Actions\MasterData\District\DeleteDistrict;
use App\Actions\MasterData\District\SaveDistrict;
use App\Http\Requests\MasterData\District\ListDistrictsRequest;
use App\Http\Requests\MasterData\District\SaveDistrictRequest;
use App\Http\Resources\MasterData\DistrictResource;
use App\Models\MasterData\District;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

final class DistrictController
{
    private const RELATION = 'regency:id,nama';

    public function index(ListDistrictsRequest $request): AnonymousResourceCollection
    {
        return DistrictResource::collection($request->paginate(District::query()->with(self::RELATION)));
    }

    public function show(District $district): DistrictResource
    {
        return DistrictResource::make($district->load(self::RELATION));
    }

    public function store(SaveDistrictRequest $request, SaveDistrict $save): JsonResponse
    {
        $district = $save->handle($request->toColumns());

        return DistrictResource::make($district->load(self::RELATION))->response()->setStatusCode(201);
    }

    public function update(SaveDistrictRequest $request, District $district, SaveDistrict $save): DistrictResource
    {
        return DistrictResource::make($save->handle($request->toColumns(), $district)->load(self::RELATION));
    }

    public function destroy(District $district, DeleteDistrict $delete): Response
    {
        $delete->handle($district);

        return response()->noContent();
    }
}
