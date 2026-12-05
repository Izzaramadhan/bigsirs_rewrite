<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Actions\MasterData\ProcedureUserMapping\DeleteProcedureUserMapping;
use App\Actions\MasterData\ProcedureUserMapping\SaveProcedureUserMapping;
use App\Http\Requests\MasterData\ProcedureUserMapping\ListProcedureUserMappingsRequest;
use App\Http\Requests\MasterData\ProcedureUserMapping\SaveProcedureUserMappingRequest;
use App\Http\Resources\MasterData\ProcedureUserMappingResource;
use App\Models\MasterData\MedicalProcedure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

final class ProcedureUserMappingController
{
    public function index(ListProcedureUserMappingsRequest $request): AnonymousResourceCollection
    {
        $query = MedicalProcedure::query()
            ->whereHas('userMappings')
            ->with(SaveProcedureUserMapping::RELATIONS);

        return ProcedureUserMappingResource::collection(
            $request->paginate($query)
        );
    }

    public function show(MedicalProcedure $procedure): ProcedureUserMappingResource
    {
        $procedure->load(SaveProcedureUserMapping::RELATIONS);

        if ($procedure->userMappings->isEmpty()) {
            abort(404);
        }

        return ProcedureUserMappingResource::make($procedure);
    }

    public function store(SaveProcedureUserMappingRequest $request, SaveProcedureUserMapping $save): JsonResponse
    {
        $mapped = $save->handle(
            procedureId: $request->procedureId(),
            employeeIds: $request->employeeIds(),
        );

        return ProcedureUserMappingResource::make($mapped)->response()->setStatusCode(201);
    }

    public function update(
        SaveProcedureUserMappingRequest $request,
        MedicalProcedure $procedure,
        SaveProcedureUserMapping $save,
    ): ProcedureUserMappingResource {
        return ProcedureUserMappingResource::make($save->handle(
            procedureId: $request->procedureId(),
            employeeIds: $request->employeeIds(),
            existingProcedure: $procedure,
        ));
    }

    public function destroy(MedicalProcedure $procedure, DeleteProcedureUserMapping $delete): Response
    {
        $delete->handle($procedure);

        return response()->noContent();
    }
}
