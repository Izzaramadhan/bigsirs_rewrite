<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Actions\MasterData\RadiologyItem\DeleteRadiologyItem;
use App\Actions\MasterData\RadiologyItem\SaveRadiologyItem;
use App\Http\Requests\MasterData\RadiologyItem\ListRadiologyItemsRequest;
use App\Http\Requests\MasterData\RadiologyItem\SaveRadiologyItemRequest;
use App\Http\Requests\MasterData\RadiologyItem\UpdateRadiologyItemStatusRequest;
use App\Http\Resources\MasterData\RadiologyItemResource;
use App\Models\MasterData\RadiologyItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

final class RadiologyItemController
{
    private const RELATION = 'group:id,nama,status';

    public function index(ListRadiologyItemsRequest $request): AnonymousResourceCollection
    {
        return RadiologyItemResource::collection($request->paginate(RadiologyItem::query()->with(self::RELATION)));
    }

    public function show(RadiologyItem $radiologyItem): RadiologyItemResource
    {
        return RadiologyItemResource::make($radiologyItem->load(self::RELATION));
    }

    public function store(SaveRadiologyItemRequest $request, SaveRadiologyItem $save): JsonResponse
    {
        $item = $save->handle($request->toColumns())->load(self::RELATION);

        return RadiologyItemResource::make($item)->response()->setStatusCode(201);
    }

    public function update(
        SaveRadiologyItemRequest $request,
        RadiologyItem $radiologyItem,
        SaveRadiologyItem $save,
    ): RadiologyItemResource {
        return RadiologyItemResource::make($save->handle($request->toColumns(), $radiologyItem)->load(self::RELATION));
    }

    public function status(
        UpdateRadiologyItemStatusRequest $request,
        RadiologyItem $radiologyItem,
        SaveRadiologyItem $save,
    ): RadiologyItemResource {
        return RadiologyItemResource::make($save->handle([
            'status' => $request->boolean('is_active') ? 1 : 0,
        ], $radiologyItem)->load(self::RELATION));
    }

    public function destroy(RadiologyItem $radiologyItem, DeleteRadiologyItem $delete): Response
    {
        $delete->handle($radiologyItem);

        return response()->noContent();
    }
}
