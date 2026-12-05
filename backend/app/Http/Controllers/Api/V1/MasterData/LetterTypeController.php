<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Actions\MasterData\LetterType\DeleteLetterType;
use App\Actions\MasterData\LetterType\SaveLetterType;
use App\Enums\ActiveFlag;
use App\Http\Requests\MasterData\LetterType\ListLetterTypesRequest;
use App\Http\Requests\MasterData\LetterType\SaveLetterTypeRequest;
use App\Http\Requests\MasterData\LetterType\UpdateLetterTypeStatusRequest;
use App\Http\Resources\MasterData\LetterTypeResource;
use App\Models\MasterData\LetterType;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

final class LetterTypeController
{
    public function index(ListLetterTypesRequest $request): AnonymousResourceCollection
    {
        return LetterTypeResource::collection($request->paginate(LetterType::query()));
    }

    public function show(LetterType $letterType): LetterTypeResource
    {
        return LetterTypeResource::make($letterType);
    }

    public function store(SaveLetterTypeRequest $request, SaveLetterType $save): JsonResponse
    {
        $letterType = $save->handle($request->toColumns());

        return LetterTypeResource::make($letterType)->response()->setStatusCode(201);
    }

    public function update(SaveLetterTypeRequest $request, LetterType $letterType, SaveLetterType $save): LetterTypeResource
    {
        return LetterTypeResource::make($save->handle($request->toColumns(), $letterType));
    }

    public function status(
        UpdateLetterTypeStatusRequest $request,
        LetterType $letterType,
        SaveLetterType $save,
    ): LetterTypeResource {
        $status = $request->boolean('is_active') ? ActiveFlag::Active : ActiveFlag::Inactive;

        return LetterTypeResource::make($save->handle([
            'nama' => $letterType->nama,
            'status' => $status,
        ], $letterType));
    }

    public function destroy(LetterType $letterType, DeleteLetterType $delete): Response
    {
        $delete->handle($letterType);

        return response()->noContent();
    }
}
