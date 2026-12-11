<?php

namespace App\Actions\Examination;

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
        $resolved = AllergyResolver::resolve($visit->clinicalExamination, $patient, $person);

        return [
            'visit_id' => $visit->id,
            'admission_id' => $visit->id_admisi,
            'patient_id' => $patient?->id,
            'patient_name' => $person?->nama,
            'has_allergy' => $resolved['has_allergy'],
            'status' => $resolved['status'],
            'allergy_note' => $resolved['note'],
            'notes' => $resolved['note'],
            'allergy_source' => $resolved['source'],
            'drug_allergy' => $resolved['drug_allergy'],
            'food_allergy' => $resolved['food_allergy'],
            'other_allergy' => $resolved['other_allergy'],
        ];
    }
}
