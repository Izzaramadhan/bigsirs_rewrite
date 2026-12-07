<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Actions\MasterData\MedicationSigna\DeleteMedicationSigna;
use App\Actions\MasterData\MedicationSigna\SaveMedicationSigna;
use App\Http\Requests\MasterData\MedicationSigna\ListMedicationSignasRequest;
use App\Http\Requests\MasterData\MedicationSigna\SaveMedicationSignaRequest;
use App\Http\Requests\MasterData\MedicationSigna\UpdateMedicationSignaStatusRequest;
use App\Http\Resources\MasterData\MedicationSignaResource;
use App\Models\MasterData\MedicationSigna;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

final class MedicationSignaController
{
    public function index(ListMedicationSignasRequest $request): AnonymousResourceCollection
    {
        return MedicationSignaResource::collection($request->paginate(MedicationSigna::query()));
    }

    public function show(MedicationSigna $medicationSigna): MedicationSignaResource
    {
        return MedicationSignaResource::make($medicationSigna);
    }

    public function store(SaveMedicationSignaRequest $request, SaveMedicationSigna $save): JsonResponse
    {
        $signa = $save->handle($request->toColumns());

        return MedicationSignaResource::make($signa)->response()->setStatusCode(201);
    }

    public function update(
        SaveMedicationSignaRequest $request,
        MedicationSigna $medicationSigna,
        SaveMedicationSigna $save,
    ): MedicationSignaResource {
        return MedicationSignaResource::make($save->handle($request->toColumns(), $medicationSigna));
    }

    public function status(
        UpdateMedicationSignaStatusRequest $request,
        MedicationSigna $medicationSigna,
        SaveMedicationSigna $save,
    ): MedicationSignaResource {
        return MedicationSignaResource::make($save->handle([
            'status' => $request->boolean('is_active') ? 1 : 0,
        ], $medicationSigna));
    }

    public function destroy(MedicationSigna $medicationSigna, DeleteMedicationSigna $delete): Response
    {
        $delete->handle($medicationSigna);

        return response()->noContent();
    }
}
