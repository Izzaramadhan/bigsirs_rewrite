<?php

namespace Database\Seeders;

use App\Enums\ActiveFlag;
use App\Models\MasterData\Doctor;
use App\Models\MasterData\DoctorSchedule;
use App\Models\MasterData\Education;
use App\Models\MasterData\MasterPersonIndex;
use App\Models\MasterData\Occupation;
use App\Models\MasterData\Polyclinic;
use App\Models\MasterData\Specialization;
use App\Models\MasterData\Village;

final class DoctorsDevelopmentSeeder extends DevelopmentModuleSeeder
{
    public const array MENU_LABELS = [
        Doctor::MENU_LINK => 'Dokter',
        DoctorSchedule::MENU_LINK => 'Jadwal Dokter',
    ];

    protected function seed(): void
    {
        $this->seedSpecializations();
        $this->seedDoctors();
        $this->seedDoctorSchedules();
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
}
