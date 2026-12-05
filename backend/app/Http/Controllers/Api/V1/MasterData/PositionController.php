<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Actions\MasterData\Position\DeletePosition;
use App\Actions\MasterData\Position\SavePosition;
use App\Enums\ActiveFlag;
use App\Http\Requests\MasterData\Position\ListPositionsRequest;
use App\Http\Requests\MasterData\Position\SavePositionRequest;
use App\Http\Requests\MasterData\Position\UpdatePositionStatusRequest;
use App\Http\Resources\MasterData\PositionResource;
use App\Models\MasterData\Position;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

final class PositionController
{
    public function index(ListPositionsRequest $request): AnonymousResourceCollection
    {
        return PositionResource::collection($request->paginate(Position::query()));
    }

    public function show(Position $position): PositionResource
    {
        return PositionResource::make($position);
    }

    public function store(SavePositionRequest $request, SavePosition $save): JsonResponse
    {
        $position = $save->handle($request->toColumns());

        return PositionResource::make($position)->response()->setStatusCode(201);
    }

    public function update(SavePositionRequest $request, Position $position, SavePosition $save): PositionResource
    {
        return PositionResource::make($save->handle($request->toColumns(), $position));
    }

    public function status(
        UpdatePositionStatusRequest $request,
        Position $position,
        SavePosition $save,
    ): PositionResource {
        $status = $request->boolean('is_active') ? ActiveFlag::Active : ActiveFlag::Inactive;

        return PositionResource::make($save->handle([
            'jabatan' => $position->jabatan,
            'status' => $status,
        ], $position));
    }

    public function destroy(Position $position, DeletePosition $delete): Response
    {
        $delete->handle($position);

        return response()->noContent();
    }
}
