<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Actions\MasterData\Polyclinic\CreatePolyclinic;
use App\Actions\MasterData\Polyclinic\DeletePolyclinic;
use App\Actions\MasterData\Polyclinic\UpdatePolyclinic;
use App\Enums\ActiveFlag;
use App\Enums\PolyclinicServiceType;
use App\Http\Requests\MasterData\Polyclinic\ListPolyclinicsRequest;
use App\Http\Requests\MasterData\Polyclinic\StorePolyclinicRequest;
use App\Http\Requests\MasterData\Polyclinic\UpdatePolyclinicRequest;
use App\Http\Requests\MasterData\Polyclinic\UpdatePolyclinicStatusRequest;
use App\Http\Resources\MasterData\PolyclinicResource;
use App\Models\MasterData\Polyclinic;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

final class PolyclinicController
{
    private const RELATIONS = ['warehouse:id,kode,nama'];

    public function index(ListPolyclinicsRequest $request): AnonymousResourceCollection
    {
        return PolyclinicResource::collection($request->paginate(Polyclinic::query()->with(self::RELATIONS)));
    }

    public function serviceTypes(): JsonResponse
    {
        return response()->json([
            'data' => array_map(static fn (PolyclinicServiceType $type): array => [
                'value' => $type->value,
                'label' => $type->label(),
            ], PolyclinicServiceType::cases()),
        ]);
    }

    public function show(Polyclinic $polyclinic): PolyclinicResource
    {
        return PolyclinicResource::make($polyclinic->load(self::RELATIONS));
    }

    public function store(StorePolyclinicRequest $request, CreatePolyclinic $create): JsonResponse
    {
        $polyclinic = $create->handle($request->toColumns());

        return PolyclinicResource::make($polyclinic->load(self::RELATIONS))->response()->setStatusCode(201);
    }

    public function update(UpdatePolyclinicRequest $request, Polyclinic $polyclinic, UpdatePolyclinic $update): PolyclinicResource
    {
        return PolyclinicResource::make($update->handle($polyclinic, $request->toColumns())->load(self::RELATIONS));
    }

    public function status(UpdatePolyclinicStatusRequest $request, Polyclinic $polyclinic, UpdatePolyclinic $update): PolyclinicResource
    {
        $status = $request->boolean('is_active') ? ActiveFlag::Active : ActiveFlag::Inactive;

        return PolyclinicResource::make($update->handle($polyclinic, ['status' => $status])->load(self::RELATIONS));
    }

    public function destroy(Polyclinic $polyclinic, DeletePolyclinic $delete): Response
    {
        $delete->handle($polyclinic);

        return response()->noContent();
    }
}
