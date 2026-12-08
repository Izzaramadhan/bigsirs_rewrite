<?php

namespace Database\Seeders;

use App\Enums\ActiveFlag;
use App\Models\MasterData\LaboratoryCategory;
use App\Models\MasterData\LaboratoryGroup;
use App\Models\MasterData\LaboratoryGroupItem;
use App\Models\MasterData\LaboratoryItem;

final class LaboratoryDevelopmentSeeder extends DevelopmentModuleSeeder
{
    public const array MENU_LABELS = [
        LaboratoryCategory::MENU_LINK => 'Kategori Lab',
        LaboratoryItem::MENU_LINK => 'Item Lab',
        LaboratoryGroup::MENU_LINK => 'Grup Lab',
    ];

    protected function seed(): void
    {
        $this->seedLaboratoryCategories();
        $this->seedLaboratoryItems();
        $this->seedLaboratoryGroups();
    }

    private function seedLaboratoryCategories(): void
    {
        if (LaboratoryCategory::query()->withDeleted()->lockForUpdate()->first(['id']) !== null) {
            return;
        }

        $categories = [
            [
                'nama' => 'Hematologi Rutin',
                'deskripsi' => 'Pemeriksaan darah lengkap, trombosit, dan laju endap darah.',
                'tipe' => 'lab klinik',
                'status' => '1',
                'loinc_code' => '58410-2',
                'loinc_url' => 'https://loinc.org/58410-2/',
                'snomed_code' => '26604007',
                'snomed_url' => 'https://snomed.info/id/26604007',
            ],
            [
                'nama' => 'Kimia Klinik',
                'deskripsi' => 'Pemeriksaan fungsi hati, ginjal, profil lipid, dan glukosa darah.',
                'tipe' => 'lab klinik',
                'status' => '1',
                'loinc_code' => '24323-8',
                'loinc_url' => 'https://loinc.org/24323-8/',
                'snomed_code' => '275711006',
                'snomed_url' => 'https://snomed.info/id/275711006',
            ],
            [
                'nama' => 'Urinalisa',
                'deskripsi' => 'Pemeriksaan fisik, kimiawi, dan sedimen urin.',
                'tipe' => 'lab klinik',
                'status' => '1',
                'loinc_code' => '24356-8',
                'loinc_url' => 'https://loinc.org/24356-8/',
                'snomed_code' => null,
                'snomed_url' => null,
            ],
            [
                'nama' => 'Diagnostik Gigi & Oral',
                'deskripsi' => 'Pemeriksaan kultur dan penunjang laboratorium kedokteran gigi.',
                'tipe' => 'lab gigi',
                'status' => '1',
                'loinc_code' => null,
                'loinc_url' => null,
                'snomed_code' => null,
                'snomed_url' => null,
            ],
            [
                'nama' => 'Imunoserologi Khusus (Nonaktif)',
                'deskripsi' => 'Kategori arsip contoh yang berstatus nonaktif.',
                'tipe' => 'lab klinik',
                'status' => '0',
                'loinc_code' => null,
                'loinc_url' => null,
                'snomed_code' => null,
                'snomed_url' => null,
            ],
        ];

        foreach ($categories as $category) {
            LaboratoryCategory::create($category);
        }
    }

    private function seedLaboratoryItems(): void
    {
        if (LaboratoryItem::query()->withDeleted()->lockForUpdate()->first(['id']) !== null) {
            return;
        }

        $items = [
            [
                'nama' => 'HEMOGLOBIN',
                'standar_normal' => 'L: 13.0 - 17.0, P: 12.0 - 15.0',
                'satuan' => 'g/dL',
                'status' => '1',
            ],
            [
                'nama' => 'HITUNG LEKOSIT',
                'standar_normal' => '4.0 - 10.0',
                'satuan' => '10³/uL',
                'status' => '1',
            ],
            [
                'nama' => 'KOLESTEROL TOTAL',
                'standar_normal' => '< 200',
                'satuan' => 'mg/dL',
                'status' => '1',
            ],
            [
                'nama' => 'HBSAG',
                'standar_normal' => 'Negatif',
                'satuan' => null,
                'status' => '1',
            ],
            [
                'nama' => 'ITEM LAB LAMA (NONAKTIF)',
                'standar_normal' => '0 - 10',
                'satuan' => 'U/L',
                'status' => '0',
            ],
        ];

        foreach ($items as $item) {
            LaboratoryItem::create($item);
        }
    }

    private function seedLaboratoryGroups(): void
    {
        if (LaboratoryGroup::query()->withDeleted()->lockForUpdate()->first(['id']) !== null) {
            return;
        }

        $categories = LaboratoryCategory::query()
            ->where('status', '1')
            ->orderBy('id')
            ->get()
            ->keyBy('nama');

        $items = LaboratoryItem::query()
            ->where('status', '1')
            ->orderBy('id')
            ->get()
            ->keyBy('nama');

        $hematologi = $categories->get('Hematologi Rutin');
        $kimia = $categories->get('Kimia Klinik');
        $hb = $items->get('HEMOGLOBIN');
        $lekosit = $items->get('HITUNG LEKOSIT');
        $kolesterol = $items->get('KOLESTEROL TOTAL');

        if ($hematologi === null || $kimia === null || $hb === null || $lekosit === null || $kolesterol === null) {
            return;
        }

        $cbc = LaboratoryGroup::create([
            'nama' => 'Complete Blood Count + LED',
            'id_kategori_lab' => $hematologi->id,
            'deskripsi' => 'Paket pemeriksaan darah lengkap rutin.',
            'harga' => 85000,
            'harga_jaspel' => 25000,
            'status' => '1',
            'loinc_code' => '58410-2',
            'loinc_url' => 'https://loinc.org/58410-2/',
            'snomed_code' => '26604007',
            'snomed_url' => 'https://snomed.info/id/26604007',
        ]);
        LaboratoryGroupItem::create(['id_grup' => $cbc->id, 'id_item' => $hb->id, 'status' => ActiveFlag::Active]);
        LaboratoryGroupItem::create(['id_grup' => $cbc->id, 'id_item' => $lekosit->id, 'status' => ActiveFlag::Active]);

        $lipid = LaboratoryGroup::create([
            'nama' => 'Profil Lipid',
            'id_kategori_lab' => $kimia->id,
            'deskripsi' => 'Paket skrining kolesterol total.',
            'harga' => 120000,
            'harga_jaspel' => 30000,
            'status' => '1',
            'loinc_code' => '24331-1',
            'loinc_url' => 'https://loinc.org/24331-1/',
            'snomed_code' => null,
            'snomed_url' => null,
        ]);
        LaboratoryGroupItem::create(['id_grup' => $lipid->id, 'id_item' => $kolesterol->id, 'status' => ActiveFlag::Active]);

        $archivedSample = LaboratoryGroup::create([
            'nama' => 'Paket Lab Lama (Nonaktif)',
            'id_kategori_lab' => $hematologi->id,
            'deskripsi' => 'Contoh grup lab nonaktif.',
            'harga' => 45000,
            'harga_jaspel' => 10000,
            'status' => '0',
        ]);
        LaboratoryGroupItem::create(['id_grup' => $archivedSample->id, 'id_item' => $hb->id, 'status' => ActiveFlag::Active]);
    }
}
