<?php

namespace Database\Seeders;

use App\Enums\ActiveFlag;
use App\Enums\GuarantorType;
use App\Enums\PolyclinicServiceType;
use App\Models\Access\GroupMenu;
use App\Models\Access\Menu;
use App\Models\Access\UserGroup;
use App\Models\MasterData\ActivityType;
use App\Models\MasterData\Bed;
use App\Models\MasterData\Building;
use App\Models\MasterData\DietType;
use App\Models\MasterData\District;
use App\Models\MasterData\Doctor;
use App\Models\MasterData\DoctorSchedule;
use App\Models\MasterData\Education;
use App\Models\MasterData\Employee;
use App\Models\MasterData\Floor;
use App\Models\MasterData\FollowUpHandling;
use App\Models\MasterData\GenericMedicine;
use App\Models\MasterData\Guarantor;
use App\Models\MasterData\Icd10Code;
use App\Models\MasterData\Icd9Cm;
use App\Models\MasterData\LaboratoryCategory;
use App\Models\MasterData\LaboratoryGroup;
use App\Models\MasterData\LaboratoryGroupItem;
use App\Models\MasterData\LaboratoryItem;
use App\Models\MasterData\LetterType;
use App\Models\MasterData\MasterPersonIndex;
use App\Models\MasterData\MedicalProcedure;
use App\Models\MasterData\MedicalProcedurePolyclinic;
use App\Models\MasterData\MedicalProcedureReportGroup;
use App\Models\MasterData\MedicalProcedureTariffComponent;
use App\Models\MasterData\MedicationSigna;
use App\Models\MasterData\Medicine;
use App\Models\MasterData\MedicineCategory;
use App\Models\MasterData\MedicineClassification;
use App\Models\MasterData\MedicinePackage;
use App\Models\MasterData\MedicinePackageItem;
use App\Models\MasterData\MedicineRoute;
use App\Models\MasterData\MedicineUnit;
use App\Models\MasterData\Occupation;
use App\Models\MasterData\Polyclinic;
use App\Models\MasterData\Position;
use App\Models\MasterData\ProcedureCategory;
use App\Models\MasterData\ProcedurePackage;
use App\Models\MasterData\ProcedurePackageItem;
use App\Models\MasterData\ProcedureUserMapping;
use App\Models\MasterData\Province;
use App\Models\MasterData\RadiologyCategory;
use App\Models\MasterData\RadiologyGroup;
use App\Models\MasterData\RadiologyGroupItemGroup;
use App\Models\MasterData\RadiologyItem;
use App\Models\MasterData\RadiologyItemGroup;
use App\Models\MasterData\RadiologyType;
use App\Models\MasterData\Regency;
use App\Models\MasterData\ReportGroup;
use App\Models\MasterData\Room;
use App\Models\MasterData\RoomClass;
use App\Models\MasterData\ServiceType;
use App\Models\MasterData\Specialization;
use App\Models\MasterData\Supplier;
use App\Models\MasterData\TariffComponent;
use App\Models\MasterData\TariffType;
use App\Models\MasterData\TariffTypeComponent;
use App\Models\MasterData\Village;
use App\Models\MasterData\Ward;
use App\Models\MasterData\Warehouse;
use App\Models\User;
use App\Support\Editor;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use LogicException;

final class DevelopmentSeeder extends Seeder
{
    private const DEMO_NAME = 'Admin Pengembangan';

    private const DEMO_GROUP = 'Pengembangan Lokal';

    public function run(): void
    {
        if (! app()->isLocal()) {
            throw new LogicException('DevelopmentSeeder hanya dapat dijalankan di lingkungan lokal.');
        }

        DB::transaction(function (): void {
            $admin = User::query()->withDeleted()->exists()
                ? User::query()->where('username', 'admin')->where('nama', self::DEMO_NAME)->first()
                : $this->createDemoAdmin();
            $membership = $admin?->memberships()->usable()
                ->whereHas('group', fn ($query) => $query->where('nama', self::DEMO_GROUP))
                ->with('group')
                ->first();

            if (! $admin?->isActive() || $membership?->group === null) {
                $this->command?->info('Grup akun demo tidak ditemukan; data akun dan izin SIMRS dilewati.');

                return;
            }

            Editor::actAs($admin->id, function () use ($membership): void {
                $menus = [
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
                    Doctor::MENU_LINK => 'Dokter',
                    DoctorSchedule::MENU_LINK => 'Jadwal Dokter',
                    Employee::MENU_LINK => 'Pegawai',
                    Position::MENU_LINK => 'Jabatan',
                    ProcedureCategory::MENU_LINK => 'Kategori Tindakan',
                    TariffComponent::MENU_LINK => 'Komponen',
                    TariffType::MENU_LINK => 'Jenis Tarif',
                    MedicalProcedure::MENU_LINK => 'Tindakan',
                    ProcedurePackage::MENU_LINK => 'Paket Tindakan',
                    ProcedureUserMapping::MENU_LINK => 'Mapping Tindakan User',
                    LaboratoryCategory::MENU_LINK => 'Kategori Lab',
                    LaboratoryItem::MENU_LINK => 'Item Lab',
                    LaboratoryGroup::MENU_LINK => 'Grup Lab',
                    RadiologyCategory::MENU_LINK => 'Kategori Rad',
                    RadiologyType::MENU_LINK => 'Tipe Rad',
                    RadiologyItemGroup::MENU_LINK => 'Kelompok Item Rad',
                    RadiologyItem::MENU_LINK => 'Item Rad',
                    RadiologyGroup::MENU_LINK => 'Grup Rad',
                    MedicineCategory::MENU_LINK => 'Kategori Obat',
                    MedicineUnit::MENU_LINK => 'Satuan Obat',
                    Medicine::MENU_LINK => 'Obat',
                    Supplier::MENU_LINK => 'Supplier',
                    Warehouse::MENU_LINK => 'Gudang',
                    MedicineRoute::MENU_LINK => 'Jalur Masuk Obat',
                    MedicationSigna::MENU_LINK => 'Signa Obat',
                    MedicinePackage::MENU_LINK => 'Master Paket Obat',
                    Building::MENU_LINK => 'Gedung',
                    Floor::MENU_LINK => 'Lantai',
                    Ward::MENU_LINK => 'Bangsal',
                    Room::MENU_LINK => 'Kamar',
                    Bed::MENU_LINK => 'Bed',
                    RoomClass::MENU_LINK => 'Kelas',
                    Icd10Code::MENU_LINK => 'ICD-10',
                    Icd9Cm::MENU_LINK => 'ICD-9',
                    FollowUpHandling::MENU_LINK => 'Penanganan Lanjutan',
                ];

                foreach ($menus as $link => $name) {
                    $menu = Menu::query()->firstOrCreate(
                        ['link_modul' => $link],
                        [
                            'nama_modul' => $name,
                            'branch' => 0,
                            'branch_child' => 0,
                            'status' => 1,
                            'icon_modul' => '',
                            'icon_menu' => '',
                            'order' => 1,
                            'st' => 'menu_modul',
                        ],
                    );

                    GroupMenu::query()->firstOrCreate(
                        ['id_user_group' => $membership->id_user_group, 'id_modul' => $menu->id],
                        ['status' => 1],
                    );
                }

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
                $this->seedSpecializations();
                $this->seedDoctors();
                $this->seedDoctorSchedules();
                $this->seedPositions();
                $this->seedEmployees();
                $this->seedProcedureCategories();
                $this->seedTariffComponents();
                $this->seedTariffTypes();
                $this->seedIcd9Cms();
                $this->seedReportGroups();
                $this->seedMedicalProcedures();
                $this->seedProcedurePackages();
                $this->seedProcedureUserMappings();
                $this->seedLaboratoryCategories();
                $this->seedLaboratoryItems();
                $this->seedLaboratoryGroups();
                $this->seedRadiologyCategories();
                $this->seedRadiologyTypes();
                $this->seedRadiologyItemGroups();
                $this->seedRadiologyItems();
                $this->seedRadiologyGroups();
                $this->seedMedicineCategories();
                $this->seedMedicineUnits();
                $this->seedMedicineClassifications();
                $this->seedMedicineRoutes();
                $this->seedGenericMedicines();
                $this->seedMedicines();
                $this->seedSuppliers();
                $this->seedWarehouses();
                $this->seedMedicationSignas();
                $this->seedMedicinePackages();
                $this->seedBuildings();
                $this->seedFloors();
                $this->seedWards();
                $this->seedRoomClasses();
                $this->seedRooms();
                $this->seedBeds();
                $this->seedIcd10Codes();
                $this->seedFollowUpHandlings();
            });
        });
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

    private function seedSpecializations(): void
    {
        if (Specialization::query()->withDeleted()->lockForUpdate()->first(['id']) !== null) {
            return;
        }

        $specializations = [
            ['kode' => 'SP-UMUM', 'nama_spesialisasi' => 'Dokter Umum', 'title' => 'dr.'],
            ['kode' => 'SP-PD', 'nama_spesialisasi' => 'Penyakit Dalam', 'title' => 'Sp.PD'],
            ['kode' => 'SP-A', 'nama_spesialisasi' => 'Anak', 'title' => 'Sp.A'],
            ['kode' => 'SP-OG', 'nama_spesialisasi' => 'Kebidanan & Kandungan', 'title' => 'Sp.OG'],
            ['kode' => 'SP-B', 'nama_spesialisasi' => 'Bedah Umum', 'title' => 'Sp.B'],
        ];

        foreach ($specializations as $specialization) {
            Specialization::create($specialization + ['status' => ActiveFlag::Active]);
        }
    }

    private function seedDoctors(): void
    {
        if (Doctor::query()->withDeleted()->lockForUpdate()->first(['id']) !== null) {
            return;
        }

        $spPd = Specialization::query()->where('kode', 'SP-PD')->first(['id']);
        $spAnak = Specialization::query()->where('kode', 'SP-A')->first(['id']);
        $education = Education::query()->where('status', ActiveFlag::Active)->orderBy('id')->first(['id']);
        $occupation = Occupation::query()->where('status', ActiveFlag::Active)->orderBy('id')->first(['id']);
        $village = Village::query()->with('district.regency')->where('status', 1)->orderBy('id')->first();

        $demos = [
            [
                'person' => [
                    'no_ktp' => '3320010101850001',
                    'nama' => 'dr. Ahmad Pratama, Sp.PD',
                    'gender' => 'L',
                    'tempat_lahir' => 'Semarang',
                    'tgl_lahir' => '1985-01-12',
                    'no_hp' => '081234560001',
                    'email' => 'ahmad.pratama@bigsirs.local',
                    'agama' => 'Islam',
                    'kebangsaan' => 'WNI',
                    'gol_darah' => 'O',
                    'status_perkawinan' => 'Kawin',
                    'alamat' => 'Jl. Kesehatan No. 10',
                ],
                'doctor' => [
                    'id_spesialisasi' => $spPd?->id,
                    'no_str' => 'STR-DEMO-0001',
                    'sip' => 'SIP/440/0001/2026',
                    'masa_berlaku' => '2028-12-31',
                    'kode_dpjp' => '120001',
                    'kode_antrian' => 'A',
                    'status' => ActiveFlag::Active,
                ],
            ],
            [
                'person' => [
                    'no_ktp' => '3320024506880002',
                    'nama' => 'dr. Sinta Dewi, Sp.A',
                    'gender' => 'P',
                    'tempat_lahir' => 'Yogyakarta',
                    'tgl_lahir' => '1988-06-25',
                    'no_hp' => '081234560002',
                    'email' => 'sinta.dewi@bigsirs.local',
                    'agama' => 'Kristen',
                    'kebangsaan' => 'WNI',
                    'gol_darah' => 'A',
                    'status_perkawinan' => 'Kawin',
                    'alamat' => 'Jl. Melati No. 5',
                ],
                'doctor' => [
                    'id_spesialisasi' => $spAnak?->id,
                    'no_str' => 'STR-DEMO-0002',
                    'sip' => 'SIP/440/0002/2026',
                    'masa_berlaku' => '2029-06-30',
                    'kode_dpjp' => '120002',
                    'kode_antrian' => 'B',
                    'status' => ActiveFlag::Active,
                ],
            ],
        ];

        foreach ($demos as $item) {
            $mpi = MasterPersonIndex::create([
                ...$item['person'],
                'id_pendidikan' => $education?->id,
                'id_pekerjaan' => $occupation?->id,
                'id_provinsi' => $village?->district?->regency?->id_provinsi,
                'id_kabupaten' => $village?->district?->id_kabupaten,
                'id_kecamatan' => $village?->id_kecamatan,
                'id_kelurahan' => $village !== null ? (string) $village->id : null,
                'jenis_person' => 'dokter',
                'status' => ActiveFlag::Active,
            ]);

            Doctor::create([
                ...$item['doctor'],
                'id_mpi' => $mpi->id,
            ]);
        }
    }

    private function seedDoctorSchedules(): void
    {
        if (DoctorSchedule::query()->withoutGlobalScope('active_schedule')->lockForUpdate()->first(['id']) !== null) {
            return;
        }

        $doctors = Doctor::query()->where('status', ActiveFlag::Active)->orderBy('id')->get(['id']);
        $polyclinics = Polyclinic::query()->where('status', ActiveFlag::Active)->orderBy('id')->get(['id']);
        if ($doctors->isEmpty() || $polyclinics->isEmpty()) {
            return;
        }

        $firstDoctor = $doctors->first();
        $secondDoctor = $doctors->get(1, $firstDoctor);
        $firstPoly = $polyclinics->first();
        $secondPoly = $polyclinics->get(1, $firstPoly);

        $schedules = [
            [
                'id_dokter' => $firstDoctor->id,
                'id_poliklinik' => $firstPoly->id,
                'index_hari' => 1,
                'hari_praktik' => DoctorSchedule::DAY_NAMES[1],
                'jam_mulai' => '08:00:00',
                'jam_selesai' => '12:00:00',
                'kuota_online' => 20,
                'libur' => 0,
            ],
            [
                'id_dokter' => $firstDoctor->id,
                'id_poliklinik' => $firstPoly->id,
                'index_hari' => 3,
                'hari_praktik' => DoctorSchedule::DAY_NAMES[3],
                'jam_mulai' => '13:00:00',
                'jam_selesai' => '16:00:00',
                'kuota_online' => 15,
                'libur' => 0,
            ],
            [
                'id_dokter' => $secondDoctor->id,
                'id_poliklinik' => $secondPoly->id,
                'index_hari' => 2,
                'hari_praktik' => DoctorSchedule::DAY_NAMES[2],
                'jam_mulai' => '09:00:00',
                'jam_selesai' => '13:00:00',
                'kuota_online' => 10,
                'libur' => 0,
            ],
        ];

        foreach ($schedules as $schedule) {
            DoctorSchedule::create($schedule + ['status' => ActiveFlag::Active]);
        }
    }

    private function seedPositions(): void
    {
        if (Position::query()->withDeleted()->lockForUpdate()->first(['id']) !== null) {
            return;
        }

        foreach ([
            ['kode' => 'JBT-DIR', 'jabatan' => 'Direktur Rumah Sakit', 'deskripsi' => 'Pimpinan operasional rumah sakit'],
            ['kode' => 'JBT-PRW', 'jabatan' => 'Perawat Pelaksana', 'deskripsi' => 'Tenaga keperawatan klinis'],
            ['kode' => 'JBT-APT', 'jabatan' => 'Apoteker', 'deskripsi' => 'Tenaga kefarmasian instalasi farmasi'],
            ['kode' => 'JBT-ADM', 'jabatan' => 'Staf Administrasi', 'deskripsi' => 'Tenaga administrasi dan pendaftaran'],
        ] as $item) {
            Position::create([
                ...$item,
                'status' => ActiveFlag::Active,
            ]);
        }
    }

    private function seedEmployees(): void
    {
        if (Employee::query()->withArchived()->lockForUpdate()->first(['id']) !== null) {
            return;
        }

        $nurse = Position::query()->where('kode', 'JBT-PRW')->first();
        $pharmacist = Position::query()->where('kode', 'JBT-APT')->first();
        $education = Education::query()->where('status', ActiveFlag::Active)->orderBy('id')->first();
        $occupation = Occupation::query()->where('status', ActiveFlag::Active)->orderBy('id')->first();
        $village = Village::query()->with('district.regency')->where('status', 1)->orderBy('id')->first();

        $demos = [
            [
                'person' => [
                    'no_ktp' => '3320010101860001',
                    'nama' => 'Siti Aminah, S.Kep., Ns',
                    'tempat_lahir' => 'Jepara',
                    'tgl_lahir' => '1986-03-14',
                    'gender' => 'P',
                    'gol_darah' => 'O',
                    'agama' => 'Islam',
                    'status_perkawinan' => 'Kawin',
                    'kebangsaan' => 'WNI',
                    'alamat' => 'Jl. Kartini No. 18, Jepara',
                    'kode_pos' => '59411',
                    'no_hp' => '081211112222',
                ],
                'employee' => [
                    'nip' => '198603142010012001',
                    'id_jabatan' => $nurse?->id,
                ],
            ],
            [
                'person' => [
                    'no_ktp' => '3320024506890002',
                    'nama' => 'Bambang Pratama, S.Farm., Apt',
                    'tempat_lahir' => 'Semarang',
                    'tgl_lahir' => '1989-06-25',
                    'gender' => 'L',
                    'gol_darah' => 'A',
                    'agama' => 'Islam',
                    'status_perkawinan' => 'Belum Kawin',
                    'kebangsaan' => 'WNI',
                    'alamat' => 'Jl. Pemuda No. 45, Semarang',
                    'kode_pos' => '50132',
                    'no_hp' => '081322223333',
                ],
                'employee' => [
                    'nip' => '198906252014031002',
                    'id_jabatan' => $pharmacist?->id,
                ],
            ],
        ];

        foreach ($demos as $item) {
            $mpi = MasterPersonIndex::create([
                ...$item['person'],
                'id_pendidikan' => $education?->id,
                'id_pekerjaan' => $occupation?->id,
                'id_provinsi' => $village?->district?->regency?->id_provinsi,
                'id_kabupaten' => $village?->district?->id_kabupaten,
                'id_kecamatan' => $village?->id_kecamatan,
                'id_kelurahan' => $village !== null ? (string) $village->id : null,
                'jenis_person' => 'karyawan',
                'status' => ActiveFlag::Active,
            ]);

            Employee::create([
                ...$item['employee'],
                'id_mpi' => $mpi->id,
                'status' => ActiveFlag::Active,
            ]);
        }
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

    private function seedRadiologyCategories(): void
    {
        if (RadiologyCategory::query()->withDeleted()->lockForUpdate()->first(['id']) !== null) {
            return;
        }

        $categories = [
            [
                'nama' => 'Radiografi Konvensional',
                'deskripsi' => 'Pemeriksaan rontgen konvensional polos.',
                'status' => '1',
                'loinc_code' => '24606-6',
                'loinc_url' => 'https://loinc.org/24606-6/',
                'snomed_code' => '363680008',
                'snomed_url' => 'https://snomed.info/id/363680008',
            ],
            [
                'nama' => 'Ultrasonografi',
                'deskripsi' => 'Pemeriksaan ultrasonografi (USG) organ.',
                'status' => '1',
                'loinc_code' => '24598-5',
                'loinc_url' => 'https://loinc.org/24598-5/',
                'snomed_code' => '16310003',
                'snomed_url' => 'https://snomed.info/id/16310003',
            ],
            [
                'nama' => 'CT Scan',
                'deskripsi' => 'Pemeriksaan tomografi komputer.',
                'status' => '1',
                'loinc_code' => '24725-4',
                'loinc_url' => 'https://loinc.org/24725-4/',
                'snomed_code' => null,
                'snomed_url' => null,
            ],
            [
                'nama' => 'Radiologi Lama (Nonaktif)',
                'deskripsi' => 'Contoh kategori radiologi nonaktif.',
                'status' => '0',
                'loinc_code' => null,
                'loinc_url' => null,
                'snomed_code' => null,
                'snomed_url' => null,
            ],
        ];

        foreach ($categories as $category) {
            RadiologyCategory::create($category);
        }
    }

    private function seedRadiologyTypes(): void
    {
        if (RadiologyType::query()->withDeleted()->lockForUpdate()->first(['id']) !== null) {
            return;
        }

        $types = [
            [
                'nama' => 'Foto Polos',
                'deskripsi' => 'Pemeriksaan radiografi polos standar.',
                'status' => 1,
            ],
            [
                'nama' => 'Kontras',
                'deskripsi' => 'Pemeriksaan radiologi dengan media kontras.',
                'status' => 1,
            ],
            [
                'nama' => 'Intervensi',
                'deskripsi' => 'Tindakan radiologi intervensional.',
                'status' => 1,
            ],
            [
                'nama' => 'Tipe Rad Lama (Nonaktif)',
                'deskripsi' => 'Contoh tipe radiologi nonaktif.',
                'status' => 0,
            ],
        ];

        foreach ($types as $type) {
            RadiologyType::create($type);
        }
    }

    private function seedRadiologyItemGroups(): void
    {
        if (RadiologyItemGroup::query()->withDeleted()->lockForUpdate()->first(['id']) !== null) {
            return;
        }

        $groups = [
            [
                'nama' => 'Thorax & Paru',
                'deskripsi' => 'Kelompok pemeriksaan radiologi area dada dan paru.',
                'status' => '1',
            ],
            [
                'nama' => 'Kepala & Leher',
                'deskripsi' => 'Kelompok pemeriksaan radiologi kranial dan servikal.',
                'status' => '1',
            ],
            [
                'nama' => 'Abdomen & Pelvis',
                'deskripsi' => 'Kelompok pemeriksaan radiologi rongga perut dan panggul.',
                'status' => '1',
            ],
            [
                'nama' => 'Kelompok Rad Lama (Nonaktif)',
                'deskripsi' => 'Contoh kelompok item radiologi nonaktif.',
                'status' => '0',
            ],
        ];

        foreach ($groups as $group) {
            RadiologyItemGroup::create($group);
        }
    }

    private function seedRadiologyItems(): void
    {
        if (RadiologyItem::query()->withDeleted()->lockForUpdate()->first(['id']) !== null) {
            return;
        }

        $groupIds = RadiologyItemGroup::query()
            ->whereIn('nama', ['Thorax & Paru', 'Kepala & Leher', 'Abdomen & Pelvis'])
            ->pluck('id', 'nama');

        $items = [
            [
                'nama' => 'Rontgen Thorax PA',
                'id_kelompok_item_rad' => $groupIds->get('Thorax & Paru'),
                'status' => 1,
            ],
            [
                'nama' => 'Rontgen Thorax Lateral',
                'id_kelompok_item_rad' => $groupIds->get('Thorax & Paru'),
                'status' => 1,
            ],
            [
                'nama' => 'Rontgen Skull AP/Lateral',
                'id_kelompok_item_rad' => $groupIds->get('Kepala & Leher'),
                'status' => 1,
            ],
            [
                'nama' => 'Item Rad Lama (Nonaktif)',
                'id_kelompok_item_rad' => $groupIds->get('Abdomen & Pelvis'),
                'status' => 0,
            ],
        ];

        foreach ($items as $item) {
            RadiologyItem::create($item);
        }
    }

    private function seedRadiologyGroups(): void
    {
        if (RadiologyGroup::query()->withDeleted()->lockForUpdate()->first(['id']) !== null) {
            return;
        }

        $categoryIds = RadiologyCategory::query()->pluck('id', 'nama');
        $typeIds = RadiologyType::query()->pluck('id', 'nama');
        $activityIds = ActivityType::query()->pluck('id', 'nama');
        $itemGroupIds = RadiologyItemGroup::query()->pluck('id', 'nama');

        $groups = [
            [
                'nama' => 'Rontgen Thorax Standar',
                'id_kategori_rad' => $categoryIds->get('Radiografi Konvensional'),
                'id_tipe_rad' => $typeIds->get('Foto Polos'),
                'id_ref_jenis_kegiatan' => $activityIds->get('Radiodiagnostik'),
                'harga' => 150000,
                'harga_interpretasi' => 50000,
                'deskripsi' => 'Pemeriksaan foto polos dada standar.',
                'status' => 1,
                'loinc_code' => '24606-6',
                'loinc_url' => 'https://loinc.org/24606-6/',
                'item_groups' => ['Thorax & Paru'],
            ],
            [
                'nama' => 'CT Scan Kepala Tanpa Kontras',
                'id_kategori_rad' => $categoryIds->get('CT Scan'),
                'id_tipe_rad' => $typeIds->get('Foto Polos'),
                'id_ref_jenis_kegiatan' => $activityIds->get('C.T. Scan'),
                'harga' => 850000,
                'harga_interpretasi' => 200000,
                'deskripsi' => 'Pemindaian CT Scan kepala non-kontras.',
                'status' => 1,
                'loinc_code' => '24725-4',
                'loinc_url' => 'https://loinc.org/24725-4/',
                'item_groups' => ['Kepala & Leher'],
            ],
            [
                'nama' => 'USG Abdomen Upper-Lower',
                'id_kategori_rad' => $categoryIds->get('Ultrasonografi'),
                'id_tipe_rad' => $typeIds->get('Kontras'),
                'id_ref_jenis_kegiatan' => $activityIds->get('Radiodiagnostik'),
                'harga' => 350000,
                'harga_interpretasi' => 100000,
                'deskripsi' => 'Ultrasonografi abdomen atas dan bawah.',
                'status' => 1,
                'loinc_code' => null,
                'loinc_url' => null,
                'item_groups' => ['Abdomen & Pelvis', 'Thorax & Paru'],
            ],
            [
                'nama' => 'Grup Rad Lama (Nonaktif)',
                'id_kategori_rad' => $categoryIds->get('Radiografi Konvensional'),
                'id_tipe_rad' => $typeIds->get('Foto Polos'),
                'id_ref_jenis_kegiatan' => $activityIds->get('Radiodiagnostik'),
                'harga' => 100000,
                'harga_interpretasi' => 25000,
                'deskripsi' => 'Contoh grup radiologi nonaktif.',
                'status' => 0,
                'loinc_code' => null,
                'loinc_url' => null,
                'item_groups' => [],
            ],
        ];

        foreach ($groups as $payload) {
            $groupNames = $payload['item_groups'];
            unset($payload['item_groups']);

            $group = RadiologyGroup::create($payload);
            foreach ($groupNames as $groupName) {
                $itemGroupId = $itemGroupIds->get($groupName);
                if ($itemGroupId !== null) {
                    RadiologyGroupItemGroup::create([
                        'id_grup_rad' => $group->id,
                        'id_kelompok_rad' => $itemGroupId,
                        'status' => ActiveFlag::Active,
                    ]);
                }
            }
        }
    }

    private function seedMedicineCategories(): void
    {
        if (MedicineCategory::query()->withDeleted()->lockForUpdate()->first(['id']) !== null) {
            return;
        }

        $categories = [
            [
                'nama' => 'Analgesik',
                'deskripsi' => 'Obat pereda nyeri dan inflamasi.',
                'status' => '1',
            ],
            [
                'nama' => 'Antibiotik',
                'deskripsi' => 'Obat antimikroba untuk infeksi bakteri.',
                'status' => '1',
            ],
            [
                'nama' => 'Antipiretik',
                'deskripsi' => 'Obat penurun demam.',
                'status' => '1',
            ],
            [
                'nama' => 'Antasida',
                'deskripsi' => 'Obat penetral asam lambung.',
                'status' => '1',
            ],
            [
                'nama' => 'Kategori Obat Lama (Nonaktif)',
                'deskripsi' => 'Contoh kategori obat nonaktif.',
                'status' => '0',
            ],
        ];

        foreach ($categories as $category) {
            MedicineCategory::create($category);
        }
    }

    private function seedMedicineUnits(): void
    {
        if (MedicineUnit::query()->withDeleted()->lockForUpdate()->first(['id']) !== null) {
            return;
        }

        $units = [
            [
                'nama' => 'Tablet',
                'deskripsi' => 'Bentuk sediaan padat tablet.',
                'status' => '1',
            ],
            [
                'nama' => 'Kapsul',
                'deskripsi' => 'Bentuk sediaan kapsul.',
                'status' => '1',
            ],
            [
                'nama' => 'Botol',
                'deskripsi' => 'Kemasan botol untuk sediaan cair.',
                'status' => '1',
            ],
            [
                'nama' => 'Ampul',
                'deskripsi' => 'Wadah injeksi dosis tunggal.',
                'status' => '1',
            ],
            [
                'nama' => 'Satuan Obat Lama (Nonaktif)',
                'deskripsi' => 'Contoh satuan obat nonaktif.',
                'status' => '0',
            ],
        ];

        foreach ($units as $unit) {
            MedicineUnit::create($unit);
        }
    }

    private function seedMedicineClassifications(): void
    {
        if (MedicineClassification::query()->withDeleted()->lockForUpdate()->first(['id']) !== null) {
            return;
        }

        $classifications = [
            ['name' => 'Obat Bebas', 'description' => 'Golongan obat bebas berlogo hijau.', 'status' => 1],
            ['name' => 'Obat Bebas Terbatas', 'description' => 'Golongan obat bebas terbatas berlogo biru.', 'status' => 1],
            ['name' => 'Obat Keras', 'description' => 'Golongan obat keras dengan resep dokter.', 'status' => 1],
            ['name' => 'Golongan Lama (Nonaktif)', 'description' => 'Contoh golongan obat nonaktif.', 'status' => 0],
        ];

        foreach ($classifications as $classification) {
            MedicineClassification::create($classification);
        }
    }

    private function seedMedicineRoutes(): void
    {
        if (MedicineRoute::query()->withDeleted()->lockForUpdate()->first(['id']) !== null) {
            return;
        }

        $routes = [
            ['rute_obat' => 'Oral', 'obj_id' => 'MDCTx000000002', 'status' => 1],
            ['rute_obat' => 'Intravena', 'obj_id' => 'MDCTx000000003', 'status' => 1],
            ['rute_obat' => 'Topikal', 'obj_id' => 'MDCTx000000012', 'status' => 1],
            ['rute_obat' => 'Rute Lama (Nonaktif)', 'obj_id' => null, 'status' => 0],
        ];

        foreach ($routes as $route) {
            MedicineRoute::create($route);
        }
    }

    private function seedGenericMedicines(): void
    {
        if (GenericMedicine::query()->withDeleted()->lockForUpdate()->first(['id']) !== null) {
            return;
        }

        $generics = [
            ['nama_objek' => 'Paracetamol', 'sediaan' => 'Tablet 500 mg', 'status' => 1],
            ['nama_objek' => 'Amoxicillin', 'sediaan' => 'Kapsul 500 mg', 'status' => 1],
            ['nama_objek' => 'Omeprazole', 'sediaan' => 'Kapsul 20 mg', 'status' => 1],
            ['nama_objek' => 'Generik Lama (Nonaktif)', 'sediaan' => null, 'status' => 0],
        ];

        foreach ($generics as $generic) {
            GenericMedicine::create($generic);
        }
    }

    private function seedMedicines(): void
    {
        if (Medicine::query()->withDeleted()->lockForUpdate()->first(['id']) !== null) {
            return;
        }

        $units = MedicineUnit::query()->lockForUpdate()->pluck('id', 'nama');
        $categories = MedicineCategory::query()->lockForUpdate()->pluck('id', 'nama');
        $classifications = MedicineClassification::query()->lockForUpdate()->pluck('id', 'name');
        $routes = MedicineRoute::query()->lockForUpdate()->pluck('id', 'rute_obat');
        $generics = GenericMedicine::query()->lockForUpdate()->pluck('id', 'nama_objek');

        $medicines = [
            [
                'kode' => 'OBT-001',
                'nama' => 'Paracetamol 500mg Tablet',
                'kode_kfa' => '93001001',
                'fungsi' => 'Analgesik & antipiretik',
                'deskripsi' => 'Obat penurun demam dan pereda nyeri ringan.',
                'id_satuan_obat' => $units['Tablet'] ?? null,
                'id_kategori_obat' => $categories['Analgesik'] ?? null,
                'id_golongan' => $classifications['Obat Bebas'] ?? null,
                'id_obat_jalur_masuk' => $routes['Oral'] ?? null,
                'id_generik' => $generics['Paracetamol'] ?? null,
                'status' => '1',
            ],
            [
                'kode' => 'OBT-002',
                'nama' => 'Amoxicillin 500mg Kapsul',
                'kode_kfa' => '93001002',
                'fungsi' => 'Antibakteri spektrum luas',
                'deskripsi' => 'Antibiotik golongan penisilin.',
                'id_satuan_obat' => $units['Kapsul'] ?? null,
                'id_kategori_obat' => $categories['Antibiotik'] ?? null,
                'id_golongan' => $classifications['Obat Keras'] ?? null,
                'id_obat_jalur_masuk' => $routes['Oral'] ?? null,
                'id_generik' => $generics['Amoxicillin'] ?? null,
                'status' => '1',
            ],
            [
                'kode' => 'OBT-003',
                'nama' => 'Antasida Doen Suspensi 60ml',
                'kode_kfa' => null,
                'fungsi' => 'Penetral asam lambung',
                'deskripsi' => 'Suspensi untuk gejala maag dan hiperasiditas.',
                'id_satuan_obat' => $units['Botol'] ?? null,
                'id_kategori_obat' => $categories['Antasida'] ?? null,
                'id_golongan' => $classifications['Obat Bebas'] ?? null,
                'id_obat_jalur_masuk' => $routes['Oral'] ?? null,
                'id_generik' => null,
                'status' => '1',
            ],
            [
                'kode' => 'OBT-OLD',
                'nama' => 'Obat Lama (Nonaktif)',
                'kode_kfa' => null,
                'fungsi' => 'Arsip obat lama',
                'deskripsi' => 'Contoh data obat nonaktif.',
                'id_satuan_obat' => $units['Ampul'] ?? null,
                'id_kategori_obat' => $categories['Analgesik'] ?? null,
                'id_golongan' => $classifications['Obat Keras'] ?? null,
                'id_obat_jalur_masuk' => $routes['Intravena'] ?? null,
                'id_generik' => null,
                'status' => '0',
            ],
        ];

        foreach ($medicines as $medicine) {
            Medicine::create($medicine);
        }
    }

    private function seedSuppliers(): void
    {
        if (Supplier::query()->withDeleted()->lockForUpdate()->first(['id']) !== null) {
            return;
        }

        $suppliers = [
            [
                'nama' => 'PT Kimia Farma Trading',
                'telp' => '0215550101',
                'alamat' => 'Jl. Budi Utomo No. 1, Jakarta Pusat',
                'status' => 1,
            ],
            [
                'nama' => 'PT Enseval Putera Megatrading',
                'telp' => '0215550202',
                'alamat' => 'Jl. Pulo Lentut No. 10, Jakarta Timur',
                'status' => 1,
            ],
            [
                'nama' => 'PT Anugrah Argon Medica',
                'telp' => '0215550303',
                'alamat' => 'Jl. Boulevard Bintaro Jaya, Tangerang Selatan',
                'status' => 1,
            ],
            [
                'nama' => 'Supplier Lama (Nonaktif)',
                'telp' => '0245550999',
                'alamat' => 'Jl. Arsip Logistik No. 99, Semarang',
                'status' => 0,
            ],
        ];

        foreach ($suppliers as $supplier) {
            Supplier::create($supplier);
        }
    }

    private function seedWarehouses(): void
    {
        if (Warehouse::query()->withDeleted()->lockForUpdate()->first(['id']) !== null) {
            return;
        }

        $warehouses = [
            [
                'kode' => 'GDG-01',
                'nama' => 'Gudang Utama Farmasi',
                'deskripsi' => 'Gudang induk perbekalan farmasi',
                'status' => ActiveFlag::Active,
            ],
            [
                'kode' => '002',
                'nama' => 'Gudang Rawat Inap',
                'deskripsi' => 'Depo distribusi ruang rawat inap',
                'status' => ActiveFlag::Active,
            ],
            [
                'kode' => 'GDG-03',
                'nama' => 'Gudang IGD',
                'deskripsi' => 'Depo gawat darurat 24 jam',
                'status' => ActiveFlag::Active,
            ],
            [
                'kode' => 'GDG-OLD',
                'nama' => 'Gudang Lama (Nonaktif)',
                'deskripsi' => 'Gudang penyimpanan arsip lama',
                'status' => ActiveFlag::Inactive,
            ],
        ];

        foreach ($warehouses as $warehouse) {
            Warehouse::create($warehouse);
        }
    }

    private function seedMedicationSignas(): void
    {
        if (MedicationSigna::query()->withDeleted()->lockForUpdate()->first(['id']) !== null) {
            return;
        }

        $signas = [
            ['nama' => '3x sehari 1 Tablet/Kapsul', 'status' => 1],
            ['nama' => '2x sehari 1 Tablet/Kapsul', 'status' => 1],
            ['nama' => '1x sehari 1 Tablet/Kapsul sesudah makan', 'status' => 1],
            ['nama' => 'Signa Lama (Nonaktif)', 'status' => 0],
        ];

        foreach ($signas as $signa) {
            MedicationSigna::create($signa);
        }
    }

    private function seedMedicinePackages(): void
    {
        if (MedicinePackage::query()->withDeleted()->lockForUpdate()->first(['id']) !== null) {
            return;
        }

        $medicines = Medicine::query()
            ->where('status', '1')
            ->orderBy('id')
            ->lockForUpdate()
            ->get(['id', 'harga_jual']);

        if ($medicines->isEmpty()) {
            return;
        }

        $firstMed = $medicines->first();
        $secondMed = $medicines->skip(1)->first() ?? $firstMed;
        $timestamp = (float) now()->timestamp;

        $packages = [
            [
                'nama' => 'Paket Demam & Nyeri Dewasa',
                'harga' => 25000,
                'jumlah' => 1,
                'deskripsi' => 'Paket obat antipiretik dewasa',
                'status' => ActiveFlag::Active,
                'created_at' => $timestamp,
                'items' => [
                    ['medicine' => $firstMed, 'jumlah' => 10, 'sub_total' => 15000],
                    ['medicine' => $secondMed, 'jumlah' => 5, 'sub_total' => 10000],
                ],
            ],
            [
                'nama' => 'Paket Infeksi Ringan',
                'harga' => 45000,
                'jumlah' => 2,
                'deskripsi' => 'Paket antibiotik dan simtomatik',
                'status' => ActiveFlag::Active,
                'created_at' => $timestamp,
                'items' => [
                    ['medicine' => $secondMed, 'jumlah' => 10, 'sub_total' => 45000],
                ],
            ],
            [
                'nama' => 'Paket Obat Lama (Nonaktif)',
                'harga' => 10000,
                'jumlah' => 1,
                'deskripsi' => 'Arsip paket obat lama',
                'status' => ActiveFlag::Inactive,
                'created_at' => $timestamp,
                'items' => [
                    ['medicine' => $firstMed, 'jumlah' => 2, 'sub_total' => 10000],
                ],
            ],
        ];

        foreach ($packages as $packageData) {
            $items = $packageData['items'];
            unset($packageData['items']);

            $package = MedicinePackage::create($packageData);
            $seenMedicineIds = [];

            foreach ($items as $itemData) {
                $medId = $itemData['medicine']->id;
                if (in_array($medId, $seenMedicineIds, true)) {
                    continue;
                }
                $seenMedicineIds[] = $medId;

                MedicinePackageItem::create([
                    'id_ref_paket_obat' => $package->id,
                    'id_ref_obat' => $medId,
                    'jumlah' => $itemData['jumlah'],
                    'sub_total' => $itemData['sub_total'],
                    'status' => $package->status,
                ]);
            }
        }
    }

    private function seedBuildings(): void
    {
        if (Building::query()->withDeleted()->lockForUpdate()->first(['id']) !== null) {
            return;
        }

        $buildings = [
            ['nama' => 'Gedung Teratai', 'deskripsi' => 'Gedung Rawat Jalan dan Poliklinik Utama', 'status' => ActiveFlag::Active],
            ['nama' => 'Gedung Mawar', 'deskripsi' => 'Gedung Rawat Inap Terpadu', 'status' => ActiveFlag::Active],
            ['nama' => 'Gedung Anggrek', 'deskripsi' => 'Gedung Instalasi Bedah Sentral dan ICU', 'status' => ActiveFlag::Active],
            ['nama' => 'Gedung Melati (Lama)', 'deskripsi' => 'Gedung lama tidak aktif', 'status' => ActiveFlag::Inactive],
        ];

        foreach ($buildings as $building) {
            Building::create($building);
        }
    }

    private function seedFloors(): void
    {
        if (Floor::query()->withDeleted()->lockForUpdate()->first(['id']) !== null) {
            return;
        }

        $teratai = Building::query()->where('nama', 'Gedung Teratai')->first(['id']);
        $mawar = Building::query()->where('nama', 'Gedung Mawar')->first(['id']);

        if ($teratai === null || $mawar === null) {
            return;
        }

        $floors = [
            ['id_gedung' => $teratai->id, 'nama' => 'Lantai 1', 'deskripsi' => 'Poliklinik Umum & Pendaftaran', 'status' => ActiveFlag::Active],
            ['id_gedung' => $teratai->id, 'nama' => 'Lantai 2', 'deskripsi' => 'Poliklinik Spesialis', 'status' => ActiveFlag::Active],
            ['id_gedung' => $mawar->id, 'nama' => 'Lantai 1', 'deskripsi' => 'Rawat Inap Kelas 1 & 2', 'status' => ActiveFlag::Active],
            ['id_gedung' => $mawar->id, 'nama' => 'Lantai Basement (Lama)', 'deskripsi' => 'Lantai nonaktif sementara', 'status' => ActiveFlag::Inactive],
        ];

        foreach ($floors as $floor) {
            Floor::create($floor);
        }
    }

    private function seedWards(): void
    {
        if (Ward::query()->withDeleted()->lockForUpdate()->first(['id']) !== null) {
            return;
        }

        $teratai = Building::query()->where('nama', 'Gedung Teratai')->first(['id']);
        $mawar = Building::query()->where('nama', 'Gedung Mawar')->first(['id']);

        if ($teratai === null || $mawar === null) {
            return;
        }

        $terataiL1 = Floor::query()->where('id_gedung', $teratai->id)->where('nama', 'Lantai 1')->first(['id']);
        $terataiL2 = Floor::query()->where('id_gedung', $teratai->id)->where('nama', 'Lantai 2')->first(['id']);
        $mawarL1 = Floor::query()->where('id_gedung', $mawar->id)->where('nama', 'Lantai 1')->first(['id']);

        if ($terataiL1 === null || $terataiL2 === null || $mawarL1 === null) {
            return;
        }

        $wards = [
            ['id_lantai' => $terataiL1->id, 'kode' => 'BGS-T1', 'nama' => 'Bangsal Melati', 'deskripsi' => 'Bangsal rawat jalan & observasi Teratai', 'status' => ActiveFlag::Active],
            ['id_lantai' => $terataiL2->id, 'kode' => 'BGS-T2', 'nama' => 'Bangsal Anggrek', 'deskripsi' => 'Bangsal bedah & spesialis Teratai', 'status' => ActiveFlag::Active],
            ['id_lantai' => $mawarL1->id, 'kode' => 'BGS-M1', 'nama' => 'Bangsal Melati', 'deskripsi' => 'Bangsal rawat inap Mawar Lantai 1', 'status' => ActiveFlag::Active],
            ['id_lantai' => $mawarL1->id, 'kode' => 'BGS-M0', 'nama' => 'Bangsal Kenanga (Lama)', 'deskripsi' => 'Bangsal lama nonaktif', 'status' => ActiveFlag::Inactive],
        ];

        foreach ($wards as $ward) {
            Ward::create($ward);
        }
    }

    private function seedRoomClasses(): void
    {
        if (RoomClass::query()->withDeleted()->lockForUpdate()->first(['id']) !== null) {
            return;
        }

        $classes = [
            ['kode' => 'VIP', 'nama' => 'VIP', 'harga' => 350000, 'kode_aplicares' => 'VVP', 'kode_sirs' => '1', 'deskripsi' => 'Kelas perawatan VIP', 'status' => ActiveFlag::Active],
            ['kode' => 'KLS-1', 'nama' => 'Kelas 1', 'harga' => 200000, 'kode_aplicares' => 'KL1', 'kode_sirs' => '3', 'deskripsi' => 'Kelas perawatan 1', 'status' => ActiveFlag::Active],
            ['kode' => 'KLS-2', 'nama' => 'Kelas 2', 'harga' => 125000, 'kode_aplicares' => 'KL2', 'kode_sirs' => '4', 'deskripsi' => 'Kelas perawatan 2', 'status' => ActiveFlag::Active],
            ['kode' => 'KLS-3', 'nama' => 'Kelas 3', 'harga' => 75000, 'kode_aplicares' => 'KL3', 'kode_sirs' => '5', 'deskripsi' => 'Kelas perawatan 3 (lama)', 'status' => ActiveFlag::Inactive],
        ];

        foreach ($classes as $roomClass) {
            RoomClass::create($roomClass);
        }
    }

    private function seedRooms(): void
    {
        if (Room::query()->withDeleted()->lockForUpdate()->first(['id']) !== null) {
            return;
        }

        $wardMelatiT1 = Ward::query()->where('kode', 'BGS-T1')->first(['id']);
        $wardAnggrekT2 = Ward::query()->where('kode', 'BGS-T2')->first(['id']);
        $wardMelatiM1 = Ward::query()->where('kode', 'BGS-M1')->first(['id']);

        $vip = RoomClass::query()->where('kode', 'VIP')->first(['id']);
        $kelas1 = RoomClass::query()->where('kode', 'KLS-1')->first(['id']);
        $kelas2 = RoomClass::query()->where('kode', 'KLS-2')->first(['id']);

        if ($wardMelatiT1 === null || $wardAnggrekT2 === null || $wardMelatiM1 === null
            || $vip === null || $kelas1 === null || $kelas2 === null) {
            return;
        }

        $rooms = [
            ['id_bangsal' => $wardMelatiT1->id, 'id_kelas' => $vip->id, 'kode' => 'KMR-01', 'nama' => 'Kamar Melati 1', 'deskripsi' => 'Kamar VIP dekat nurse station', 'status' => ActiveFlag::Active],
            ['id_bangsal' => $wardMelatiT1->id, 'id_kelas' => $kelas1->id, 'kode' => 'KMR-02', 'nama' => 'Kamar Melati 2', 'deskripsi' => 'Kamar Kelas 1 dua bed', 'status' => ActiveFlag::Active],
            ['id_bangsal' => $wardAnggrekT2->id, 'id_kelas' => $kelas2->id, 'kode' => 'KMR-03', 'nama' => 'Kamar Anggrek 1', 'deskripsi' => 'Kamar pasca operasi lantai 2', 'status' => ActiveFlag::Active],
            ['id_bangsal' => $wardMelatiM1->id, 'id_kelas' => $kelas1->id, 'kode' => 'KMR-04', 'nama' => 'Kamar Mawar Lama', 'deskripsi' => 'Kamar nonaktif sementara', 'status' => ActiveFlag::Inactive],
        ];

        foreach ($rooms as $room) {
            Room::create($room);
        }
    }

    private function seedBeds(): void
    {
        if (Bed::query()->withDeleted()->lockForUpdate()->first(['id']) !== null) {
            return;
        }

        $melati1 = Room::query()->where('kode', 'KMR-01')->first(['id']);
        $melati2 = Room::query()->where('kode', 'KMR-02')->first(['id']);
        $anggrek1 = Room::query()->where('kode', 'KMR-03')->first(['id']);

        if ($melati1 === null || $melati2 === null || $anggrek1 === null) {
            return;
        }

        $beds = [
            ['id_kamar' => $melati1->id, 'nama' => 'Bed Melati 1A', 'deskripsi' => 'Bed utama VIP dekat jendela', 'status' => ActiveFlag::Active],
            ['id_kamar' => $melati2->id, 'nama' => 'Bed Melati 2A', 'deskripsi' => 'Bed sisi kiri Kelas 1', 'status' => ActiveFlag::Active],
            ['id_kamar' => $anggrek1->id, 'nama' => 'Bed Anggrek 1A', 'deskripsi' => 'Bed pemulihan lantai 2', 'status' => ActiveFlag::Active],
            ['id_kamar' => $melati2->id, 'nama' => 'Bed Melati 2B (Lama)', 'deskripsi' => 'Bed nonaktif sementara', 'status' => ActiveFlag::Inactive],
        ];

        foreach ($beds as $bed) {
            Bed::create($bed);
        }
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

    private function createDemoAdmin(): User
    {
        $algorithm = config('simrs.password_algorithm') === 'sha1' ? 'sha1' : 'md5';
        $admin = Editor::actAs(1, fn (): User => User::create([
            'nama' => self::DEMO_NAME,
            'username' => 'admin',
            'password' => hash($algorithm, 'admin123'),
            'status' => ActiveFlag::Active,
        ]));

        Editor::actAs($admin->id, function () use ($admin): void {
            $admin->save();
            $group = UserGroup::create([
                'nama' => self::DEMO_GROUP,
                'deskripsi' => 'Grup akses lokal untuk pengembangan.',
                'status' => 1,
            ]);

            $admin->memberships()->create([
                'nama' => $group->nama,
                'id_user_group' => $group->id,
                'status' => 1,
                'is_default' => true,
            ]);
        });

        return $admin;
    }
}
