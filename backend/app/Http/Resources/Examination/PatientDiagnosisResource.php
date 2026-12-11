<?php

namespace App\Http\Resources\Examination;

use App\Models\Examination\Odontogram;
use App\Models\Examination\PatientDiagnosis;
use App\Models\MasterData\Icd10Code;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class PatientDiagnosisResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        /** @var PatientDiagnosis $diagnosis */
        $diagnosis = $this->resource;

        $icdLoaded = $this->whenLoaded('icd10');
        $icd = $icdLoaded instanceof Icd10Code ? $icdLoaded : null;

        $odoLoaded = $this->whenLoaded('odontogram');
        $odontogram = $odoLoaded instanceof Odontogram ? $odoLoaded : null;

        $kategoriLabel = $diagnosis->kategori === 'Primer' ? 'Utama' : 'Sekunder';
        $jenisLabel = match ($diagnosis->jenis_diagnosis) {
            'awal' => 'Diagnosis Awal',
            'akhir' => 'Diagnosis Akhir',
            'kerja' => 'Diagnosis Kerja',
            default => '',
        };

        $integrationLocked = ($diagnosis->status_send_inacbg !== null && (int) $diagnosis->status_send_inacbg !== 0)
            || trim((string) ($diagnosis->ihs_id ?? '')) !== ''
            || trim((string) ($diagnosis->fhir_id ?? '')) !== '';

        return [
            'id' => $diagnosis->id,
            'visit_id' => $diagnosis->id_visit,
            'diagnosis_id' => $diagnosis->id_diagnosa,
            'code' => $icd->code ?? '',
            'name' => $icd->nama ?? '',
            'note' => $diagnosis->catatan,
            'case_type' => $diagnosis->kasus,
            'type' => $kategoriLabel,
            'kategori' => $diagnosis->kategori,
            'category' => $jenisLabel,
            'jenis_diagnosis' => $diagnosis->jenis_diagnosis,
            'group' => $diagnosis->group,
            'odontogram_id' => $diagnosis->id_odontogram,
            'tooth_number' => $odontogram?->no_gigi,
            'ihs_id' => $diagnosis->ihs_id,
            'fhir_id' => $diagnosis->fhir_id,
            'status_send_inacbg' => $diagnosis->status_send_inacbg,
            'status_cetak' => $diagnosis->status_cetak,
            'integration_locked' => $integrationLocked,
            'created_at' => $diagnosis->created_at->format('Y-m-d H:i:s'),
        ];
    }
}
