<?php

namespace App\Http\Controllers\Api\V1\Examination;

use App\Actions\Examination\DeletePatientDiagnosis;
use App\Actions\Examination\DeletePatientIcd9;
use App\Actions\Examination\SavePatientDiagnosis;
use App\Actions\Examination\SavePatientIcd9;
use App\Actions\Examination\VisitFinder;
use App\Http\Requests\Examination\SavePatientDiagnosisRequest;
use App\Http\Requests\Examination\SavePatientIcd9Request;
use App\Http\Resources\Examination\PatientDiagnosisResource;
use App\Http\Resources\Examination\PatientIcd9Resource;
use App\Models\Examination\Odontogram;
use Illuminate\Http\JsonResponse;

final class ExaminationDiagnosisController
{
    public function index(int $visit, VisitFinder $finder): JsonResponse
    {
        $visitRecord = $finder->findOrFail($visit, [
            'diagnoses.icd10:id,code,nama,status',
            'diagnoses.odontogram:id,id_visit,no_gigi,kategori_gigi,status',
            'icd9Procedures.icd9:id,kode,nama,status',
            'icd9Procedures.odontogram:id,id_visit,no_gigi,kategori_gigi,status',
            'odontograms:id,id_visit,no_gigi,kategori_gigi,asesmen,status',
        ]);

        return response()->json([
            'data' => [
                'visit_id' => $visitRecord->id,
                'diagnoses' => PatientDiagnosisResource::collection($visitRecord->diagnoses),
                'icd9_procedures' => PatientIcd9Resource::collection($visitRecord->icd9Procedures),
                'odontograms' => $visitRecord->odontograms->map(static fn (Odontogram $odo): array => [
                    'id' => $odo->id,
                    'no_gigi' => $odo->no_gigi,
                    'kategori_gigi' => $odo->kategori_gigi,
                    'asesmen' => $odo->asesmen,
                ])->values(),
            ],
        ]);
    }

    public function storeIcd10(SavePatientDiagnosisRequest $request, int $visit, SavePatientDiagnosis $save): JsonResponse
    {
        $saved = $save->handle($visit, $request->toColumns());

        return response()->json([
            'message' => 'Diagnosis ICD-10 berhasil ditambahkan.',
            'data' => PatientDiagnosisResource::make($saved),
        ], 201);
    }

    public function updateIcd10(SavePatientDiagnosisRequest $request, int $visit, int $diagnosis, SavePatientDiagnosis $save): JsonResponse
    {
        $saved = $save->handle($visit, $request->toColumns(), $diagnosis);

        return response()->json([
            'message' => 'Diagnosis ICD-10 berhasil diperbarui.',
            'data' => PatientDiagnosisResource::make($saved),
        ]);
    }

    public function destroyIcd10(int $visit, int $diagnosis, DeletePatientDiagnosis $delete): JsonResponse
    {
        $delete->handle($visit, $diagnosis);

        return response()->json([
            'message' => 'Diagnosis ICD-10 berhasil dihapus.',
        ]);
    }

    public function storeIcd9(SavePatientIcd9Request $request, int $visit, SavePatientIcd9 $save): JsonResponse
    {
        $saved = $save->handle($visit, $request->toColumns());

        return response()->json([
            'message' => 'Prosedur ICD-9 berhasil ditambahkan.',
            'data' => PatientIcd9Resource::make($saved),
        ], 201);
    }

    public function updateIcd9(SavePatientIcd9Request $request, int $visit, int $icd9, SavePatientIcd9 $save): JsonResponse
    {
        $saved = $save->handle($visit, $request->toColumns(), $icd9);

        return response()->json([
            'message' => 'Prosedur ICD-9 berhasil diperbarui.',
            'data' => PatientIcd9Resource::make($saved),
        ]);
    }

    public function destroyIcd9(int $visit, int $icd9, DeletePatientIcd9 $delete): JsonResponse
    {
        $delete->handle($visit, $icd9);

        return response()->json([
            'message' => 'Prosedur ICD-9 berhasil dihapus.',
        ]);
    }
}
