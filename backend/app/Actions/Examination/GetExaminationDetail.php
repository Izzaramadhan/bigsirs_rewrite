<?php

namespace App\Actions\Examination;

use App\Enums\ActiveFlag;
use App\Models\Admission\Visit;
use App\Models\Examination\ClinicalExamination;
use App\Models\Examination\PrescriptionCompound;
use App\Models\Examination\VitalSign;
use App\Models\MasterData\Doctor;
use App\Models\MasterData\Icd10Code;
use App\Models\MasterData\Icd9Cm;
use App\Models\MasterData\MedicalProcedure;
use App\Models\MasterData\Medicine;
use Illuminate\Database\Eloquent\Builder;

final class GetExaminationDetail
{
    public function __construct(private readonly VisitFinder $finder) {}

    /**
     * @return array{
     *     visit: Visit,
     *     visit_history: list<array<string, mixed>>,
     *     staff_availability: array<string, bool>,
     *     hais_mapping: array<string, mixed>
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
                    'diagnoses.icd10:id,code,nama',
                    'icd9Procedures.icd9:id,kode,nama',
                    'procedureOrders.procedure:id,kode,nama',
                    'prescriptionOrders.details.compound:id,name,jml_item,signa',
                    'prescriptionOrders.details.stockLog:id,id_lgs_faktur_detail',
                    'prescriptionOrders.details.stockLog.invoiceDetail:id,id_obat',
                    'prescriptionOrders.details.stockLog.invoiceDetail.medicine:id,kode,nama',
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
                'hais_schema_mapped' => false,
            ],
            'hais_mapping' => [
                'mapped_tables' => ['trx_surveilans', 'trx_diagnosa_surveilans', 'trx_resep_surveilans', 'trx_pemeriksaan_keperawatan'],
                'unmapped_sections' => ['tirah_baring', 'cvp', 'ett', 'log_harian_berbasis_baris'],
                'status_note' => 'Pemetaan field HAIs per alur rawat jalan dan log evaluasi bertanggal belum terbukti pada skema dan kode sistem lama; mode baca-saja dipertahankan.',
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

        $diagEntries = [];
        if ($hist->relationLoaded('diagnoses')) {
            foreach ($hist->diagnoses as $diag) {
                if ((int) $diag->status !== 1) {
                    continue;
                }
                $icd = $diag->icd10;
                if (! $icd instanceof Icd10Code) {
                    continue;
                }
                $code = trim((string) ($icd->code ?? ''));
                $name = trim((string) ($icd->nama ?? ''));
                if ($code === '' && $name === '') {
                    continue;
                }
                $label = $code !== '' && $name !== '' ? "{$code} - {$name}" : ($code !== '' ? $code : $name);
                if (strtolower((string) $diag->kategori) === 'primer') {
                    $label .= ' (Primer)';
                }
                $diagEntries[] = $label;
            }
        }

        $procedureEntries = [];
        if ($hist->relationLoaded('procedureOrders')) {
            foreach ($hist->procedureOrders as $procOrder) {
                if ((int) $procOrder->status !== 1) {
                    continue;
                }
                $proc = $procOrder->procedure;
                $procName = $proc instanceof MedicalProcedure ? trim((string) ($proc->nama ?? '')) : '';
                if ($procName === '') {
                    continue;
                }
                $qty = (int) ($procOrder->qty ?? 1);
                $procedureEntries[] = $qty > 1 ? "{$procName} ({$qty}x)" : $procName;
            }
        }
        if ($hist->relationLoaded('icd9Procedures')) {
            foreach ($hist->icd9Procedures as $icd9Proc) {
                if ((int) $icd9Proc->status !== 1) {
                    continue;
                }
                $icd9 = $icd9Proc->icd9;
                if (! $icd9 instanceof Icd9Cm) {
                    continue;
                }
                $code = trim((string) ($icd9->kode ?? ''));
                $name = trim((string) ($icd9->nama ?? ''));
                if ($code !== '' || $name !== '') {
                    $procedureEntries[] = $code !== '' && $name !== '' ? "ICD-9 {$code} - {$name}" : ($code !== '' ? $code : $name);
                }
            }
        }

        $prescriptionEntries = [];
        if ($hist->relationLoaded('prescriptionOrders')) {
            foreach ($hist->prescriptionOrders as $rxOrder) {
                if ((int) $rxOrder->status !== 1) {
                    continue;
                }
                if (! $rxOrder->relationLoaded('details')) {
                    continue;
                }
                $seenCompounds = [];
                foreach ($rxOrder->details as $detail) {
                    if ((int) $detail->status !== 1) {
                        continue;
                    }
                    $compound = $detail->compound;
                    if ($compound instanceof PrescriptionCompound) {
                        if (isset($seenCompounds[$compound->id])) {
                            continue;
                        }
                        $seenCompounds[$compound->id] = true;
                        $cName = trim((string) $compound->name);
                        $cQty = (int) ($compound->jml_item > 0 ? $compound->jml_item : ($detail->jml_item ?? 1));
                        $cSigna = trim((string) ($detail->signa ?? $compound->signa ?? ''));
                        $entry = "Racikan: {$cName}".($cQty > 0 ? " ({$cQty})" : '');
                        if ($cSigna !== '') {
                            $entry .= " • {$cSigna}";
                        }
                        $prescriptionEntries[] = $entry;

                        continue;
                    }

                    $med = $detail->stockLog?->invoiceDetail?->medicine;
                    $medName = $med instanceof Medicine ? trim((string) ($med->nama ?? '')) : '';
                    if ($medName === '') {
                        continue;
                    }
                    $qty = (int) ($detail->jml_item ?? 1);
                    $signa = trim((string) ($detail->signa ?? ''));
                    $entry = $medName.($qty > 0 ? " ({$qty})" : '');
                    if ($signa !== '') {
                        $entry .= " • {$signa}";
                    }
                    $prescriptionEntries[] = $entry;
                }
            }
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

        $primaryDiagnosis = $diagEntries !== []
            ? $diagEntries[0]
            : ($assessment !== '-' ? $assessment : '-');

        $assessmentSummary = $plan !== '-'
            ? $plan
            : ($diagEntries !== [] ? implode('; ', $diagEntries) : $assessment);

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
            'diagnosis' => $primaryDiagnosis,
            'diagnoses' => $diagEntries,
            'assessment' => $assessmentSummary,
            'procedures' => $procedureEntries,
            'prescriptions' => $prescriptionEntries,
            'notes' => $notes,
            'status' => $statusLabel,
        ];
    }
}
