<?php

namespace Database\Seeders;

use App\Enums\ActiveFlag;
use App\Enums\GuarantorType;
use App\Enums\PolyclinicServiceType;
use App\Models\MasterData\ActivityType;
use App\Models\MasterData\DietType;
use App\Models\MasterData\District;
use App\Models\MasterData\Education;
use App\Models\MasterData\Guarantor;
use App\Models\MasterData\LetterType;
use App\Models\MasterData\Occupation;
use App\Models\MasterData\Polyclinic;
use App\Models\MasterData\Province;
use App\Models\MasterData\Regency;
use App\Models\MasterData\ServiceType;
use App\Models\MasterData\Village;

final class BasicDataDevelopmentSeeder extends DevelopmentModuleSeeder
{
    public const array MENU_LABELS = [
        Polyclinic::MENU_LINK => 'Poliklinik',
        Regency::MENU_LINK => 'Kabupaten/Kota',
        District::MENU_LINK => 'Kecamatan',
        Village::MENU_LINK => 'Kelurahan',
        Education::MENU_LINK => 'Pendidikan',
        Occupation::MENU_LINK => 'Pekerjaan',
        Guarantor::MENU_LINK => 'Jenis Asuransi',
        ServiceType::MENU_LINK => 'Jenis Layanan',
        DietType::MENU_LINK => 'Asuhan Gizi',
        ActivityType::MENU_LINK => 'Jenis Kegiatan',
        LetterType::MENU_LINK => 'Surat-Surat',
    ];

    protected function seed(): void
    {
        $this->seedPolyclinics();
        $this->seedRegencies();
        $this->seedDistricts();
        $this->seedVillages();
        $this->seedEducations();
        $this->seedOccupations();
        $this->seedGuarantors();
        $this->seedServiceTypes();
        $this->seedDietTypes();
        $this->seedActivityTypes();
        $this->seedLetterTypes();
    }

    private function seedPolyclinics(): void
    {
        if (Polyclinic::query()->withDeleted()->lockForUpdate()->first(['id']) !== null) {
            return;
        }

        $polyclinics = [
            ['kode' => 'DEMO-UMUM', 'nama' => 'Poliklinik Umum', 'kuota' => 40, 'kuota_jkn' => 30, 'status' => ActiveFlag::Active],
            ['kode' => 'DEMO-GIGI', 'nama' => 'Poliklinik Gigi', 'kuota' => 20, 'kuota_jkn' => 12, 'status' => ActiveFlag::Active],
            ['kode' => 'DEMO-ANAK', 'nama' => 'Poliklinik Anak', 'kuota' => 30, 'kuota_jkn' => 20, 'status' => ActiveFlag::Active],
            ['kode' => 'DEMO-MATA', 'nama' => 'Poliklinik Mata', 'kuota' => 15, 'kuota_jkn' => 10, 'status' => ActiveFlag::Inactive],
        ];

        foreach ($polyclinics as $polyclinic) {
            Polyclinic::create($polyclinic + ['jenis' => PolyclinicServiceType::RawatJalan]);
        }
    }

    private function seedRegencies(): void
    {
        if (Province::query()->withDeleted()->lockForUpdate()->first(['id']) !== null
            || Regency::query()->withDeleted()->lockForUpdate()->first(['id']) !== null) {
            return;
        }

        Province::create(['id' => '00', 'nama' => 'Provinsi Demo', 'kode_provinsi' => 'DEMO']);
        Regency::create(['id' => '1', 'id_provinsi' => '00', 'nama' => 'Kabupaten Demo Utara', 'kode_kabupaten' => 'DEMO-UTARA']);
        Regency::create(['id' => '2', 'id_provinsi' => '00', 'nama' => 'Kota Demo Selatan', 'kode_kabupaten' => 'DEMO-SELATAN']);
    }

    private function seedDistricts(): void
    {
        if (District::query()->withDeleted()->lockForUpdate()->first(['id']) !== null) {
            return;
        }

        $demoRegencies = Regency::query()->where('status', 1)->where('id_provinsi', '00')
            ->whereIn('kode_kabupaten', ['DEMO-UTARA', 'DEMO-SELATAN'])->orderBy('id')->lockForUpdate()
            ->get(['id', 'kode_kabupaten']);

        foreach ($demoRegencies as $index => $regency) {
            $area = $regency->kode_kabupaten === 'DEMO-UTARA' ? 'Utara' : 'Selatan';
            District::create([
                'id' => (string) ($index + 1),
                'id_kabupaten' => $regency->id,
                'nama' => "Kecamatan Demo {$area}",
                'kode_kecamatan' => 'KEC-DEMO-'.strtoupper($area),
            ]);
        }
    }

    private function seedVillages(): void
    {
        if (Village::query()->withDeleted()->lockForUpdate()->first(['id']) !== null) {
            return;
        }

        $demoDistricts = District::query()->where('status', 1)
            ->whereIn('kode_kecamatan', ['KEC-DEMO-UTARA', 'KEC-DEMO-SELATAN'])->orderBy('id')->lockForUpdate()
            ->get(['id', 'kode_kecamatan']);

        foreach ($demoDistricts as $district) {
            $area = $district->kode_kecamatan === 'KEC-DEMO-UTARA' ? 'Utara' : 'Selatan';
            Village::create([
                'id_kecamatan' => $district->id,
                'nama' => "Kelurahan Demo {$area}",
                'kode_kelurahan' => 'KEL-DEMO-'.strtoupper($area),
            ]);
        }
    }

    private function seedEducations(): void
    {
        if (Education::query()->withDeleted()->lockForUpdate()->first(['id']) !== null) {
            return;
        }

        foreach (['SD', 'SMP', 'SMA / SMK', 'D3', 'S1', 'S2'] as $level) {
            Education::create([
                'pendidikan' => $level,
                'status' => ActiveFlag::Active,
            ]);
        }
    }

    private function seedOccupations(): void
    {
        if (Occupation::query()->withDeleted()->lockForUpdate()->first(['id']) !== null) {
            return;
        }

        foreach (['PNS / ASN', 'TNI / Polri', 'Pegawai Swasta', 'Wiraswasta', 'Pelajar / Mahasiswa', 'Ibu Rumah Tangga'] as $occupation) {
            Occupation::create([
                'pekerjaan' => $occupation,
                'status' => ActiveFlag::Active,
            ]);
        }
    }

    private function seedGuarantors(): void
    {
        if (Guarantor::query()->withDeleted()->lockForUpdate()->first(['id']) !== null) {
            return;
        }

        $guarantors = [
            ['jenis_asuransi' => 'UMUM', 'pemerintah' => false, 'type' => GuarantorType::Umum, 'id_inacbg' => '', 'kode' => 'UMUM'],
            ['jenis_asuransi' => 'BPJS KESEHATAN', 'pemerintah' => true, 'type' => GuarantorType::Bpjs, 'id_inacbg' => '3', 'kode' => 'JKN'],
            ['jenis_asuransi' => 'JASA RAHARJA', 'pemerintah' => true, 'type' => GuarantorType::Private, 'id_inacbg' => '4', 'kode' => 'JR'],
            ['jenis_asuransi' => 'ASURANSI SWASTA', 'pemerintah' => false, 'type' => GuarantorType::Private, 'id_inacbg' => '', 'kode' => 'SWASTA'],
        ];

        foreach ($guarantors as $guarantor) {
            Guarantor::create($guarantor + ['status' => 1]);
        }
    }

    private function seedServiceTypes(): void
    {
        if (ServiceType::query()->withDeleted()->lockForUpdate()->first(['id']) !== null) {
            return;
        }

        foreach (['Penyakit Dalam', 'Bedah', 'Kesehatan Anak', 'Gigi & Mulut', 'Umum', 'Pelayanan Gawat Darurat'] as $name) {
            ServiceType::create([
                'nama' => $name,
                'tipe' => 'RL 3.1',
                'status' => ActiveFlag::Active,
            ]);
        }
    }

    private function seedDietTypes(): void
    {
        if (DietType::query()->withDeleted()->lockForUpdate()->first(['id']) !== null) {
            return;
        }

        $dietTypes = [
            ['nama' => 'Diet Biasa', 'deskripsi' => 'Makanan biasa tanpa pantangan khusus.'],
            ['nama' => 'Diet Rendah Garam', 'deskripsi' => 'Pembatasan asupan natrium untuk pasien hipertensi.'],
            ['nama' => 'Diet Rendah Lemak', 'deskripsi' => 'Pembatasan lemak jenuh dan kolesterol.'],
            ['nama' => 'Diet Diabetes Melitus', 'deskripsi' => 'Pengaturan kalori dan karbohidrat pasien DM.'],
            ['nama' => 'Diet Jantung', 'deskripsi' => 'Porsi bertahap dengan tekstur mudah cerna.'],
        ];

        foreach ($dietTypes as $dietType) {
            DietType::create($dietType + ['status' => ActiveFlag::Active]);
        }
    }

    private function seedActivityTypes(): void
    {
        if (ActivityType::query()->withDeleted()->lockForUpdate()->first(['id']) !== null) {
            return;
        }

        $radiologi = ActivityType::create(['nama' => 'Radiologi', 'status' => true]);
        $radiodiagnostik = ActivityType::create(['parent_id' => $radiologi->id, 'nama' => 'Radiodiagnostik', 'status' => true]);
        $radiotherapi = ActivityType::create(['parent_id' => $radiologi->id, 'nama' => 'Radiotherapi', 'status' => true]);

        ActivityType::create(['parent_id' => $radiodiagnostik->id, 'nama' => 'C.T. Scan', 'status' => true]);
        ActivityType::create(['parent_id' => $radiodiagnostik->id, 'nama' => 'Lain-lain', 'status' => true]);
        ActivityType::create(['parent_id' => $radiotherapi->id, 'nama' => 'Lain-lain', 'status' => true]);
    }

    private function seedLetterTypes(): void
    {
        if (LetterType::query()->withDeleted()->lockForUpdate()->first(['id']) !== null) {
            return;
        }

        $letterTypes = [
            ['nama' => 'Surat Sehat', 'deskripsi' => 'Surat keterangan kesehatan pasien.', 'resource' => 'surat_sehat.php'],
            ['nama' => 'Surat Sakit', 'deskripsi' => 'Surat keterangan sakit untuk istirahat.', 'resource' => 'surat_sakit.php'],
            ['nama' => 'Rujuk Internal', 'deskripsi' => 'Surat rujukan antar poliklinik internal.', 'resource' => 'rujuk_internal.php'],
            ['nama' => 'Rujuk Balik', 'deskripsi' => 'Surat rujukan balik ke FKTP asal.', 'resource' => 'rujuk_balik.php'],
            ['nama' => 'Surat Keterangan Dirawat', 'deskripsi' => 'Surat keterangan sedang menjalani rawat inap.', 'resource' => 'surat_dirawat.php'],
        ];

        foreach ($letterTypes as $letterType) {
            LetterType::create($letterType + ['status' => ActiveFlag::Active]);
        }
    }
}
