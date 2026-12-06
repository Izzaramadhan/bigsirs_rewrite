<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Actions\MasterData\LaboratoryItem\DeleteLaboratoryItem;
use App\Actions\MasterData\LaboratoryItem\SaveLaboratoryItem;
use App\Http\Requests\MasterData\LaboratoryItem\ListLaboratoryItemsRequest;
use App\Http\Requests\MasterData\LaboratoryItem\SaveLaboratoryItemRequest;
use App\Http\Requests\MasterData\LaboratoryItem\UpdateLaboratoryItemStatusRequest;
use App\Http\Resources\MasterData\LaboratoryItemResource;
use App\Models\MasterData\LaboratoryItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

final class LaboratoryItemController
{
    public function index(ListLaboratoryItemsRequest $request): AnonymousResourceCollection
    {
        return LaboratoryItemResource::collection($request->paginate(LaboratoryItem::query()));
    }

    public function show(LaboratoryItem $laboratoryItem): LaboratoryItemResource
    {
        return LaboratoryItemResource::make($laboratoryItem);
    }

    public function store(SaveLaboratoryItemRequest $request, SaveLaboratoryItem $save): JsonResponse
    {
        $item = $save->handle($request->toColumns());

        return LaboratoryItemResource::make($item)->response()->setStatusCode(201);
    }

    public function update(
        SaveLaboratoryItemRequest $request,
        LaboratoryItem $laboratoryItem,
        SaveLaboratoryItem $save,
    ): LaboratoryItemResource {
        return LaboratoryItemResource::make($save->handle($request->toColumns(), $laboratoryItem));
    }

    public function status(
        UpdateLaboratoryItemStatusRequest $request,
        LaboratoryItem $laboratoryItem,
        SaveLaboratoryItem $save,
    ): LaboratoryItemResource {
        return LaboratoryItemResource::make($save->handle([
            'status' => $request->boolean('is_active') ? '1' : '0',
        ], $laboratoryItem));
    }

    public function destroy(LaboratoryItem $laboratoryItem, DeleteLaboratoryItem $delete): Response
    {
        $delete->handle($laboratoryItem);

        return response()->noContent();
    }
}
