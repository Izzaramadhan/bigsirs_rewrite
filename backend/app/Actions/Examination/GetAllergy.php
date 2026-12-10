<?php

namespace App\Actions\Examination;

use App\Models\Examination\ClinicalExamination;
use App\Models\MasterData\MasterPersonIndex;
use App\Models\Registration\Patient;

final class GetAllergy
{
    public function __construct(private readonly VisitFinder $finder) {}

    /** @return array<string, mixed> */
    public function handle(int $visitId): array
    {
        $visit = $this->finder->findOrFail($visitId, [
            'admission.patient.person',
            'clinicalExamination',
        ]);

        $patient = $visit->admission?->patient;
        $person = $patient?->person;
        $clinical = $visit->clinicalExamination;

        $allergyNote = '';
        $hasAllergy = false;
        $status = 'tidak';

        if ($clinical instanceof ClinicalExamination && ($clinical->riwayat_alergi_obat_makanan === 'Ada' || trim((string) $clinical->ket_riwayat_alergi_obat_makanan) !== '')) {
            $allergyNote = trim((string) $clinical->ket_riwayat_alergi_obat_makanan) !== ''
                ? (string) $clinical->ket_riwayat_alergi_obat_makanan
                : (string) ($clinical->reaksi_alergi ?? '');
            $hasAllergy = true;
            $status = 'ada';
        } elseif ($patient instanceof Patient && ($patient->alergi === 'ada' || trim((string) $patient->ket_alergi) !== '')) {
            $allergyNote = (string) ($patient->ket_alergi ?? '');
            $hasAllergy = true;
            $status = (string) ($patient->alergi ?: 'ada');
        } elseif ($person instanceof MasterPersonIndex) {
            $parts = array_filter([
                $person->alergi_obat ?? null,
                $person->alergi_makanan ?? null,
                $person->alergi_lainnya ?? null,
            ], static fn (?string $part): bool => $part !== null && trim($part) !== '');

            if ($parts !== []) {
                $allergyNote = implode(', ', $parts);
                $hasAllergy = true;
                $status = 'ada';
            }
        }

        return [
            'visit_id' => $visit->id,
            'admission_id' => $visit->id_admisi,
            'patient_id' => $patient?->id,
            'patient_name' => $person?->nama,
            'has_allergy' => $hasAllergy,
            'status' => $status,
            'allergy_note' => $allergyNote,
            'notes' => $allergyNote,
        ];
    }
}
