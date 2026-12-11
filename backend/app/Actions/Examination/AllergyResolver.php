<?php

namespace App\Actions\Examination;

use App\Models\Examination\ClinicalExamination;
use App\Models\MasterData\MasterPersonIndex;
use App\Models\Registration\Patient;

/**
 * Menyelesaikan catatan alergi aktif dengan prioritas konsisten:
 * catatan kunjungan (`trx_pemeriksaan`) -> catatan pasien (`ref_pasien`) -> MPI (`master_person_index`).
 */
final class AllergyResolver
{
    /**
     * @return array{
     *     has_allergy: bool,
     *     status: string,
     *     note: string,
     *     source: 'visit'|'patient'|'mpi'|'none',
     *     drug_allergy: string,
     *     food_allergy: string,
     *     other_allergy: string
     * }
     */
    public static function resolve(?ClinicalExamination $clinical, ?Patient $patient, ?MasterPersonIndex $person): array
    {
        $drugAllergy = $person !== null ? trim((string) ($person->alergi_obat ?? '')) : '';
        $foodAllergy = $person !== null ? trim((string) ($person->alergi_makanan ?? '')) : '';
        $otherAllergy = $person !== null ? trim((string) ($person->alergi_lainnya ?? '')) : '';

        $allergyNote = '';
        $hasAllergy = false;
        $status = 'tidak';
        $source = 'none';

        if ($clinical instanceof ClinicalExamination && ($clinical->riwayat_alergi_obat_makanan === 'Ada' || trim((string) $clinical->ket_riwayat_alergi_obat_makanan) !== '')) {
            $visitNote = trim((string) $clinical->ket_riwayat_alergi_obat_makanan);
            $reactionNote = trim((string) ($clinical->reaksi_alergi ?? ''));
            $allergyNote = $visitNote !== '' ? $visitNote : ($reactionNote !== '' ? $reactionNote : 'Ada alergi tercatat');
            $hasAllergy = true;
            $status = 'ada';
            $source = 'visit';
        } elseif ($patient instanceof Patient && ($patient->alergi === 'ada' || trim((string) $patient->ket_alergi) !== '')) {
            $patientNote = trim((string) $patient->ket_alergi);
            $allergyNote = $patientNote !== '' ? $patientNote : 'Ada alergi tercatat';
            $hasAllergy = true;
            $status = (string) ($patient->alergi ?: 'ada');
            $source = 'patient';
        } elseif ($person instanceof MasterPersonIndex) {
            $parts = [];
            $seen = [];
            foreach ([$drugAllergy, $foodAllergy, $otherAllergy] as $part) {
                if ($part === '') {
                    continue;
                }
                $key = strtolower($part);
                if (isset($seen[$key])) {
                    continue;
                }
                $seen[$key] = true;
                $parts[] = $part;
            }

            if ($parts !== []) {
                $allergyNote = implode(', ', $parts);
                $hasAllergy = true;
                $status = 'ada';
                $source = 'mpi';
            }
        }

        return [
            'has_allergy' => $hasAllergy,
            'status' => $status,
            'note' => $allergyNote,
            'source' => $source,
            'drug_allergy' => $drugAllergy,
            'food_allergy' => $foodAllergy,
            'other_allergy' => $otherAllergy,
        ];
    }
}
