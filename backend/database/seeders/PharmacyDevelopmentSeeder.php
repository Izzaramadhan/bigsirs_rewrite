<?php

namespace Database\Seeders;

use App\Models\Examination\PrescriptionOrder;

final class PharmacyDevelopmentSeeder extends DevelopmentModuleSeeder
{
    public const array MENU_LABELS = [
        PrescriptionOrder::MENU_LINK => 'Farmasi',
    ];

    protected function seed(): void
    {
        // Antrean resep awal dibentuk melalui modul Pemeriksaan pada tbl trx_resep.
    }
}
