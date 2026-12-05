<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Actions\MasterData\MedicalProcedure\DeleteMedicalProcedure;
use App\Actions\MasterData\MedicalProcedure\ExportMedicalProcedures;
use App\Actions\MasterData\MedicalProcedure\SaveMedicalProcedure;
use App\Http\Requests\MasterData\MedicalProcedure\ListMedicalProceduresRequest;
use App\Http\Requests\MasterData\MedicalProcedure\SaveMedicalProcedureRequest;
use App\Http\Requests\MasterData\MedicalProcedure\UpdateMedicalProcedureStatusRequest;
use App\Http\Resources\MasterData\MedicalProcedureResource;
use App\Models\MasterData\MedicalProcedure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class MedicalProcedureController
{
    public function index(ListMedicalProceduresRequest $request): AnonymousResourceCollection
    {
        return MedicalProcedureResource::collection(
            $request->paginate(MedicalProcedure::query()->with(SaveMedicalProcedure::RESOURCE_RELATIONS))
        );
    }

    public function export(ListMedicalProceduresRequest $request, ExportMedicalProcedures $export): JsonResponse|StreamedResponse
    {
        return $export->handle($request);
    }

    public function show(MedicalProcedure $procedure): MedicalProcedureResource
    {
        return MedicalProcedureResource::make($procedure->load(SaveMedicalProcedure::RESOURCE_RELATIONS));
    }

    public function store(SaveMedicalProcedureRequest $request, SaveMedicalProcedure $save): JsonResponse
    {
        $procedure = $save->handle(
            columns: $request->toColumns(),
            procedureCategoryId: $request->validated('procedure_category_id'),
            hasIcd9CmId: $request->hasIcd9CmId(),
            icd9CmId: $request->icd9CmId(),
            polyclinicIds: $request->polyclinicIds(),
            reportGroupIds: $request->reportGroupIds(),
            tariffs: $request->tariffInputs(),
        );

        return MedicalProcedureResource::make($procedure)->response()->setStatusCode(201);
    }

    public function update(
        SaveMedicalProcedureRequest $request,
        MedicalProcedure $procedure,
        SaveMedicalProcedure $save,
    ): MedicalProcedureResource {
        $columns = $request->toColumns();

        return MedicalProcedureResource::make($save->handle(
            columns: $columns,
            procedureCategoryId: $columns['id_kategori'] ?? null,
            hasIcd9CmId: $request->hasIcd9CmId(),
            icd9CmId: $request->icd9CmId(),
            polyclinicIds: $request->polyclinicIds(),
            reportGroupIds: $request->reportGroupIds(),
            tariffs: $request->tariffInputs(),
            procedure: $procedure,
        ));
    }

    public function status(
        UpdateMedicalProcedureStatusRequest $request,
        MedicalProcedure $procedure,
        SaveMedicalProcedure $save,
    ): MedicalProcedureResource {
        return MedicalProcedureResource::make($save->handle(
            columns: ['status' => $request->boolean('is_visible') ? '1' : '0'],
            procedure: $procedure,
        ));
    }

    public function destroy(MedicalProcedure $procedure, DeleteMedicalProcedure $delete): Response
    {
        $delete->handle($procedure);

        return response()->noContent();
    }
}
