<?php

namespace Database\Seeders;

use App\Models\Billing\Billing;

final class BillingDevelopmentSeeder extends DevelopmentModuleSeeder
{
    public const array MENU_LABELS = [
        Billing::MENU_LINK => 'Rawat Jalan',
    ];

    protected function seed(): void
    {
        // Data kunjungan & tagihan awal disiapkan oleh AdmissionDevelopmentSeeder;
        // rincian klinis ditambahkan lewat modul Pemeriksaan / Billing.
    }
}
