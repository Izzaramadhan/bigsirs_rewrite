<?php

namespace Database\Seeders;

use App\Models\Examination\ClinicalExamination;

final class ExaminationDevelopmentSeeder extends DevelopmentModuleSeeder
{
    public const array MENU_LABELS = [
        ClinicalExamination::MENU_LINK => 'Rawat Jalan',
    ];

    protected function seed(): void
    {
        // Kunjungan awal disiapkan oleh AdmissionDevelopmentSeeder dengan status_dilayani = 'Tidak'.
    }
}
