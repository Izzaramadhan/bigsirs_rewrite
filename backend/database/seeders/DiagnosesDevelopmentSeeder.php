<?php

namespace Database\Seeders;

use App\Enums\ActiveFlag;
use App\Models\MasterData\FollowUpHandling;
use App\Models\MasterData\Icd10Code;

final class DiagnosesDevelopmentSeeder extends DevelopmentModuleSeeder
{
    public const array MENU_LABELS = [
        Icd10Code::MENU_LINK => 'ICD-10',
        FollowUpHandling::MENU_LINK => 'Penanganan Lanjutan',
    ];

    protected function seed(): void
    {
        $this->seedIcd10Codes();
        $this->seedFollowUpHandlings();
    }

    private function seedIcd10Codes(): void
    {
        if (Icd10Code::query()->withArchived()->lockForUpdate()->first(['id']) !== null) {
            return;
        }

        $codes = [
            [
                'code' => 'A09',
                'nama' => 'Diare dan gastroenteritis akut',
                'nama_en' => 'Diarrhoea and gastroenteritis',
                'deskripsi' => 'Infeksi saluran cerna akut nonspesifik',
                'riwayat_penyakit' => ActiveFlag::Inactive,
                'kode_inacbg' => 'K-4-17-I',
                'deskripsi_inacbg' => 'Penyakit infeksi saluran cerna ringan',
                'tarif_kelas1' => 3500000,
                'tarif_kelas2' => 2900000,
                'tarif_kelas3' => 2400000,
                'status' => ActiveFlag::Active,
            ],
            [
                'code' => 'E11.9',
                'nama' => 'Diabetes melitus tipe 2',
                'nama_en' => 'Type 2 diabetes mellitus',
                'deskripsi' => 'DM tipe 2 tanpa komplikasi',
                'riwayat_penyakit' => ActiveFlag::Active,
                'kode_inacbg' => 'E-4-10-I',
                'deskripsi_inacbg' => 'Gangguan endokrin metabolik ringan',
                'tarif_kelas1' => 4200000,
                'tarif_kelas2' => 3600000,
                'tarif_kelas3' => 3000000,
                'status' => ActiveFlag::Active,
            ],
            [
                'code' => 'I10',
                'nama' => 'Hipertensi esensial primer',
                'nama_en' => 'Essential (primary) hypertension',
                'deskripsi' => 'Tekanan darah tinggi primer',
                'riwayat_penyakit' => ActiveFlag::Active,
                'kode_inacbg' => 'I-4-17-I',
                'deskripsi_inacbg' => 'Hipertensi rawat inap ringan',
                'tarif_kelas1' => 3800000,
                'tarif_kelas2' => 3200000,
                'tarif_kelas3' => 2700000,
                'status' => ActiveFlag::Active,
            ],
            [
                'code' => 'J06.9',
                'nama' => 'ISPA akut tidak spesifik',
                'nama_en' => 'Acute upper respiratory infection',
                'deskripsi' => 'Infeksi saluran napas atas akut (nonaktif)',
                'riwayat_penyakit' => ActiveFlag::Inactive,
                'kode_inacbg' => 'J-4-16-I',
                'deskripsi_inacbg' => 'Infeksi pernapasan atas ringan',
                'tarif_kelas1' => 2800000,
                'tarif_kelas2' => 2300000,
                'tarif_kelas3' => 1900000,
                'status' => ActiveFlag::Inactive,
            ],
        ];

        foreach ($codes as $code) {
            Icd10Code::create($code);
        }
    }

    private function seedFollowUpHandlings(): void
    {
        if (FollowUpHandling::query()->withDeleted()->lockForUpdate()->first(['id']) !== null) {
            return;
        }

        $handlings = [
            ['nama' => 'Pulang / Sembuh', 'kode_inacbg' => 1, 'status' => 1],
            ['nama' => 'Kontrol Rawat Jalan', 'kode_inacbg' => 2, 'status' => 1],
            ['nama' => 'Rawat Inap', 'kode_inacbg' => 3, 'status' => 1],
            ['nama' => 'Rujuk Eksternal', 'kode_inacbg' => 4, 'status' => 1],
            ['nama' => 'Meninggal Dunia (Arsip Lama)', 'kode_inacbg' => 5, 'status' => 0],
        ];

        foreach ($handlings as $handling) {
            FollowUpHandling::create($handling);
        }
    }
}
