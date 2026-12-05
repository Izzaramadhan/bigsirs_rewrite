<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Actions\MasterData\ProcedurePackage\DeleteProcedurePackage;
use App\Actions\MasterData\ProcedurePackage\SaveProcedurePackage;
use App\Enums\ActiveFlag;
use App\Http\Requests\MasterData\ProcedurePackage\ListProcedurePackagesRequest;
use App\Http\Requests\MasterData\ProcedurePackage\SaveProcedurePackageRequest;
use App\Http\Requests\MasterData\ProcedurePackage\UpdateProcedurePackageStatusRequest;
use App\Http\Resources\MasterData\ProcedurePackageResource;
use App\Models\MasterData\ProcedurePackage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

final class ProcedurePackageController
{
    public function index(ListProcedurePackagesRequest $request): AnonymousResourceCollection
    {
        return ProcedurePackageResource::collection(
            $request->paginate(ProcedurePackage::query()->with(SaveProcedurePackage::LIST_RELATIONS))
        );
    }

    public function show(ProcedurePackage $procedurePackage): ProcedurePackageResource
    {
        return ProcedurePackageResource::make($procedurePackage->load(SaveProcedurePackage::DETAIL_RELATIONS));
    }

    public function store(SaveProcedurePackageRequest $request, SaveProcedurePackage $save): JsonResponse
    {
        $package = $save->handle($request->toColumns(), $request->itemInputs());

        return ProcedurePackageResource::make($package)->response()->setStatusCode(201);
    }

    public function update(
        SaveProcedurePackageRequest $request,
        ProcedurePackage $procedurePackage,
        SaveProcedurePackage $save,
    ): ProcedurePackageResource {
        return ProcedurePackageResource::make(
            $save->handle($request->toColumns(), $request->itemInputs(), $procedurePackage)
        );
    }

    public function status(
        UpdateProcedurePackageStatusRequest $request,
        ProcedurePackage $procedurePackage,
        SaveProcedurePackage $save,
    ): ProcedurePackageResource {
        return ProcedurePackageResource::make($save->handle([
            'status' => $request->boolean('is_active') ? ActiveFlag::Active : ActiveFlag::Inactive,
        ], null, $procedurePackage));
    }

    public function destroy(ProcedurePackage $procedurePackage, DeleteProcedurePackage $delete): Response
    {
        $delete->handle($procedurePackage);

        return response()->noContent();
    }
}
