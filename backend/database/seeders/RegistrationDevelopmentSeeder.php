<?php

namespace Database\Seeders;

use App\Enums\ActiveFlag;
use App\Enums\GuarantorType;
use App\Models\MasterData\Education;
use App\Models\MasterData\Guarantor;
use App\Models\MasterData\MasterPersonIndex;
use App\Models\MasterData\Occupation;
use App\Models\MasterData\Village;
use App\Models\Registration\Patient;

final class RegistrationDevelopmentSeeder extends DevelopmentModuleSeeder
{
    public const array MENU_LABELS = [
        Patient::MENU_LINK => 'Pendaftaran',
    ];

    protected function seed(): void
    {
        if (Patient::query()->withDeleted()->lockForUpdate()->first(['id']) !== null) {
            return;
        }

        $umum = Guarantor::query()->where('status', 1)->where('type', GuarantorType::Umum)->orderBy('id')->first()
            ?? Guarantor::query()->where('status', 1)->orderBy('id')->first();
        if ($umum === null) {
            return;
        }
        $bpjs = Guarantor::query()->where('status', 1)->where('type', GuarantorType::Bpjs)->orderBy('id')->first()
            ?? $umum;

        $education = Education::query()->where('status', ActiveFlag::Active)->orderBy('id')->first();
        $occupation = Occupation::query()->where('status', ActiveFlag::Active)->orderBy('id')->first();
        $village = Village::query()->with('district.regency')->where('status', 1)->orderBy('id')->first();

        $demos = [
            [
                'person' => [
                    'no_ktp' => '3471011205860001',
                    'nama' => 'Bambang Setyadi',
                    'tempat_lahir' => 'Yogyakarta',
                    'tgl_lahir' => '1986-05-12',
                    'gender' => 'L',
                    'kebangsaan' => 'WNI',
                    'gol_darah' => 'O',
                    'agama' => 'Islam',
                    'status_perkawinan' => 'Kawin',
                    'alamat' => 'Jl. Malioboro No. 12, Yogyakarta',
                    'kode_pos' => '55271',
                    'no_hp' => '081227788991',
                    'nama_keluarga_dekat' => 'Sri Wahyuni',
                    'hubungan_keluarga_dekat' => 'Istri',
                    'nohp_keluarga_dekat' => '081227788992',
                    'alamat_keluarga_dekat' => 'Jl. Malioboro No. 12, Yogyakarta',
                ],
                'patient' => [
                    'no_rm' => '000001',
                    'id_jenis_asuransi' => $umum->id,
                    'no_bpjs' => '',
                    'alergi' => 'tidak',
                    'ket_alergi' => '',
                    'fast_track' => 'tidak',
                    'type' => 'pasien_rs',
                ],
            ],
            [
                'person' => [
                    'no_ktp' => '3404075809920004',
                    'nama' => 'Dewi Lestari',
                    'tempat_lahir' => 'Sleman',
                    'tgl_lahir' => '1992-09-18',
                    'gender' => 'P',
                    'kebangsaan' => 'WNI',
                    'gol_darah' => 'A',
                    'agama' => 'Islam',
                    'status_perkawinan' => 'Kawin',
                    'alamat' => 'Jl. Kaliurang Km 7, Sleman',
                    'kode_pos' => '55281',
                    'no_hp' => '081390011223',
                    'hak_kelas' => $bpjs->type === GuarantorType::Bpjs ? 'Kelas 1' : null,
                ],
                'patient' => [
                    'no_rm' => '000002',
                    'id_jenis_asuransi' => $bpjs->id,
                    'no_bpjs' => $bpjs->type === GuarantorType::Bpjs ? '0001234567891' : '',
                    'alergi' => 'ada',
                    'ket_alergi' => 'Alergi antibiotik penisilin',
                    'fast_track' => 'ya',
                    'type' => 'pasien_rs',
                ],
            ],
        ];

        foreach ($demos as $demo) {
            $mpi = MasterPersonIndex::create([
                ...$demo['person'],
                'id_pendidikan' => $education?->id,
                'id_pekerjaan' => $occupation?->id,
                'id_provinsi' => $village?->district?->regency?->id_provinsi,
                'id_kabupaten' => $village?->district?->id_kabupaten,
                'id_kecamatan' => $village?->id_kecamatan,
                'id_kelurahan' => $village !== null ? (string) $village->id : null,
                'jenis_person' => 'pasien',
                'status' => ActiveFlag::Active,
            ]);

            Patient::create([
                ...$demo['patient'],
                'id_mpi' => $mpi->id,
                'log_id_mpi' => $mpi->id,
                'status' => ActiveFlag::Active,
                'flag_print' => '0',
                'created_at' => now(),
            ]);
        }
    }
}
