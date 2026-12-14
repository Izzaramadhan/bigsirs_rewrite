<?php

namespace App\Http\Requests\Registration;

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
use App\Rules\SimrsRule;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

final class SavePatientRequest extends FormRequest
{
    private const BLOOD_TYPES = ['A', 'B', 'O', 'AB', '-'];

    private const RELIGIONS = ['Islam', 'Kristen', 'Katolik', 'Hindu', 'Budha', 'Khong Hucu'];

    private const MARITAL_STATUSES = ['Belum Kawin', 'Kawin', 'Cerai Hidup', 'Cerai Mati', 'Duda', 'Janda'];

    private const NATIONALITIES = ['WNI', 'WNA'];

    protected function prepareForValidation(): void
    {
        $stringKeys = [
            'nik', 'ihs_number', 'name', 'birth_place', 'birth_date', 'gender',
            'nationality', 'address', 'province_id', 'regency_id', 'district_id',
            'village_id', 'postal_code', 'phone', 'email', 'blood_type', 'religion',
            'marital_status', 'insurance_number', 'hak_kelas', 'has_allergy',
            'allergy_notes', 'is_fast_track', 'patient_category',
        ];

        $merge = [];
        foreach ($stringKeys as $key) {
            if (! $this->exists($key)) {
                continue;
            }

            $value = $this->input($key);
            if (is_string($value)) {
                $trimmed = trim($value);
                $merge[$key] = $trimmed === '' ? null : $trimmed;
            }
        }

        if (is_string($merge['gender'] ?? $this->input('gender'))) {
            $genderRaw = mb_strtoupper((string) ($merge['gender'] ?? $this->input('gender')));
            $merge['gender'] = match (true) {
                $genderRaw === 'P', str_contains($genderRaw, 'PEREMPUAN'), str_contains($genderRaw, 'WANITA') => 'P',
                $genderRaw === 'L', str_contains($genderRaw, 'LAKI') => 'L',
                default => $merge['gender'] ?? $this->input('gender'),
            };
        }

        if (is_string($merge['nationality'] ?? $this->input('nationality'))) {
            $merge['nationality'] = mb_strtoupper((string) ($merge['nationality'] ?? $this->input('nationality')));
        }

        $blood = $merge['blood_type'] ?? $this->input('blood_type');
        if (is_string($blood)) {
            $merge['blood_type'] = $blood === 'Unknown' ? '-' : mb_strtoupper($blood);
        }

        $religion = $merge['religion'] ?? $this->input('religion');
        if (is_string($religion)) {
            $merge['religion'] = match (mb_strtolower($religion)) {
                'islam' => 'Islam',
                'kristen' => 'Kristen',
                'katolik', 'katholik' => 'Katolik',
                'hindu' => 'Hindu',
                'budha', 'buddha' => 'Budha',
                'khong hucu', 'khonghucu', 'konghucu' => 'Khong Hucu',
                'lainnya' => null,
                default => $religion,
            };
        }

        $marital = $merge['marital_status'] ?? $this->input('marital_status');
        if (is_string($marital)) {
            $merge['marital_status'] = match (mb_strtolower($marital)) {
                'belum kawin' => 'Belum Kawin',
                'kawin' => 'Kawin',
                'cerai hidup' => 'Cerai Hidup',
                'cerai mati' => 'Cerai Mati',
                'duda' => 'Duda',
                'janda' => 'Janda',
                default => $marital,
            };
        }

        $allergy = $merge['has_allergy'] ?? $this->input('has_allergy');
        if ($allergy !== null) {
            $normalizedAllergy = is_bool($allergy)
                ? ($allergy ? 'ada' : 'tidak')
                : mb_strtolower((string) $allergy);
            $merge['has_allergy'] = match ($normalizedAllergy) {
                'ada', 'ya', '1', 'true' => 'ada',
                'tidak', 'tidak ada', '0', 'false' => 'tidak',
                'unknow', 'unknown' => 'unknow',
                default => $allergy,
            };
        }

        $fastTrack = $merge['is_fast_track'] ?? $this->input('is_fast_track');
        if ($fastTrack !== null) {
            $normalizedFastTrack = is_bool($fastTrack)
                ? ($fastTrack ? 'ya' : 'tidak')
                : mb_strtolower((string) $fastTrack);
            $merge['is_fast_track'] = match ($normalizedFastTrack) {
                'ya', '1', 'true' => 'ya',
                'tidak', '0', 'false' => 'tidak',
                default => $fastTrack,
            };
        }

        $category = $merge['patient_category'] ?? $this->input('patient_category');
        if (is_string($category)) {
            $merge['patient_category'] = match (mb_strtolower($category)) {
                'pasien', 'pasien_rs', 'pasien rs' => 'pasien_rs',
                'pasien luar', 'pasien_luar', 'rujukan' => 'pasien_luar',
                default => $category,
            };
        }

        if ($this->has('emergency_contact') && is_array($this->input('emergency_contact'))) {
            $emergency = $this->input('emergency_contact');
            foreach (['name', 'relationship', 'phone', 'address'] as $subKey) {
                if (array_key_exists($subKey, $emergency) && is_string($emergency[$subKey])) {
                    $trimmed = trim($emergency[$subKey]);
                    $emergency[$subKey] = $trimmed === '' ? null : $trimmed;
                }
            }
            $merge['emergency_contact'] = $emergency;
        }

        if ($merge !== []) {
            $this->merge($merge);
        }
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        $provinceId = $this->input('province_id');
        $regencyId = $this->input('regency_id');
        $districtId = $this->input('district_id');

        $regencyRule = SimrsRule::exists(Regency::class)->where('status', 1);
        if (is_string($provinceId) && $provinceId !== '') {
            $regencyRule->where('id_provinsi', $provinceId);
        }

        $districtRule = SimrsRule::exists(District::class)->where('status', 1);
        if (is_string($regencyId) && $regencyId !== '') {
            $districtRule->where('id_kabupaten', $regencyId);
        }

        $villageRule = SimrsRule::exists(Village::class)->where('status', 1);
        if (is_string($districtId) && $districtId !== '') {
            $villageRule->where('id_kecamatan', $districtId);
        }

        return [
            'nik' => ['bail', 'required', 'string', 'regex:/^\d{16}$/'],
            'ihs_number' => ['bail', 'nullable', 'string', 'max:255', $this->latin1()],
            'name' => ['bail', 'required', 'string', 'max:50', $this->latin1()],
            'birth_place' => ['bail', 'required', 'string', 'max:50', $this->latin1()],
            'birth_date' => ['bail', 'required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'gender' => ['bail', 'required', 'string', Rule::in(['L', 'P'])],
            'nationality' => ['bail', 'nullable', 'string', Rule::in(self::NATIONALITIES)],
            'address' => ['bail', 'required', 'string', 'max:255', $this->latin1()],
            'province_id' => ['bail', 'nullable', 'string', 'max:2', SimrsRule::exists(Province::class)->where('status', 1)],
            'regency_id' => ['bail', 'nullable', 'string', 'max:4', $regencyRule],
            'district_id' => ['bail', 'nullable', 'string', 'max:7', $districtRule],
            'village_id' => ['bail', 'nullable', 'integer', 'min:1', 'max:2147483647', $villageRule],
            'postal_code' => ['bail', 'nullable', 'string', 'max:50', $this->latin1()],
            'phone' => ['bail', 'required', 'string', 'max:50', $this->latin1()],
            'email' => ['bail', 'nullable', 'email', 'max:50', $this->latin1()],
            'education_id' => [
                'bail', 'nullable', 'integer', 'min:1', 'max:2147483647',
                SimrsRule::exists(Education::class)->where('status', ActiveFlag::Active->value),
            ],
            'occupation_id' => [
                'bail', 'nullable', 'integer', 'min:1', 'max:2147483647',
                SimrsRule::exists(Occupation::class)->where('status', ActiveFlag::Active->value),
            ],
            'blood_type' => ['bail', 'nullable', 'string', Rule::in(self::BLOOD_TYPES)],
            'religion' => ['bail', 'nullable', 'string', Rule::in(self::RELIGIONS)],
            'marital_status' => ['bail', 'nullable', 'string', Rule::in(self::MARITAL_STATUSES)],
            'guarantor_id' => [
                'bail', 'required', 'integer', 'min:1', 'max:2147483647',
                SimrsRule::exists(Guarantor::class)->where('status', 1),
            ],
            'insurance_number' => ['bail', 'nullable', 'string', 'max:50', $this->latin1()],
            'hak_kelas' => ['bail', 'nullable', 'string', 'max:50', $this->latin1()],
            'has_allergy' => ['bail', 'nullable', 'string', Rule::in(['tidak', 'ada', 'unknow'])],
            'allergy_notes' => ['bail', 'nullable', 'string', 'max:1000', $this->latin1()],
            'is_fast_track' => ['bail', 'nullable', 'string', Rule::in(['tidak', 'ya'])],
            'patient_category' => ['bail', 'nullable', 'string', Rule::in(['pasien_rs', 'pasien_luar'])],
            'emergency_contact' => ['nullable', 'array'],
            'emergency_contact.name' => ['bail', 'nullable', 'string', 'max:255', $this->latin1()],
            'emergency_contact.relationship' => ['bail', 'nullable', 'string', 'max:255', $this->latin1()],
            'emergency_contact.phone' => ['bail', 'nullable', 'string', 'max:15', $this->latin1()],
            'emergency_contact.address' => ['bail', 'nullable', 'string', 'max:1000', $this->latin1()],
        ];
    }

    /** @return array<int, Closure(Validator): void> */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $errors = $validator->errors();
                $provinceId = $this->validated('province_id');
                $regencyId = $this->validated('regency_id');
                $districtId = $this->validated('district_id');
                $villageId = $this->validated('village_id');

                if ($regencyId !== null && $provinceId === null) {
                    $errors->add('province_id', 'Provinsi wajib dipilih sebelum memilih kabupaten/kota.');
                } elseif (
                    $regencyId !== null
                    && ! $errors->hasAny(['province_id', 'regency_id'])
                    && ! Regency::query()->whereKey($regencyId)->where('id_provinsi', $provinceId)->where('status', 1)->exists()
                ) {
                    $errors->add('regency_id', 'Kabupaten/kota tidak ditemukan atau tidak berada pada provinsi yang dipilih.');
                }

                if ($districtId !== null && $regencyId === null) {
                    $errors->add('regency_id', 'Kabupaten/kota wajib dipilih sebelum memilih kecamatan.');
                } elseif (
                    $districtId !== null
                    && ! $errors->hasAny(['regency_id', 'district_id'])
                    && ! District::query()->whereKey($districtId)->where('id_kabupaten', $regencyId)->where('status', 1)->exists()
                ) {
                    $errors->add('district_id', 'Kecamatan tidak ditemukan atau tidak berada pada kabupaten/kota yang dipilih.');
                }

                if ($villageId !== null && $districtId === null) {
                    $errors->add('district_id', 'Kecamatan wajib dipilih sebelum memilih kelurahan.');
                } elseif (
                    $villageId !== null
                    && ! $errors->hasAny(['district_id', 'village_id'])
                    && ! Village::query()->whereKey((int) $villageId)->where('id_kecamatan', $districtId)->where('status', 1)->exists()
                ) {
                    $errors->add('village_id', 'Kelurahan tidak ditemukan atau tidak berada pada kecamatan yang dipilih.');
                }

                $nik = $this->validated('nik');
                if (is_string($nik) && ! $errors->has('nik')) {
                    $routePatient = $this->route('patient');
                    $ignorePatientId = is_numeric($routePatient)
                        ? (int) $routePatient
                        : ($routePatient instanceof Patient ? $routePatient->id : null);

                    $duplicateQuery = Patient::query()
                        ->join('master_person_index', 'master_person_index.id', '=', 'ref_pasien.id_mpi')
                        ->where(function (Builder $q): void {
                            NotDeletedScope::constrain(
                                $q->getQuery(),
                                'master_person_index.deleted_at',
                                (new MasterPersonIndex)->deletedMarker(),
                            );
                        })
                        ->where('master_person_index.no_ktp', $nik);

                    if ($ignorePatientId !== null && $ignorePatientId > 0) {
                        $duplicateQuery->where('ref_pasien.id', '!=', $ignorePatientId);
                    }

                    if ($duplicateQuery->exists()) {
                        $errors->add('nik', "Pasien dengan NIK {$nik} sudah terdaftar dalam sistem.");
                    }
                }
            },
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'nik.required' => 'NIK/No. KTP/KIA wajib diisi.',
            'nik.regex' => 'NIK harus berupa 16 digit angka.',
            'name.required' => 'Nama lengkap pasien wajib diisi.',
            'name.max' => 'Nama lengkap pasien maksimal 50 karakter.',
            'birth_place.required' => 'Tempat lahir wajib diisi.',
            'birth_place.max' => 'Tempat lahir maksimal 50 karakter.',
            'birth_date.required' => 'Tanggal lahir wajib diisi.',
            'birth_date.before_or_equal' => 'Tanggal lahir tidak boleh melebihi hari ini.',
            'gender.required' => 'Jenis kelamin wajib dipilih.',
            'gender.in' => 'Jenis kelamin yang dipilih tidak valid.',
            'address.required' => 'Alamat domisili wajib diisi.',
            'address.max' => 'Alamat domisili maksimal 255 karakter.',
            'phone.required' => 'Nomor HP wajib diisi.',
            'phone.max' => 'Nomor HP maksimal 50 karakter.',
            'province_id.exists' => 'Provinsi yang dipilih tidak aktif atau tidak ditemukan.',
            'regency_id.exists' => 'Kabupaten/kota tidak ditemukan atau tidak berada pada provinsi yang dipilih.',
            'district_id.exists' => 'Kecamatan tidak ditemukan atau tidak berada pada kabupaten/kota yang dipilih.',
            'village_id.exists' => 'Kelurahan tidak ditemukan atau tidak berada pada kecamatan yang dipilih.',
            'education_id.exists' => 'Pendidikan yang dipilih tidak aktif atau tidak ditemukan.',
            'occupation_id.exists' => 'Pekerjaan yang dipilih tidak aktif atau tidak ditemukan.',
            'guarantor_id.required' => 'Jenis jaminan wajib dipilih.',
            'guarantor_id.exists' => 'Jenis jaminan tidak aktif atau tidak ditemukan.',
            'emergency_contact.phone.max' => 'Nomor HP keluarga terdekat maksimal 15 karakter.',
        ];
    }

    /** @return array<string, mixed> */
    public function toPersonColumns(): array
    {
        $validated = $this->validated();
        $emergency = is_array($validated['emergency_contact'] ?? null) ? $validated['emergency_contact'] : [];

        return [
            'no_ktp' => (string) $validated['nik'],
            'nama' => $validated['name'],
            'tempat_lahir' => $validated['birth_place'],
            'tgl_lahir' => $validated['birth_date'],
            'gender' => $validated['gender'],
            'kebangsaan' => $validated['nationality'] ?? 'WNI',
            'alamat' => $validated['address'],
            'id_provinsi' => $validated['province_id'] ?? null,
            'id_kabupaten' => $validated['regency_id'] ?? null,
            'id_kecamatan' => $validated['district_id'] ?? null,
            'id_kelurahan' => isset($validated['village_id']) ? (string) $validated['village_id'] : null,
            'kode_pos' => $validated['postal_code'] ?? null,
            'no_hp' => $validated['phone'],
            'email' => $validated['email'] ?? null,
            'id_pendidikan' => $validated['education_id'] ?? null,
            'id_pekerjaan' => $validated['occupation_id'] ?? null,
            'gol_darah' => $validated['blood_type'] ?? '-',
            'agama' => $validated['religion'] ?? null,
            'status_perkawinan' => $validated['marital_status'] ?? null,
            'ihs_id' => $validated['ihs_number'] ?? null,
            'hak_kelas' => $this->isSelfPayGuarantor() ? null : ($validated['hak_kelas'] ?? null),
            'nama_keluarga_dekat' => $emergency['name'] ?? null,
            'hubungan_keluarga_dekat' => $emergency['relationship'] ?? null,
            'nohp_keluarga_dekat' => $emergency['phone'] ?? null,
            'alamat_keluarga_dekat' => $emergency['address'] ?? null,
        ];
    }

    /** @return array<string, mixed> */
    public function toPatientColumns(): array
    {
        $validated = $this->validated();
        $isUpdate = $this->route('patient') !== null;

        $columns = [
            'id_jenis_asuransi' => (int) $validated['guarantor_id'],
            'no_bpjs' => $this->isSelfPayGuarantor() ? '' : (string) ($validated['insurance_number'] ?? ''),
            'fast_track' => $validated['is_fast_track'] ?? 'tidak',
            'ket_fast_track' => '',
            'type' => $validated['patient_category'] ?? 'pasien_rs',
        ];

        if (array_key_exists('has_allergy', $validated) && $validated['has_allergy'] !== null) {
            $hasAllergy = (string) $validated['has_allergy'];
            $columns['alergi'] = $hasAllergy;
            $columns['ket_alergi'] = $hasAllergy === 'ada' ? (string) ($validated['allergy_notes'] ?? '') : '';
        } elseif (! $isUpdate) {
            $columns['alergi'] = 'tidak';
            $columns['ket_alergi'] = '';
        }

        return $columns;
    }

    private function isSelfPayGuarantor(): bool
    {
        $guarantorId = $this->validated('guarantor_id');
        if ($guarantorId === null) {
            return false;
        }

        $guarantor = Guarantor::query()->find((int) $guarantorId, ['id', 'type']);

        return $guarantor?->type === GuarantorType::Umum;
    }

    private function latin1(): Closure
    {
        return static function (string $attribute, mixed $value, Closure $fail): void {
            if (! is_string($value)) {
                return;
            }

            $encoded = mb_convert_encoding($value, 'Windows-1252', 'UTF-8');

            if (mb_convert_encoding($encoded, 'UTF-8', 'Windows-1252') !== $value) {
                $fail('Kolom :attribute berisi karakter yang tidak didukung skema SIMRS.');
            }
        };
    }
}
