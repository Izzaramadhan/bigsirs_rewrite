<?php

namespace Database\Seeders;

use App\Enums\ActiveFlag;
use App\Enums\GuarantorType;
use App\Enums\PolyclinicServiceType;
use App\Models\Access\GroupMenu;
use App\Models\Access\Menu;
use App\Models\Access\UserGroup;
use App\Models\MasterData\ActivityType;
use App\Models\MasterData\DietType;
use App\Models\MasterData\District;
use App\Models\MasterData\Doctor;
use App\Models\MasterData\DoctorSchedule;
use App\Models\MasterData\Education;
use App\Models\MasterData\Employee;
use App\Models\MasterData\Guarantor;
use App\Models\MasterData\LetterType;
use App\Models\MasterData\MasterPersonIndex;
use App\Models\MasterData\Occupation;
use App\Models\MasterData\Polyclinic;
use App\Models\MasterData\Position;
use App\Models\MasterData\Province;
use App\Models\MasterData\Regency;
use App\Models\MasterData\ServiceType;
use App\Models\MasterData\Specialization;
use App\Models\MasterData\Village;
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
