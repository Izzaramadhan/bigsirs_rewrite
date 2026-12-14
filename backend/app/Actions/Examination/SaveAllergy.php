<?php

namespace App\Actions\Examination;

use App\Models\Examination\ClinicalExamination;
use App\Models\MasterData\MasterPersonIndex;
use App\Models\Registration\Patient;
use Illuminate\Support\Facades\DB;

final class SaveAllergy
{
    public function __construct(private readonly VisitFinder $finder) {}

    /** @return array<string, mixed> */
    public function handle(int $visitId, string $note, bool $hasAllergy): array
    {
        return DB::transaction(function () use ($visitId, $note, $hasAllergy): array {
            $visit = $this->finder->findOrFail($visitId, ['admission.patient.person'], lock: true);
            $this->finder->assertServiceEditable($visit);

            $patientStatus = $hasAllergy ? 'ada' : 'tidak';
            $examStatus = $hasAllergy ? 'Ada' : 'Tidak';

            $clinical = ClinicalExamination::query()
                ->where('id_visit', $visit->id)
                ->where('status', 1)
                ->orderByDesc('id')
                ->lockForUpdate()
                ->first();

            if ($clinical instanceof ClinicalExamination) {
                $clinical->riwayat_alergi_obat_makanan = $examStatus;
                $clinical->ket_riwayat_alergi_obat_makanan = $note;
                $clinical->save();
            } else {
                ClinicalExamination::create([
                    'id_visit' => $visit->id,
                    'riwayat_alergi_obat_makanan' => $examStatus,
                    'ket_riwayat_alergi_obat_makanan' => $note,
                    'status' => 1,
                    'created_at' => now('Asia/Jakarta'),
                ]);
            }

            $patient = $visit->admission?->patient;
            $person = null;
            if ($patient instanceof Patient) {
                $patient->alergi = $patientStatus;
                $patient->ket_alergi = $note;
                $patient->save();

                $person = $patient->person;
                if ($person instanceof MasterPersonIndex) {
                    // Pertahankan alergi_obat & alergi_makanan yang sudah ada; hanya sinkronkan alergi_lainnya.
                    $person->alergi_lainnya = $note;
                    $person->save();
                }
            }

            $this->finder->markVisitInProgress($visit);

            $freshClinical = ClinicalExamination::query()
                ->where('id_visit', $visit->id)
                ->where('status', 1)
                ->orderByDesc('id')
                ->first();
            $resolved = AllergyResolver::resolve($freshClinical, $patient, $person);

            return [
                'visit_id' => $visit->id,
                'admission_id' => $visit->id_admisi,
                'patient_id' => $patient?->id,
                'has_allergy' => $resolved['has_allergy'],
                'status' => $resolved['status'],
                'allergy_note' => $resolved['note'],
                'notes' => $resolved['note'],
                'allergy_source' => $resolved['source'],
                'drug_allergy' => $resolved['drug_allergy'],
                'food_allergy' => $resolved['food_allergy'],
                'other_allergy' => $resolved['other_allergy'],
            ];
        });
    }
}
