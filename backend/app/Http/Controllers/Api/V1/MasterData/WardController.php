<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Actions\MasterData\Ward\DeleteWard;
use App\Actions\MasterData\Ward\SaveWard;
use App\Enums\ActiveFlag;
use App\Http\Requests\MasterData\Ward\ListWardsRequest;
use App\Http\Requests\MasterData\Ward\SaveWardRequest;
use App\Http\Requests\MasterData\Ward\UpdateWardStatusRequest;
use App\Http\Resources\MasterData\WardResource;
use App\Models\MasterData\Ward;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

final class WardController
{
    /** @var array<int, string> */
    private const RELATIONS = ['floor:id,id_gedung,nama,status', 'floor.building:id,nama,status'];

    public function index(ListWardsRequest $request): AnonymousResourceCollection
    {
        return WardResource::collection($request->paginate(Ward::query()->with(self::RELATIONS)));
    }

    public function show(Ward $ward): WardResource
    {
        return WardResource::make($ward->load(self::RELATIONS));
    }

    public function store(SaveWardRequest $request, SaveWard $save): JsonResponse
    {
        $ward = $save->handle($request->toColumns());

        return WardResource::make($ward->load(self::RELATIONS))->response()->setStatusCode(201);
    }

    public function update(
        SaveWardRequest $request,
        Ward $ward,
        SaveWard $save,
    ): WardResource {
        return WardResource::make($save->handle($request->toColumns(), $ward)->load(self::RELATIONS));
    }

    public function status(
        UpdateWardStatusRequest $request,
        Ward $ward,
        SaveWard $save,
    ): WardResource {
        return WardResource::make($save->handle([
            'status' => $request->boolean('is_active') ? ActiveFlag::Active : ActiveFlag::Inactive,
        ], $ward)->load(self::RELATIONS));
    }

    public function destroy(Ward $ward, DeleteWard $delete): Response
    {
        $delete->handle($ward);

        return response()->noContent();
    }
}
