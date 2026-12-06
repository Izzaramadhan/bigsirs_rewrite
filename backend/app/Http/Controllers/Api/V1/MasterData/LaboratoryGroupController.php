<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Actions\MasterData\LaboratoryGroup\DeleteLaboratoryGroup;
use App\Actions\MasterData\LaboratoryGroup\SaveLaboratoryGroup;
use App\Http\Requests\MasterData\LaboratoryGroup\ListLaboratoryGroupsRequest;
use App\Http\Requests\MasterData\LaboratoryGroup\SaveLaboratoryGroupRequest;
use App\Http\Requests\MasterData\LaboratoryGroup\UpdateLaboratoryGroupStatusRequest;
use App\Http\Resources\MasterData\LaboratoryGroupResource;
use App\Models\MasterData\LaboratoryGroup;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

final class LaboratoryGroupController
{
    private const RELATIONS = [
        'category:id,nama,tipe,loinc_code,loinc_url,snomed_code,snomed_url,status',
        'items:id,nama,standar_normal,satuan,status',
    ];

    public function index(ListLaboratoryGroupsRequest $request): AnonymousResourceCollection
    {
        return LaboratoryGroupResource::collection(
            $request->paginate(LaboratoryGroup::query()->with(self::RELATIONS)),
        );
    }

    public function show(LaboratoryGroup $laboratoryGroup): LaboratoryGroupResource
    {
        return LaboratoryGroupResource::make($laboratoryGroup->load(self::RELATIONS));
    }

    public function store(SaveLaboratoryGroupRequest $request, SaveLaboratoryGroup $save): JsonResponse
    {
        $group = $save->handle($request->toColumns(), $request->toItemIds());

        return LaboratoryGroupResource::make($group->load(self::RELATIONS))
            ->response()
            ->setStatusCode(201);
    }

    public function update(
        SaveLaboratoryGroupRequest $request,
        LaboratoryGroup $laboratoryGroup,
        SaveLaboratoryGroup $save,
    ): LaboratoryGroupResource {
        return LaboratoryGroupResource::make(
            $save->handle($request->toColumns(), $request->toItemIds(), $laboratoryGroup)->load(self::RELATIONS),
        );
    }

    public function status(
        UpdateLaboratoryGroupStatusRequest $request,
        LaboratoryGroup $laboratoryGroup,
        SaveLaboratoryGroup $save,
    ): LaboratoryGroupResource {
        return LaboratoryGroupResource::make(
            $save->handle([
                'status' => $request->boolean('is_active') ? '1' : '0',
            ], null, $laboratoryGroup)->load(self::RELATIONS),
        );
    }

    public function destroy(LaboratoryGroup $laboratoryGroup, DeleteLaboratoryGroup $delete): Response
    {
        $delete->handle($laboratoryGroup);

        return response()->noContent();
    }
}
