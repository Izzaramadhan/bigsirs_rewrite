<?php

namespace Database\Seeders;

use App\Enums\ActiveFlag;
use App\Models\MasterData\Education;
use App\Models\MasterData\Employee;
use App\Models\MasterData\MasterPersonIndex;
use App\Models\MasterData\Occupation;
use App\Models\MasterData\Position;
use App\Models\MasterData\Village;

final class EmployeesDevelopmentSeeder extends DevelopmentModuleSeeder
{
    public const array MENU_LABELS = [
        Employee::MENU_LINK => 'Pegawai',
        Position::MENU_LINK => 'Jabatan',
    ];

    protected function seed(): void
    {
        $this->seedPositions();
        $this->seedEmployees();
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
}
