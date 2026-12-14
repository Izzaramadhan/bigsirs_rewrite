<?php

namespace App\Http\Controllers\Api\V1\Registration;

use App\Actions\Registration\GetPatientDetail;
use App\Actions\Registration\ListPatients;
use App\Actions\Registration\SavePatient;
use App\Actions\Registration\SearchPatients;
use App\Http\Requests\Registration\ListPatientsRequest;
use App\Http\Requests\Registration\SavePatientRequest;
use App\Http\Requests\Registration\SearchPatientsRequest;
use App\Http\Resources\Registration\PatientDetailResource;
use App\Http\Resources\Registration\PatientResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class PatientController
{
    public function index(ListPatientsRequest $request, ListPatients $list): AnonymousResourceCollection
    {
        return PatientResource::collection($list->handle($request));
    }

    public function search(SearchPatientsRequest $request, SearchPatients $search): AnonymousResourceCollection
    {
        return PatientResource::collection($search->handle($request->validated()));
    }

    public function show(int $patient, GetPatientDetail $getDetail): PatientDetailResource
    {
        return PatientDetailResource::make($getDetail->handle($patient));
    }

    public function store(SavePatientRequest $request, SavePatient $save): JsonResponse
    {
        $patient = $save->handle($request->toPersonColumns(), $request->toPatientColumns());

        return PatientDetailResource::make($patient)
            ->response()
            ->setStatusCode(201);
    }

    public function update(int $patient, SavePatientRequest $request, SavePatient $save): PatientDetailResource
    {
        return PatientDetailResource::make(
            $save->update($patient, $request->toPersonColumns(), $request->toPatientColumns()),
        );
    }
}
