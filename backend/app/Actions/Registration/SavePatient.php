<?php

namespace App\Actions\Registration;

use App\Enums\ActiveFlag;
use App\Enums\GuarantorType;
use App\Models\MasterData\District;
use App\Models\MasterData\Education;
use App\Models\MasterData\Guarantor;
use App\Models\MasterData\MasterPersonIndex;
use App\Models\MasterData\Occupation;
use App\Models\MasterData\Province;
use App\Models\MasterData\Regency;
use App\Models\MasterData\Village;
use App\Models\Registration\Patient;
use App\Models\Scopes\NotDeletedScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;

final class SavePatient
{
    private const REGISTRATION_LOCK_NAME = 'simrs_patient_registration';

    /** @var array<int, string> */
    public const DETAIL_RELATIONS = [
        'person:id,no_ktp,nama,tempat_lahir,tgl_lahir,gender,kebangsaan,gol_darah,agama,status_perkawinan,alamat,id_provinsi,id_kabupaten,id_kecamatan,id_kelurahan,kode_pos,no_hp,email,id_pendidikan,id_pekerjaan,ihs_id,hak_kelas,nama_keluarga_dekat,hubungan_keluarga_dekat,nohp_keluarga_dekat,alamat_keluarga_dekat,deleted_at',
        'person.province:id,nama,kode_provinsi',
        'person.regency:id,nama,kode_kabupaten,id_provinsi',
        'person.district:id,nama,kode_kecamatan,id_kabupaten',
        'person.village:id,nama,kode_kelurahan,id_kecamatan',
        'person.education:id,pendidikan',
        'person.occupation:id,pekerjaan',
        'guarantor:id,jenis_asuransi,type,kode',
    ];

    /**
     * @param  array<string, mixed>  $personColumns
     * @param  array<string, mixed>  $patientColumns
     */
    public function handle(array $personColumns, array $patientColumns): Patient
    {
        return $this->withRegistrationLock(function () use ($personColumns, $patientColumns): Patient {
            return DB::transaction(function () use ($personColumns, $patientColumns): Patient {
                $nik = (string) ($personColumns['no_ktp'] ?? '');
                if ($nik !== '') {
                    $duplicate = Patient::query()
                        ->join('master_person_index', 'master_person_index.id', '=', 'ref_pasien.id_mpi')
                        ->where(function (Builder $q): void {
                            NotDeletedScope::constrain(
                                $q->getQuery(),
                                'master_person_index.deleted_at',
                                (new MasterPersonIndex)->deletedMarker(),
                            );
                        })
                        ->where('master_person_index.no_ktp', $nik)
                        ->lockForUpdate()
                        ->exists();

                    if ($duplicate) {
                        throw ValidationException::withMessages([
                            'nik' => ["Pasien dengan NIK {$nik} sudah terdaftar dalam sistem."],
                        ]);
                    }
                }

                $this->verifyLockedReferences($personColumns, $patientColumns);

                $nextRm = $this->generateNextMedicalRecordNumber();

                $mpi = MasterPersonIndex::create([
                    'jenis_person' => 'pasien',
                    'status' => ActiveFlag::Active,
                    ...$personColumns,
                ]);

                $patient = Patient::create([
                    'id_mpi' => $mpi->id,
                    'log_id_mpi' => $mpi->id,
                    'no_rm' => $nextRm,
                    'status' => ActiveFlag::Active,
                    'flag_print' => '0',
                    'created_at' => now(),
                    ...$patientColumns,
                ]);

                return $patient->load(self::DETAIL_RELATIONS);
            });
        });
    }

    /**
     * Memperbarui identitas pasien lama tanpa mengubah nomor rekam medis (BR-06, BR-07).
     *
     * @param  array<string, mixed>  $personColumns
     * @param  array<string, mixed>  $patientColumns
     */
    public function update(int $patientId, array $personColumns, array $patientColumns): Patient
    {
        return $this->withRegistrationLock(function () use ($patientId, $personColumns, $patientColumns): Patient {
            return DB::transaction(function () use ($patientId, $personColumns, $patientColumns): Patient {
                $patient = Patient::query()
                    ->whereKey($patientId)
                    ->lockForUpdate()
                    ->first();

                if (! $patient instanceof Patient) {
                    throw new NotFoundHttpException('Data pasien tidak ditemukan.');
                }

                $person = MasterPersonIndex::query()
                    ->whereKey($patient->id_mpi)
                    ->lockForUpdate()
                    ->first();

                if (! $person instanceof MasterPersonIndex) {
                    throw new NotFoundHttpException('Data identitas pasien tidak ditemukan.');
                }

                $nik = (string) ($personColumns['no_ktp'] ?? '');
                if ($nik !== '') {
                    $duplicate = Patient::query()
                        ->join('master_person_index', 'master_person_index.id', '=', 'ref_pasien.id_mpi')
                        ->where('ref_pasien.id', '!=', $patient->id)
                        ->where(function (Builder $q): void {
                            NotDeletedScope::constrain(
                                $q->getQuery(),
                                'master_person_index.deleted_at',
                                (new MasterPersonIndex)->deletedMarker(),
                            );
                        })
                        ->where('master_person_index.no_ktp', $nik)
                        ->lockForUpdate()
                        ->exists();

                    if ($duplicate) {
                        throw ValidationException::withMessages([
                            'nik' => ["Pasien dengan NIK {$nik} sudah terdaftar dalam sistem."],
                        ]);
                    }
                }

                $this->verifyLockedReferences($personColumns, $patientColumns);

                $person->update($personColumns);
                $patient->update($patientColumns);

                return $patient->fresh(self::DETAIL_RELATIONS) ?? $patient->load(self::DETAIL_RELATIONS);
            });
        });
    }

    /**
     * @param  array<string, mixed>  $personColumns
     * @param  array<string, mixed>  $patientColumns
     */
    private function verifyLockedReferences(array &$personColumns, array &$patientColumns): void
    {
        $guarantor = Guarantor::query()
            ->whereKey((int) $patientColumns['id_jenis_asuransi'])
            ->lockForUpdate()
            ->first(['id', 'status', 'type']);

        if ($guarantor === null || ! $guarantor->isActive()) {
            throw ValidationException::withMessages([
                'guarantor_id' => ['Jenis jaminan tidak aktif atau tidak ditemukan.'],
            ]);
        }

        if ($guarantor->type === GuarantorType::Umum) {
            $patientColumns['no_bpjs'] = '';
            $personColumns['hak_kelas'] = null;
        }

        if (isset($personColumns['id_pendidikan'])) {
            $education = Education::query()
                ->whereKey((int) $personColumns['id_pendidikan'])
                ->where('status', ActiveFlag::Active)
                ->lockForUpdate()
                ->exists();

            if (! $education) {
                throw ValidationException::withMessages([
                    'education_id' => ['Pendidikan yang dipilih tidak aktif atau tidak ditemukan.'],
                ]);
            }
        }

        if (isset($personColumns['id_pekerjaan'])) {
            $occupation = Occupation::query()
                ->whereKey((int) $personColumns['id_pekerjaan'])
                ->where('status', ActiveFlag::Active)
                ->lockForUpdate()
                ->exists();

            if (! $occupation) {
                throw ValidationException::withMessages([
                    'occupation_id' => ['Pekerjaan yang dipilih tidak aktif atau tidak ditemukan.'],
                ]);
            }
        }

        $provinceId = $personColumns['id_provinsi'] ?? null;
        $regencyId = $personColumns['id_kabupaten'] ?? null;
        $districtId = $personColumns['id_kecamatan'] ?? null;
        $villageId = $personColumns['id_kelurahan'] ?? null;

        if ($provinceId !== null) {
            $validProvince = Province::query()->whereKey((string) $provinceId)->where('status', 1)->lockForUpdate()->exists();
            if (! $validProvince) {
                throw ValidationException::withMessages([
                    'province_id' => ['Provinsi yang dipilih tidak aktif atau tidak ditemukan.'],
                ]);
            }
        }

        if ($regencyId !== null) {
            $validRegency = Regency::query()
                ->whereKey((string) $regencyId)
                ->where('id_provinsi', (string) $provinceId)
                ->where('status', 1)
                ->lockForUpdate()
                ->exists();
            if (! $validRegency) {
                throw ValidationException::withMessages([
                    'regency_id' => ['Kabupaten/kota tidak ditemukan atau tidak berada pada provinsi yang dipilih.'],
                ]);
            }
        }

        if ($districtId !== null) {
            $validDistrict = District::query()
                ->whereKey((string) $districtId)
                ->where('id_kabupaten', (string) $regencyId)
                ->where('status', 1)
                ->lockForUpdate()
                ->exists();
            if (! $validDistrict) {
                throw ValidationException::withMessages([
                    'district_id' => ['Kecamatan tidak ditemukan atau tidak berada pada kabupaten/kota yang dipilih.'],
                ]);
            }
        }

        if ($villageId !== null) {
            $validVillage = Village::query()
                ->whereKey((int) $villageId)
                ->where('id_kecamatan', (string) $districtId)
                ->where('status', 1)
                ->lockForUpdate()
                ->exists();
            if (! $validVillage) {
                throw ValidationException::withMessages([
                    'village_id' => ['Kelurahan tidak ditemukan atau tidak berada pada kecamatan yang dipilih.'],
                ]);
            }
        }
    }

    private function generateNextMedicalRecordNumber(): string
    {
        $driver = DB::connection()->getDriverName();

        if ($driver === 'sqlite') {
            $maxNumeric = DB::table('ref_pasien')
                ->whereRaw("REPLACE(no_rm, '-', '') != '' AND REPLACE(no_rm, '-', '') NOT GLOB '*[^0-9]*' AND length(REPLACE(no_rm, '-', '')) <= 12")
                ->max(DB::raw("CAST(REPLACE(no_rm, '-', '') AS INTEGER)"));
        } else {
            $maxNumeric = DB::table('ref_pasien')
                ->whereRaw("REPLACE(no_rm, '-', '') REGEXP '^[0-9]{1,12}$'")
                ->lockForUpdate()
                ->max(DB::raw("CAST(REPLACE(no_rm, '-', '') AS UNSIGNED)"));
        }

        $candidate = ($maxNumeric !== null && (int) $maxNumeric > 0) ? ((int) $maxNumeric) + 1 : 1;

        while (true) {
            $rawDigits = (string) $candidate;
            $formatted = strlen($rawDigits) <= 6 ? str_pad($rawDigits, 6, '0', STR_PAD_LEFT) : $rawDigits;
            $dashed = strlen($formatted) === 6
                ? sprintf('%s-%s-%s', substr($formatted, 0, 2), substr($formatted, 2, 2), substr($formatted, 4, 2))
                : null;

            $exists = Patient::query()
                ->withDeleted()
                ->where(function (Builder $query) use ($formatted, $dashed): void {
                    $query->where('no_rm', $formatted);
                    if ($dashed !== null) {
                        $query->orWhere('no_rm', $dashed);
                    }
                })
                ->exists();

            if (! $exists) {
                return $formatted;
            }

            $candidate++;
        }
    }

    /**
     * @template TReturn
     *
     * @param  callable(): TReturn  $callback
     * @return TReturn
     */
    private function withRegistrationLock(callable $callback): mixed
    {
        if (DB::connection()->getDriverName() !== 'mysql') {
            return $callback();
        }

        $lockResult = DB::selectOne('SELECT GET_LOCK(?, 10) AS acquired', [self::REGISTRATION_LOCK_NAME]);
        $acquired = is_object($lockResult) ? (int) ($lockResult->acquired ?? 0) : 0;
        if ($acquired !== 1) {
            throw new ServiceUnavailableHttpException(5, 'Sistem sedang memproses pendaftaran pasien serentak. Silakan coba kembali.');
        }

        try {
            return $callback();
        } finally {
            DB::select('SELECT RELEASE_LOCK(?)', [self::REGISTRATION_LOCK_NAME]);
        }
    }
}
