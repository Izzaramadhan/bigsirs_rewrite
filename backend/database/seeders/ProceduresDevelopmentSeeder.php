<?php

namespace Database\Seeders;

use App\Enums\ActiveFlag;
use App\Models\MasterData\Employee;
use App\Models\MasterData\Icd9Cm;
use App\Models\MasterData\MedicalProcedure;
use App\Models\MasterData\MedicalProcedurePolyclinic;
use App\Models\MasterData\MedicalProcedureReportGroup;
use App\Models\MasterData\MedicalProcedureTariffComponent;
use App\Models\MasterData\Polyclinic;
use App\Models\MasterData\ProcedureCategory;
use App\Models\MasterData\ProcedurePackage;
use App\Models\MasterData\ProcedurePackageItem;
use App\Models\MasterData\ProcedureUserMapping;
use App\Models\MasterData\ReportGroup;
use App\Models\MasterData\TariffComponent;
use App\Models\MasterData\TariffType;
use App\Models\MasterData\TariffTypeComponent;

final class ProceduresDevelopmentSeeder extends DevelopmentModuleSeeder
{
    public const array MENU_LABELS = [
        ProcedureCategory::MENU_LINK => 'Kategori Tindakan',
        TariffComponent::MENU_LINK => 'Komponen',
        TariffType::MENU_LINK => 'Jenis Tarif',
        MedicalProcedure::MENU_LINK => 'Tindakan',
        ProcedurePackage::MENU_LINK => 'Paket Tindakan',
        ProcedureUserMapping::MENU_LINK => 'Mapping Tindakan User',
        Icd9Cm::MENU_LINK => 'ICD-9',
    ];

    protected function seed(): void
    {
        $this->seedProcedureCategories();
        $this->seedTariffComponents();
        $this->seedTariffTypes();
        $this->seedIcd9Cms();
        $this->seedReportGroups();
        $this->seedMedicalProcedures();
        $this->seedProcedurePackages();
        $this->seedProcedureUserMappings();
    }

    private function seedProcedureCategories(): void
    {
        if (ProcedureCategory::query()->withDeleted()->lockForUpdate()->first(['id']) !== null) {
            return;
        }

        foreach ([
            ['kode' => 'KGA', 'nama' => 'Tindakan Poliklinik', 'deskripsi' => 'Pelayanan tindakan rawat jalan'],
            ['kode' => 'IPM', 'nama' => 'Tindakan Keperawatan', 'deskripsi' => 'Tindakan asuhan keperawatan pasien'],
            ['kode' => 'PRO', 'nama' => 'Tindakan Bedah', 'deskripsi' => 'Pelayanan tindakan pembedahan'],
            ['kode' => 'GIG', 'nama' => 'Tindakan Gigi & Mulut', 'deskripsi' => 'Pelayanan kesehatan gigi dan mulut'],
        ] as $item) {
            ProcedureCategory::create([
                ...$item,
                'status' => 1,
            ]);
        }
    }

    private function seedTariffComponents(): void
    {
        if (TariffComponent::query()->withDeleted()->lockForUpdate()->first(['id']) !== null) {
            return;
        }

        foreach ([
            ['kode' => 'KMP-JMD', 'nama' => 'Jasa Medis', 'deskripsi' => 'Imbalan jasa tenaga medis pelaksana'],
            ['kode' => 'KMP-JPL', 'nama' => 'Jasa Pelayanan', 'deskripsi' => 'Komponen pelayanan klinis rumah sakit'],
            ['kode' => 'KMP-SRP', 'nama' => 'Sarana Prasarana', 'deskripsi' => 'Pemakaian fasilitas dan alat tindakan'],
            ['kode' => 'KMP-BHP', 'nama' => 'Bahan Habis Pakai', 'deskripsi' => 'Komponen pemakaian BMHP tindakan'],
        ] as $item) {
            TariffComponent::create([
                ...$item,
                'status' => ActiveFlag::Active,
            ]);
        }
    }

    private function seedTariffTypes(): void
    {
        if (TariffType::query()->withDeleted()->lockForUpdate()->first(['id']) !== null) {
            return;
        }

        $components = TariffComponent::query()
            ->where('status', ActiveFlag::Active)
            ->orderBy('id')
            ->get()
            ->keyBy('kode');

        $jmd = $components->get('KMP-JMD');
        $jpl = $components->get('KMP-JPL');
        $srp = $components->get('KMP-SRP');
        $bhp = $components->get('KMP-BHP');

        if ($jmd === null || $jpl === null || $srp === null || $bhp === null) {
            return;
        }

        $demos = [
            [
                'type' => ['kode' => 'UMU', 'nama' => 'Tarif Umum', 'deskripsi' => 'Tarif standar pasien umum'],
                'components' => [
                    ['id_komponen' => $jmd->id, 'persen' => 60],
                    ['id_komponen' => $srp->id, 'persen' => 40],
                ],
            ],
            [
                'type' => ['kode' => 'JKN', 'nama' => 'Tarif BPJS', 'deskripsi' => 'Tarif pelayanan peserta JKN / BPJS'],
                'components' => [
                    ['id_komponen' => $jpl->id, 'persen' => 70],
                    ['id_komponen' => $bhp->id, 'persen' => 30],
                ],
            ],
            [
                'type' => ['kode' => 'IGD', 'nama' => 'Tarif IGD', 'deskripsi' => 'Tarif tindakan instalasi gawat darurat'],
                'components' => [
                    ['id_komponen' => $jmd->id, 'persen' => 50],
                    ['id_komponen' => $jpl->id, 'persen' => 50],
                ],
            ],
        ];

        foreach ($demos as $demo) {
            $tariffType = TariffType::create([
                ...$demo['type'],
                'status' => 1,
            ]);

            foreach ($demo['components'] as $item) {
                TariffTypeComponent::create([
                    'id_jenis_tarif' => $tariffType->id,
                    'id_komponen' => $item['id_komponen'],
                    'persen' => $item['persen'],
                    'status' => ActiveFlag::Active,
                ]);
            }
        }
    }

    private function seedIcd9Cms(): void
    {
        if (Icd9Cm::query()->withDeleted()->lockForUpdate()->first(['id']) !== null) {
            return;
        }

        foreach ([
            ['kode' => '87.49', 'nama' => 'Other chest x-ray'],
            ['kode' => '89.52', 'nama' => 'Electrocardiogram'],
            ['kode' => '99.18', 'nama' => 'Injection or infusion of electrolytes'],
            ['kode' => '99.29', 'nama' => 'Injection or infusion of other therapeutic or prophylactic substance'],
        ] as $item) {
            Icd9Cm::create([
                ...$item,
                'status' => 1,
            ]);
        }
    }

    private function seedReportGroups(): void
    {
        if (ReportGroup::query()->withDeleted()->lockForUpdate()->first(['id']) !== null) {
            return;
        }

        foreach ([
            ['nama' => 'Pelayanan Rawat Jalan', 'deskripsi' => 'Kelompok laporan tindakan rawat jalan', 'tipe' => 'RL3.1', 'type' => 'RL3.1'],
            ['nama' => 'Tindakan Gigi & Mulut', 'deskripsi' => 'Kelompok laporan pelayanan gigi', 'tipe' => 'RL3.3', 'type' => 'RL3.3'],
            ['nama' => 'Tindakan Bedah & Diagnostik', 'deskripsi' => 'Kelompok laporan pelayanan pembedahan dan diagnostik', 'tipe' => 'RL3.6', 'type' => 'RL3.6'],
        ] as $item) {
            ReportGroup::create([
                ...$item,
                'status' => ActiveFlag::Active,
            ]);
        }
    }

    private function seedMedicalProcedures(): void
    {
        if (MedicalProcedure::query()->withDeleted()->lockForUpdate()->first(['id']) !== null) {
            return;
        }

        $categories = ProcedureCategory::query()->where('status', 1)->orderBy('id')->get()->keyBy('kode');
        $tariffTypes = TariffType::query()
            ->with(['components' => fn ($q) => $q->where('status', ActiveFlag::Active)->orderBy('id')])
            ->where('status', 1)
            ->orderBy('id')
            ->get()
            ->keyBy('kode');
        $polyclinics = Polyclinic::query()->where('status', ActiveFlag::Active)->orderBy('id')->get()->keyBy('kode');
        $reportGroups = ReportGroup::query()->where('status', ActiveFlag::Active)->orderBy('id')->get()->values();

        $kgaCat = $categories->get('KGA');
        $gigCat = $categories->get('GIG');
        $proCat = $categories->get('PRO');
        $umuTt = $tariffTypes->get('UMU');
        $jknTt = $tariffTypes->get('JKN');

        if ($kgaCat === null || $gigCat === null || $proCat === null || $umuTt === null || $jknTt === null) {
            return;
        }

        $umuComps = $umuTt->components->values();
        $jknComps = $jknTt->components->values();

        if ($umuComps->count() < 2 || $jknComps->count() < 2) {
            return;
        }

        $poliUmum = $polyclinics->get('DEMO-UMUM');
        $poliGigi = $polyclinics->get('DEMO-GIGI');
        $poliAnak = $polyclinics->get('DEMO-ANAK');

        $proc1 = MedicalProcedure::create([
            'kode' => 'TND-KGA-01',
            'nama' => 'Konsultasi Dokter Spesialis',
            'id_kategori' => $kgaCat->id,
            'id_jenis_tarif' => $umuTt->id,
            'harga' => 150000,
            'status' => '1',
            'icd9_code' => '89.52',
        ]);

        MedicalProcedureTariffComponent::create([
            'id_tarif_tindakan' => $proc1->id,
            'id_map_jenis_tarif_komponen' => $umuComps[0]->id,
            'harga' => 90000,
            'status' => ActiveFlag::Active,
        ]);
        MedicalProcedureTariffComponent::create([
            'id_tarif_tindakan' => $proc1->id,
            'id_map_jenis_tarif_komponen' => $umuComps[1]->id,
            'harga' => 60000,
            'status' => ActiveFlag::Active,
        ]);
        MedicalProcedureTariffComponent::create([
            'id_tarif_tindakan' => $proc1->id,
            'id_map_jenis_tarif_komponen' => $jknComps[0]->id,
            'harga' => 70000,
            'status' => ActiveFlag::Active,
        ]);
        MedicalProcedureTariffComponent::create([
            'id_tarif_tindakan' => $proc1->id,
            'id_map_jenis_tarif_komponen' => $jknComps[1]->id,
            'harga' => 30000,
            'status' => ActiveFlag::Active,
        ]);

        if ($poliUmum !== null) {
            MedicalProcedurePolyclinic::create([
                'id_ref_tarif_tindakan' => $proc1->id,
                'id_poliklinik' => $poliUmum->id,
                'status' => ActiveFlag::Active,
            ]);
        }
        if ($poliAnak !== null) {
            MedicalProcedurePolyclinic::create([
                'id_ref_tarif_tindakan' => $proc1->id,
                'id_poliklinik' => $poliAnak->id,
                'status' => ActiveFlag::Active,
            ]);
        }
        if ($reportGroups->get(0) !== null) {
            MedicalProcedureReportGroup::create([
                'id_ref_tarif_tindakan' => $proc1->id,
                'id_kelompok_laporan' => $reportGroups[0]->id,
                'status' => ActiveFlag::Active,
            ]);
        }

        $proc2 = MedicalProcedure::create([
            'kode' => 'TND-GIG-01',
            'nama' => 'Scaling & Pembersihan Karang Gigi',
            'id_kategori' => $gigCat->id,
            'id_jenis_tarif' => $umuTt->id,
            'harga' => 200000,
            'status' => '1',
            'icd9_code' => null,
        ]);

        MedicalProcedureTariffComponent::create([
            'id_tarif_tindakan' => $proc2->id,
            'id_map_jenis_tarif_komponen' => $umuComps[0]->id,
            'harga' => 120000,
            'status' => ActiveFlag::Active,
        ]);
        MedicalProcedureTariffComponent::create([
            'id_tarif_tindakan' => $proc2->id,
            'id_map_jenis_tarif_komponen' => $umuComps[1]->id,
            'harga' => 80000,
            'status' => ActiveFlag::Active,
        ]);
        if ($poliGigi !== null) {
            MedicalProcedurePolyclinic::create([
                'id_ref_tarif_tindakan' => $proc2->id,
                'id_poliklinik' => $poliGigi->id,
                'status' => ActiveFlag::Active,
            ]);
        }
        if ($reportGroups->get(1) !== null) {
            MedicalProcedureReportGroup::create([
                'id_ref_tarif_tindakan' => $proc2->id,
                'id_kelompok_laporan' => $reportGroups[1]->id,
                'status' => ActiveFlag::Active,
            ]);
        }

        $proc3 = MedicalProcedure::create([
            'kode' => 'TND-BED-01',
            'nama' => 'Eksisi Luka Minor (Arsip Demo)',
            'id_kategori' => $proCat->id,
            'id_jenis_tarif' => $jknTt->id,
            'harga' => 100000,
            'status' => '0',
            'icd9_code' => '99.29',
        ]);
        MedicalProcedureTariffComponent::create([
            'id_tarif_tindakan' => $proc3->id,
            'id_map_jenis_tarif_komponen' => $jknComps[0]->id,
            'harga' => 70000,
            'status' => ActiveFlag::Active,
        ]);
        MedicalProcedureTariffComponent::create([
            'id_tarif_tindakan' => $proc3->id,
            'id_map_jenis_tarif_komponen' => $jknComps[1]->id,
            'harga' => 30000,
            'status' => ActiveFlag::Active,
        ]);
    }

    private function seedProcedurePackages(): void
    {
        if (ProcedurePackage::query()->withDeleted()->lockForUpdate()->first(['id']) !== null) {
            return;
        }

        $procedures = MedicalProcedure::query()
            ->where('status', '1')
            ->orderBy('id')
            ->get()
            ->keyBy('kode');

        $procKga = $procedures->get('TND-KGA-01');
        $procGig = $procedures->get('TND-GIG-01');

        if ($procKga === null || $procGig === null) {
            return;
        }

        $pkg1 = ProcedurePackage::create([
            'nama' => 'Paket Konsultasi & Scaling Gigi',
            'status' => ActiveFlag::Active,
        ]);
        ProcedurePackageItem::create([
            'id_ref_paket_tindakan' => $pkg1->id,
            'id_ref_tarif_tindakan' => $procKga->id,
            'status' => ActiveFlag::Active,
        ]);
        ProcedurePackageItem::create([
            'id_ref_paket_tindakan' => $pkg1->id,
            'id_ref_tarif_tindakan' => $procGig->id,
            'status' => ActiveFlag::Active,
        ]);

        $pkg2 = ProcedurePackage::create([
            'nama' => 'Paket Pemeriksaan Poliklinik',
            'status' => ActiveFlag::Active,
        ]);
        ProcedurePackageItem::create([
            'id_ref_paket_tindakan' => $pkg2->id,
            'id_ref_tarif_tindakan' => $procKga->id,
            'status' => ActiveFlag::Active,
        ]);
    }

    private function seedProcedureUserMappings(): void
    {
        if (ProcedureUserMapping::query()->withDeleted()->lockForUpdate()->first(['id']) !== null) {
            return;
        }

        $procedure = MedicalProcedure::query()
            ->where('status', '1')
            ->where('kode', 'TND-KGA-01')
            ->first();

        $employees = Employee::query()
            ->where('status', ActiveFlag::Active)
            ->orderBy('id')
            ->limit(2)
            ->get(['id']);

        if ($procedure === null || $employees->isEmpty()) {
            return;
        }

        foreach ($employees as $employee) {
            ProcedureUserMapping::create([
                'id_ref_tindakan' => $procedure->id,
                'id_aktor' => $employee->id,
                'status' => 1,
            ]);
        }
    }
}
