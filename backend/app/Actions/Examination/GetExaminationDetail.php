<?php

namespace App\Actions\Examination;

use App\Enums\ActiveFlag;
use App\Models\Admission\Visit;
use App\Models\Examination\ClinicalExamination;
use App\Models\Examination\VitalSign;
use App\Models\MasterData\Doctor;
use Illuminate\Database\Eloquent\Builder;

final class GetExaminationDetail
{
    public function __construct(private readonly VisitFinder $finder) {}

    /**
     * @return array{
     *     visit: Visit,
     *     visit_history: list<array<string, mixed>>,
     *     staff_availability: array{dokter: bool, perawat: bool, bidan: bool, bidan_schema_mapped: bool}
     * }
     */
    public function handle(int $visitId): array
    {
        $visit = $this->finder->findOrFail($visitId, VisitFinder::detailRelations());
        $patientId = $visit->admission?->id_pasien;

        $history = [];
        if ($patientId !== null && $patientId > 0) {
            $historyVisits = Visit::query()
                ->with([
                    'polyclinic:id,kode,nama',
                    'doctor:id,id_mpi',
                    'doctor.person:id,nama',
                    'admission:id,id_pasien,id_jenis_asuransi,waktu_admisi,alasan_datang,keterangan,status',
                    'admission.guarantor:id,jenis_asuransi,type',
                    'vitalSign',
                    'clinicalExamination',
                ])
                ->where('id', '!=', $visit->id)
                ->where('status', 1)
                ->where('id_admisi', '>', 0)
                ->whereHas('admission', static function (Builder $q) use ($patientId): void {
                    $q->where('id_pasien', $patientId)
                        ->where('status', ActiveFlag::Active->value);
                })
                ->orderByDesc('id')
                ->limit(10)
                ->get();

            foreach ($historyVisits as $hist) {
                $history[] = $this->formatHistoryEntry($hist);
            }
        }

        return [
            'visit' => $visit,
            'visit_history' => $history,
            'staff_availability' => [
                'dokter' => Doctor::query()->where('status', ActiveFlag::Active->value)->exists(),
                'perawat' => VisitFinder::hasActiveStaffForRole('perawat|ners|keperawatan'),
                'bidan' => VisitFinder::hasActiveStaffForRole('bidan|kebidanan'),
                'bidan_schema_mapped' => false,
            ],
        ];
    }

    /** @return array<string, mixed> */
    private function formatHistoryEntry(Visit $hist): array
    {
        $admission = $hist->admission;
        $rawTime = $hist->waktu_mulai_periksa ?? $hist->created_at ?? $admission?->waktu_admisi;
        $visitDate = $rawTime->format('Y-m-d');
        $visitDatetime = $rawTime->format('d-m-Y H:i');

        $poliName = $hist->polyclinic->nama ?? 'Poli Umum';
        $docName = $hist->doctor?->person->nama ?? 'Dokter Pemeriksa';
        $guarantorName = $admission?->guarantor->jenis_asuransi ?? 'UMUM';

        $clinical = $hist->clinicalExamination;
        $vitals = $hist->vitalSign;

        $subjective = '-';
        if ($clinical instanceof ClinicalExamination && ($clinical->subjek_keluhan !== '' || (string) $clinical->subjektif !== '')) {
            $subjective = (string) ($clinical->subjek_keluhan !== '' ? $clinical->subjek_keluhan : $clinical->subjektif);
        } elseif ($admission !== null && trim((string) $admission->alasan_datang) !== '') {
            $subjective = (string) $admission->alasan_datang;
        } elseif ($admission !== null && trim((string) $admission->keterangan) !== '') {
            $subjective = (string) $admission->keterangan;
        }

        $objectiveParts = [];
        if ($vitals instanceof VitalSign) {
            if ($vitals->sistole > 0 && $vitals->diastole > 0) {
                $objectiveParts[] = sprintf('TD: %s/%s mmHg', (int) $vitals->sistole, (int) $vitals->diastole);
            }
            if ($vitals->nadi > 0) {
                $objectiveParts[] = sprintf('HR: %s x/m', (int) $vitals->nadi);
            }
            if ($vitals->suhu > 0) {
                $objectiveParts[] = sprintf('Suhu: %s °C', $vitals->suhu);
            }
            if ($vitals->pernafasan > 0) {
                $objectiveParts[] = sprintf('RR: %s x/m', (int) $vitals->pernafasan);
            }
            if ($vitals->berat_badan > 0) {
                $objectiveParts[] = sprintf('BB: %s kg', $vitals->berat_badan);
            }
        }
        if ($clinical instanceof ClinicalExamination && trim((string) $clinical->pemeriksaan_fisik) !== '') {
            $objectiveParts[] = trim((string) $clinical->pemeriksaan_fisik);
        }
        if ($clinical instanceof ClinicalExamination && trim((string) $clinical->objektif) !== '') {
            $objectiveParts[] = trim((string) $clinical->objektif);
        }

        $assessment = '-';
        if ($clinical instanceof ClinicalExamination && trim((string) $clinical->ket_diagnosis_mulut) !== '') {
            $assessment = trim((string) $clinical->ket_diagnosis_mulut);
        }

        $plan = '-';
        if ($clinical instanceof ClinicalExamination && trim((string) $clinical->planning) !== '') {
            $plan = trim((string) $clinical->planning);
        }

        $notes = '-';
        if ($clinical instanceof ClinicalExamination && trim((string) $clinical->advice) !== '') {
            $notes = trim((string) $clinical->advice);
        }

        $statusLabel = match (strtolower((string) ($hist->status_dilayani ?? 'tidak'))) {
            'ya' => 'Selesai',
            'proses' => 'Sedang Diperiksa',
            default => 'Menunggu',
        };

        return [
            'id' => $hist->id,
            'visit_id' => $hist->id,
            'visit_date' => $visitDate,
            'visit_datetime' => $visitDatetime,
            'units' => [$poliName],
            'polyclinic' => $poliName,
            'doctor' => $docName,
            'guarantor' => $guarantorName,
            'subjective' => $subjective,
            'objective' => $objectiveParts !== [] ? implode(', ', $objectiveParts) : '-',
            'diagnosis' => $assessment !== '-' ? $assessment : '-',
            'diagnoses' => [],
            'assessment' => $plan !== '-' ? $plan : $assessment,
            'procedures' => [],
            'prescriptions' => [],
            'notes' => $notes,
            'status' => $statusLabel,
        ];
    }
}
