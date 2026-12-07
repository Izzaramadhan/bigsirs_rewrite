<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Actions\MasterData\Bed\DeleteBed;
use App\Actions\MasterData\Bed\SaveBed;
use App\Enums\ActiveFlag;
use App\Http\Requests\MasterData\Bed\ListBedsRequest;
use App\Http\Requests\MasterData\Bed\SaveBedRequest;
use App\Http\Requests\MasterData\Bed\UpdateBedStatusRequest;
use App\Http\Resources\MasterData\BedResource;
use App\Models\MasterData\Bed;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

final class BedController
{
    /** @var array<int, string> */
    private const RELATIONS = [
        'room:id,id_bangsal,id_kelas,kode,nama,status',
        'room.ward:id,id_lantai,kode,nama,status',
        'room.ward.floor:id,id_gedung,nama,status',
        'room.ward.floor.building:id,nama,status',
        'room.roomClass:id,kode,nama,status',
    ];

    public function index(ListBedsRequest $request): AnonymousResourceCollection
    {
        return BedResource::collection($request->paginate(Bed::query()->with(self::RELATIONS)));
    }

    public function show(Bed $bed): BedResource
    {
        return BedResource::make($bed->load(self::RELATIONS));
    }

    public function store(SaveBedRequest $request, SaveBed $save): JsonResponse
    {
        $bed = $save->handle($request->toColumns());

        return BedResource::make($bed->load(self::RELATIONS))->response()->setStatusCode(201);
    }

    public function update(
        SaveBedRequest $request,
        Bed $bed,
        SaveBed $save,
    ): BedResource {
        return BedResource::make($save->handle($request->toColumns(), $bed)->load(self::RELATIONS));
    }

    public function status(
        UpdateBedStatusRequest $request,
        Bed $bed,
        SaveBed $save,
    ): BedResource {
        return BedResource::make($save->handle([
            'status' => $request->boolean('is_active') ? ActiveFlag::Active : ActiveFlag::Inactive,
        ], $bed)->load(self::RELATIONS));
    }

    public function destroy(Bed $bed, DeleteBed $delete): Response
    {
        $delete->handle($bed);

        return response()->noContent();
    }
}
