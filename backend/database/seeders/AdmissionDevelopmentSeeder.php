<?php

namespace Database\Seeders;

use App\Enums\ActiveFlag;
use App\Models\Admission\Admission;
use App\Models\Admission\Queue;
use App\Models\Admission\Visit;
use App\Models\MasterData\Doctor;
use App\Models\MasterData\DoctorSchedule;
use App\Models\MasterData\Guarantor;
use App\Models\MasterData\Polyclinic;
use App\Models\MasterData\ReferralSource;
use App\Models\Registration\Patient;

final class AdmissionDevelopmentSeeder extends DevelopmentModuleSeeder
{
    public const array MENU_LABELS = [
        Admission::MENU_LINK => 'Admisi',
    ];

    protected function seed(): void
    {
        $this->seedReferralSources();
        $this->seedInitialAdmission();
    }

    private function seedReferralSources(): void
    {
        if (ReferralSource::query()->withDeleted()->lockForUpdate()->first(['id']) !== null) {
            return;
        }

        $rows = [
            ['kode' => 'DS', 'nama' => 'Datang Sendiri', 'status' => 1, 'is_inacbg' => null, 'kode_inacbg' => null],
            ['kode' => 'FKTP', 'nama' => 'FKT Primer', 'status' => 1, 'is_inacbg' => 1, 'kode_inacbg' => 'gp'],
            ['kode' => 'FKTL', 'nama' => 'FKT Lanjutan', 'status' => 1, 'is_inacbg' => 1, 'kode_inacbg' => 'hosp-trans'],
            ['kode' => 'RI', 'nama' => 'Rujukan Internal', 'status' => 1, 'is_inacbg' => null, 'kode_inacbg' => null],
            ['kode' => null, 'nama' => 'Rujukan Spesialis', 'status' => 1, 'is_inacbg' => 1, 'kode_inacbg' => 'mp'],
            ['kode' => null, 'nama' => 'Lain-lain', 'status' => 1, 'is_inacbg' => 1, 'kode_inacbg' => 'other'],
        ];

        foreach ($rows as $row) {
            ReferralSource::create($row);
        }
    }

    private function seedInitialAdmission(): void
    {
        if (Admission::query()->withDeleted()->lockForUpdate()->first(['id']) !== null) {
            return;
        }

        $patient = Patient::query()->where('status', ActiveFlag::Active)->orderByDesc('id')->first();
        $schedule = DoctorSchedule::query()->where('libur', false)->orderBy('id')->first();
        if ($patient === null || $schedule === null) {
            return;
        }

        $polyclinic = Polyclinic::query()->whereKey($schedule->id_poliklinik)->where('status', ActiveFlag::Active)->first();
        $doctor = Doctor::query()->whereKey($schedule->id_dokter)->where('status', ActiveFlag::Active)->first();
        if ($polyclinic === null || $doctor === null) {
            return;
        }

        $guarantor = Guarantor::query()->whereKey($patient->id_jenis_asuransi)->where('status', 1)->first()
            ?? Guarantor::query()->where('status', 1)->orderBy('id')->first();
        $referral = ReferralSource::query()->where('kode', 'DS')->first()
            ?? ReferralSource::query()->orderBy('id')->first();

        $now = now('Asia/Jakarta');

        $admission = Admission::create([
            'id_pasien' => $patient->id,
            'id_jenis_asuransi' => $guarantor?->id,
            'no_bpjs' => $patient->no_bpjs ?? '',
            'waktu_admisi' => $now->format('Y-m-d H:i:s'),
            'cara_masuk' => 'poliklinik',
            'id_asal_rujukan' => $referral?->id,
            'asal_rujukan' => null,
            'keterangan' => 'Kunjungan rawat jalan awal',
            'status' => ActiveFlag::Active,
            'created_at' => $now->format('Y-m-d H:i:s'),
        ]);

        $visit = Visit::create([
            'id_admisi' => $admission->id,
            'id_poliklinik' => $polyclinic->id,
            'id_dokter' => $doctor->id,
            'order_visum' => 'tidak',
            'rujukan_internal' => '',
            'id_poliklinik_previous' => 0,
            'id_perawat' => 0,
            'id_user_triase' => 0,
            'id_dpjp_residen' => 0,
            'status_dilayani' => 'Tidak',
            'status_triase' => 'Tidak',
            'status_janjian' => 'Tidak',
            'status_surveilans' => 'Tidak',
            'cek_farmasi' => 'Tidak',
            'cek_billing' => 'Tidak',
            'status_akses' => 'Close',
            'status_coding' => 'belum_coding',
            'cek_lunas_visit' => 'sudah bayar',
            'kasus' => 'pemeriksaan kasus baru',
            'status' => 1,
            'waktu_mulai_periksa' => $now->format('Y-m-d H:i:s'),
            'created_at' => $now->format('Y-m-d H:i:s'),
        ]);

        Queue::create([
            'id_poliklinik' => $polyclinic->id,
            'no_rm' => $patient->no_rm,
            'id_dokter' => $doctor->id,
            'no_antrian' => '001',
            'tanggal' => $now->format('Y-m-d'),
            'id_admisi' => $admission->id,
            'id_visit' => $visit->id,
            'dilayani' => '0',
            'status_panggil' => '0',
            'status' => ActiveFlag::Active,
            'is_jkn' => $guarantor?->type?->value === 'BPJS' ? 1 : 0,
            'id_pasien' => $patient->id,
            'jenis_asuransi' => $guarantor !== null && $guarantor->type !== null ? strtolower($guarantor->type->value) : 'umum',
            'jenis_antrian' => 'Onsite',
            'no_bpjs' => $patient->no_bpjs ? mb_substr($patient->no_bpjs, 0, 15) : '',
            'created_at' => $now->format('Y-m-d H:i:s'),
        ]);
    }
}
