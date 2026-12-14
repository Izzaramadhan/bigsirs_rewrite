<?php

namespace App\Http\Controllers\Api\V1\Examination;

use App\Actions\Examination\CallExaminationPatient;
use App\Actions\Examination\GetAllergy;
use App\Actions\Examination\GetExaminationDetail;
use App\Actions\Examination\ListExaminations;
use App\Actions\Examination\SaveAllergy;
use App\Actions\Examination\SaveAssessment;
use App\Actions\Examination\SaveClinicalAssessment;
use App\Actions\Examination\SaveVitals;
use App\Actions\Examination\UpdateExaminationStatus;
use App\Http\Requests\Examination\ListExaminationsRequest;
use App\Http\Requests\Examination\SaveAllergyRequest;
use App\Http\Requests\Examination\SaveAssessmentRequest;
use App\Http\Requests\Examination\SaveClinicalAssessmentRequest;
use App\Http\Requests\Examination\SaveVitalsRequest;
use App\Http\Requests\Examination\UpdateExaminationStatusRequest;
use App\Http\Resources\Examination\ExaminationDetailResource;
use App\Http\Resources\Examination\ExaminationResource;
use App\Models\Examination\MidwiferyAssessment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class ExaminationController
{
    public function index(ListExaminationsRequest $request, ListExaminations $list): AnonymousResourceCollection
    {
        return ExaminationResource::collection($list->handle($request));
    }

    public function show(int $visit, GetExaminationDetail $detail): ExaminationDetailResource
    {
        return ExaminationDetailResource::make($detail->handle($visit));
    }

    public function updateStatus(UpdateExaminationStatusRequest $request, int $visit, UpdateExaminationStatus $updateStatus): JsonResponse
    {
        $updated = $updateStatus->handle($visit, $request->mappedServiceStatus());

        return response()->json([
            'message' => 'Status pelayanan kunjungan berhasil diperbarui.',
            'data' => ExaminationResource::make($updated),
        ]);
    }

    public function call(int $visit, CallExaminationPatient $callPatient): JsonResponse
    {
        $updated = $callPatient->handle($visit);

        return response()->json([
            'message' => 'Status panggilan antrean pasien berhasil dicatat.',
            'data' => ExaminationResource::make($updated),
        ]);
    }

    public function saveAssessment(SaveAssessmentRequest $request, int $visit, SaveAssessment $saveAssessment): JsonResponse
    {
        $payloads = $request->toPayloads();
        $detail = $saveAssessment->handle(
            $visit,
            $payloads['has_vitals'],
            $payloads['vitals'],
            $payloads['clinical'],
        );

        return response()->json([
            'message' => 'Tanda-tanda vital dan asesmen klinis berhasil disimpan.',
            'data' => ExaminationDetailResource::make($detail),
        ]);
    }

    public function saveVitals(SaveVitalsRequest $request, int $visit, SaveVitals $saveVitals): JsonResponse
    {
        $vital = $saveVitals->handle($visit, $request->toColumns());

        return response()->json([
            'message' => 'Tanda-tanda vital berhasil disimpan.',
            'data' => [
                'id' => $vital->id,
                'visit_id' => $vital->id_visit,
                'systole' => $vital->sistole > 0 ? (string) (int) $vital->sistole : '',
                'diastole' => $vital->diastole > 0 ? (string) (int) $vital->diastole : '',
                'blood_pressure' => $vital->nilai_tensi ?? '',
                'heart_rate' => $vital->nadi > 0 ? (string) $vital->nadi : '',
                'respiratory_rate' => $vital->pernafasan > 0 ? (string) $vital->pernafasan : '',
                'temperature' => $vital->suhu > 0 ? (string) $vital->suhu : '',
                'spo2' => $vital->spo2 > 0 ? (string) $vital->spo2 : '',
                'weight' => $vital->berat_badan > 0 ? (string) $vital->berat_badan : '',
                'height' => $vital->tinggi_badan > 0 ? (string) $vital->tinggi_badan : '',
                'waist_circumference' => $vital->lingkar_pinggang !== null && $vital->lingkar_pinggang > 0 ? (string) $vital->lingkar_pinggang : '',
                'gcs' => $vital->skor_gcs !== null ? (string) $vital->skor_gcs : '',
                'imt' => $vital->imt,
                'blood_type' => $vital->gol_darah,
            ],
        ]);
    }

    public function saveClinical(SaveClinicalAssessmentRequest $request, int $visit, SaveClinicalAssessment $saveClinical): JsonResponse
    {
        $columns = $request->toColumns();
        $clinical = $saveClinical->handle($visit, $columns);

        $data = [
            'id' => $clinical->id,
            'visit_id' => $clinical->id_visit,
            'chief_complaint' => $clinical->subjek_keluhan,
            'subjective' => $clinical->subjektif ?? '',
            'objective' => $clinical->objektif ?? '',
            'assessment' => $clinical->ket_diagnosis_mulut,
            'plan' => $clinical->planning ?? '',
            'ppa_instruction' => $clinical->advice,
            'physical_general' => $clinical->pemeriksaan_fisik !== '' ? $clinical->pemeriksaan_fisik : $clinical->keadaan_umum,
            'consciousness' => $clinical->kesadaran,
            'smoking_status' => $clinical->status_merokok,
        ];

        if (($columns['role'] ?? 'dokter') === 'bidan') {
            $midwifery = MidwiferyAssessment::query()
                ->with('midwife:id,id_mpi,nip,id_jabatan,status', 'midwife.person:id,nama')
                ->where('id_visit', $visit)
                ->where('status', 1)
                ->orderByDesc('id')
                ->first();

            if ($midwifery instanceof MidwiferyAssessment) {
                $data['midwifery'] = $midwifery->toPayloadArray();
            }
        }

        return response()->json([
            'message' => 'Catatan asesmen klinis berhasil disimpan.',
            'data' => $data,
        ]);
    }

    public function allergies(int $visit, GetAllergy $getAllergy): JsonResponse
    {
        return response()->json([
            'data' => $getAllergy->handle($visit),
        ]);
    }

    public function saveAllergies(SaveAllergyRequest $request, int $visit, SaveAllergy $saveAllergy): JsonResponse
    {
        $payload = $request->toPayload();

        return response()->json([
            'message' => 'Data alergi pasien berhasil disimpan.',
            'data' => $saveAllergy->handle($visit, $payload['note'], $payload['has_allergy']),
        ]);
    }
}
