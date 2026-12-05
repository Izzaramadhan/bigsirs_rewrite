<?php

namespace App\Http\Requests\MasterData\Doctor;

use App\Enums\ActiveFlag;
use App\Models\MasterData\District;
use App\Models\MasterData\Doctor;
use App\Models\MasterData\Education;
use App\Models\MasterData\MasterPersonIndex;
use App\Models\MasterData\Occupation;
use App\Models\MasterData\Province;
use App\Models\MasterData\Regency;
use App\Models\MasterData\Specialization;
use App\Models\MasterData\Village;
use App\Rules\SimrsRule;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

final class SaveDoctorRequest extends FormRequest
{
    private const BLOOD_TYPES = ['A', 'B', 'O', 'AB', '-'];

    private const RELIGIONS = ['Islam', 'Kristen', 'Katolik', 'Hindu', 'Budha', 'Khong Hucu'];

    private const MARITAL_STATUSES = ['Belum Kawin', 'Kawin', 'Cerai Hidup', 'Cerai Mati', 'Duda', 'Janda'];

    private const NATIONALITIES = ['WNI', 'WNA'];

    protected function prepareForValidation(): void
    {
        $person = $this->input('person');
        if (is_array($person)) {
            $this->merge([
                'person' => $this->normalizeNestedStrings($person, [
                    'national_id', 'name', 'birth_place', 'allergies', 'address',
                    'postal_code', 'phone', 'email', 'ihs_number', 'province_id',
                    'regency_id', 'district_id', 'village_id', 'education_id', 'occupation_id',
                ]),
            ]);
        }

        $professional = $this->input('professional');
        if (is_array($professional)) {
            $professional = $this->normalizeNestedStrings($professional, [
                'specialization_id', 'str_number', 'sip_number', 'sip_valid_until',
                'bpjs_dpjp_code', 'ihs_number', 'queue_code',
            ]);

            if (array_key_exists('is_active', $professional)) {
                $bool = $this->normalizeBoolean($professional['is_active']);
                if ($bool !== null) {
                    $professional['is_active'] = $bool;
                }
            }

            $this->merge(['professional' => $professional]);
        }

        if ($this->has('remove_signature')) {
            $bool = $this->normalizeBoolean($this->input('remove_signature'));
            if ($bool !== null) {
                $this->merge(['remove_signature' => $bool]);
            }
        }
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        $doctor = $this->currentDoctor();
        $person = $doctor?->person;
        $isPatch = $this->isMethod('patch');
        $required = $isPatch ? ['sometimes', 'required'] : ['required'];
        $requiredGroup = $isPatch ? ['sometimes', 'array'] : ['required', 'array'];

        $provinceId = $this->effectivePersonValue('province_id', $person?->id_provinsi);
        $regencyId = $this->effectivePersonValue('regency_id', $person?->id_kabupaten);
        $districtId = $this->effectivePersonValue('district_id', $person?->id_kecamatan);

        return [
            'person' => $requiredGroup,
            'person.national_id' => [
                'bail', ...$required, 'string', 'regex:/^\d{1,18}$/',
                SimrsRule::unique(MasterPersonIndex::class, 'no_ktp')->ignore($person),
            ],
            'person.name' => ['bail', ...$required, 'string', 'max:50', $this->latin1()],
            'person.birth_place' => ['bail', 'nullable', 'string', 'max:50', $this->latin1()],
            'person.birth_date' => ['nullable', 'date_format:Y-m-d'],
            'person.gender' => ['bail', ...$required, 'string', Rule::in(['L', 'P'])],
            'person.blood_type' => ['nullable', 'string', Rule::in(self::BLOOD_TYPES)],
            'person.religion' => ['nullable', 'string', Rule::in(self::RELIGIONS)],
            'person.marital_status' => ['nullable', 'string', Rule::in(self::MARITAL_STATUSES)],
            'person.nationality' => ['nullable', 'string', Rule::in(self::NATIONALITIES)],
            'person.allergies' => ['bail', 'nullable', 'string', 'max:255', $this->latin1()],
            'person.education_id' => $this->educationRules($person),
            'person.occupation_id' => $this->occupationRules($person),
            'person.address' => ['bail', 'nullable', 'string', 'max:255', $this->latin1()],
            'person.province_id' => $this->provinceRules($person),
            'person.regency_id' => $this->regencyRules($person, $provinceId),
            'person.district_id' => $this->districtRules($person, $regencyId),
            'person.village_id' => $this->villageRules($person, $districtId),
            'person.postal_code' => ['bail', 'nullable', 'string', 'max:50', $this->latin1()],
            'person.phone' => ['bail', 'nullable', 'string', 'max:50', $this->latin1()],
            'person.email' => ['bail', 'nullable', 'email', 'max:50', $this->latin1()],
            'person.ihs_number' => ['bail', 'nullable', 'string', 'max:255', $this->latin1()],

            'professional' => $requiredGroup,
            'professional.specialization_id' => $this->specializationRules($doctor),
            'professional.str_number' => ['bail', 'nullable', 'string', 'max:25', $this->latin1()],
            'professional.sip_number' => [
                'bail', 'nullable', 'string', 'max:255', $this->latin1(),
                SimrsRule::unique(Doctor::class, 'sip')->ignore($doctor),
            ],
            'professional.sip_valid_until' => ['nullable', 'date_format:Y-m-d'],
            'professional.bpjs_dpjp_code' => ['bail', 'nullable', 'string', 'max:255', $this->latin1()],
            'professional.ihs_number' => ['bail', 'nullable', 'string', 'max:255', $this->latin1()],
            'professional.queue_code' => ['bail', 'nullable', 'string', 'max:10', $this->latin1()],
            'professional.is_active' => ['sometimes', 'boolean'],

            'signature' => ['nullable', 'file', 'image', 'mimes:jpeg,jpg,png', 'max:2048'],
            'remove_signature' => ['sometimes', 'boolean'],
        ];
    }

    /** @return array<int, Closure(Validator): void> */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $errors = $validator->errors();
                $person = $this->currentDoctor()?->person;
                $provinceId = $this->effectivePersonValue('province_id', $person?->id_provinsi);
                $regencyId = $this->effectivePersonValue('regency_id', $person?->id_kabupaten);
                $districtId = $this->effectivePersonValue('district_id', $person?->id_kecamatan);
                $villageId = $this->effectivePersonValue('village_id', $person?->id_kelurahan);

                if ($regencyId !== null && $provinceId === null) {
                    $errors->add('person.province_id', 'Provinsi wajib dipilih sebelum memilih kabupaten/kota.');
                } elseif (
                    $regencyId !== null
                    && ! $errors->hasAny(['person.province_id', 'person.regency_id'])
                    && ! Regency::query()->whereKey($regencyId)->where('id_provinsi', $provinceId)->exists()
                ) {
                    $errors->add('person.regency_id', 'Kabupaten/kota tidak ditemukan atau tidak berada pada provinsi yang dipilih.');
                }

                if ($districtId !== null && $regencyId === null) {
                    $errors->add('person.regency_id', 'Kabupaten/kota wajib dipilih sebelum memilih kecamatan.');
                } elseif (
                    $districtId !== null
                    && ! $errors->hasAny(['person.regency_id', 'person.district_id'])
                    && ! District::query()->whereKey($districtId)->where('id_kabupaten', $regencyId)->exists()
                ) {
                    $errors->add('person.district_id', 'Kecamatan tidak ditemukan atau tidak berada pada kabupaten/kota yang dipilih.');
                }

                if ($villageId !== null && $districtId === null) {
                    $errors->add('person.district_id', 'Kecamatan wajib dipilih sebelum memilih kelurahan.');
                } elseif (
                    $villageId !== null
                    && ! $errors->hasAny(['person.district_id', 'person.village_id'])
                    && ! Village::query()->whereKey((int) $villageId)->where('id_kecamatan', $districtId)->exists()
                ) {
                    $errors->add('person.village_id', 'Kelurahan tidak ditemukan atau tidak berada pada kecamatan yang dipilih.');
                }
            },
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'person.national_id.required' => 'Nomor KTP (NIK) wajib diisi.',
            'person.national_id.regex' => 'Nomor KTP (NIK) harus berupa angka maksimal 18 digit.',
            'person.national_id.unique' => 'Nomor KTP (NIK) sudah terdaftar pada data person lain.',
            'person.name.required' => 'Nama lengkap dokter wajib diisi.',
            'person.name.max' => 'Nama lengkap dokter maksimal 50 karakter.',
            'person.gender.required' => 'Jenis kelamin wajib dipilih.',
            'person.gender.in' => 'Jenis kelamin yang dipilih tidak valid.',
            'person.blood_type.in' => 'Golongan darah yang dipilih tidak valid.',
            'person.religion.in' => 'Agama yang dipilih tidak valid.',
            'person.marital_status.in' => 'Status perkawinan yang dipilih tidak valid.',
            'person.nationality.in' => 'Kebangsaan yang dipilih tidak valid.',
            'person.education_id.exists' => 'Pendidikan yang dipilih tidak aktif atau tidak ditemukan.',
            'person.occupation_id.exists' => 'Pekerjaan yang dipilih tidak aktif atau tidak ditemukan.',
            'person.province_id.exists' => 'Provinsi yang dipilih tidak aktif atau tidak ditemukan.',
            'person.regency_id.exists' => 'Kabupaten/kota tidak ditemukan atau tidak berada pada provinsi yang dipilih.',
            'person.district_id.exists' => 'Kecamatan tidak ditemukan atau tidak berada pada kabupaten/kota yang dipilih.',
            'person.village_id.exists' => 'Kelurahan tidak ditemukan atau tidak berada pada kecamatan yang dipilih.',
            'person.email.email' => 'Format alamat email tidak valid.',
            'professional.specialization_id.required' => 'Spesialisasi wajib dipilih.',
            'professional.specialization_id.exists' => 'Spesialisasi yang dipilih tidak aktif atau tidak ditemukan.',
            'professional.str_number.max' => 'Nomor STR maksimal 25 karakter.',
            'professional.sip_number.unique' => 'Nomor SIP sudah digunakan dokter lain.',
            'signature.image' => 'Tanda tangan harus berupa file gambar.',
            'signature.mimes' => 'Format tanda tangan harus berupa JPEG, JPG, atau PNG.',
            'signature.max' => 'Ukuran file tanda tangan maksimal 2MB.',
        ];
    }

    /** @return array<string, mixed> */
    public function toPersonColumns(): array
    {
        $validated = $this->validated();
        /** @var array<string, mixed> $personInput */
        $personInput = $validated['person'] ?? [];
        $columns = [];

        foreach ([
            'national_id' => 'no_ktp',
            'name' => 'nama',
            'birth_place' => 'tempat_lahir',
            'birth_date' => 'tgl_lahir',
            'gender' => 'gender',
            'blood_type' => 'gol_darah',
            'religion' => 'agama',
            'marital_status' => 'status_perkawinan',
            'nationality' => 'kebangsaan',
            'allergies' => 'alergi_lainnya',
            'address' => 'alamat',
            'province_id' => 'id_provinsi',
            'regency_id' => 'id_kabupaten',
            'district_id' => 'id_kecamatan',
            'postal_code' => 'kode_pos',
            'email' => 'email',
            'education_id' => 'id_pendidikan',
            'occupation_id' => 'id_pekerjaan',
        ] as $field => $column) {
            if (array_key_exists($field, $personInput)) {
                $columns[$column] = $personInput[$field];
            }
        }

        if (array_key_exists('village_id', $personInput)) {
            $columns['id_kelurahan'] = $personInput['village_id'] === null ? null : (string) $personInput['village_id'];
        }

        if (array_key_exists('phone', $personInput)) {
            $columns['no_hp'] = $personInput['phone'] ?? '';
        } elseif ($this->currentDoctor() === null) {
            $columns['no_hp'] = '';
        }

        $ihs = $this->resolveIhsNumber($validated);
        if ($ihs['provided']) {
            $columns['ihs_id'] = $ihs['value'];
        }

        return $columns;
    }

    /** @return array<string, mixed> */
    public function toDoctorColumns(): array
    {
        $validated = $this->validated();
        /** @var array<string, mixed> $profInput */
        $profInput = $validated['professional'] ?? [];
        $columns = [];

        foreach ([
            'specialization_id' => 'id_spesialisasi',
            'str_number' => 'no_str',
            'sip_number' => 'sip',
            'sip_valid_until' => 'masa_berlaku',
            'bpjs_dpjp_code' => 'kode_dpjp',
            'queue_code' => 'kode_antrian',
        ] as $field => $column) {
            if (array_key_exists($field, $profInput)) {
                $columns[$column] = $profInput[$field];
            }
        }

        $ihs = $this->resolveIhsNumber($validated);
        if ($ihs['provided']) {
            $columns['ihs_id'] = $ihs['value'];
        }

        if (array_key_exists('is_active', $profInput)) {
            $columns['status'] = $profInput['is_active'] ? ActiveFlag::Active : ActiveFlag::Inactive;
        }

        return $columns;
    }

    public function signatureFile(): ?UploadedFile
    {
        $file = $this->file('signature');

        return $file instanceof UploadedFile ? $file : null;
    }

    public function shouldRemoveSignature(): bool
    {
        return $this->boolean('remove_signature');
    }

    private function currentDoctor(): ?Doctor
    {
        $doctor = $this->route('doctor');

        return $doctor instanceof Doctor ? $doctor->loadMissing('person') : null;
    }

    private function effectivePersonValue(string $key, mixed $existing): ?string
    {
        $personInput = $this->input('person');
        if (is_array($personInput) && array_key_exists($key, $personInput)) {
            $val = $personInput[$key];

            return (is_scalar($val) && (string) $val !== '') ? (string) $val : null;
        }

        return (is_scalar($existing) && (string) $existing !== '') ? (string) $existing : null;
    }

    private function incomingMatches(mixed $incoming, mixed $existing): bool
    {
        return is_scalar($incoming) && is_scalar($existing) && (string) $incoming === (string) $existing;
    }

    /** @return array<int, mixed> */
    private function educationRules(?MasterPersonIndex $person): array
    {
        $rule = SimrsRule::exists(Education::class);
        $incoming = $this->input('person.education_id');
        if ($person === null || ! $this->incomingMatches($incoming, $person->id_pendidikan)) {
            $rule->where('status', ActiveFlag::Active->value);
        }

        return ['bail', 'nullable', 'integer', 'min:1', 'max:2147483647', $rule];
    }

    /** @return array<int, mixed> */
    private function occupationRules(?MasterPersonIndex $person): array
    {
        $rule = SimrsRule::exists(Occupation::class);
        $incoming = $this->input('person.occupation_id');
        if ($person === null || ! $this->incomingMatches($incoming, $person->id_pekerjaan)) {
            $rule->where('status', ActiveFlag::Active->value);
        }

        return ['bail', 'nullable', 'integer', 'min:1', 'max:2147483647', $rule];
    }

    /** @return array<int, mixed> */
    private function specializationRules(?Doctor $doctor): array
    {
        $required = $this->isMethod('patch') ? ['sometimes', 'required'] : ['required'];
        $rule = SimrsRule::exists(Specialization::class);
        $incoming = $this->input('professional.specialization_id');
        if ($doctor === null || ! $this->incomingMatches($incoming, $doctor->id_spesialisasi)) {
            $rule->where('status', ActiveFlag::Active->value);
        }

        return ['bail', ...$required, 'integer', 'min:1', 'max:2147483647', $rule];
    }

    /** @return array<int, mixed> */
    private function provinceRules(?MasterPersonIndex $person): array
    {
        $rule = SimrsRule::exists(Province::class);
        $incoming = $this->input('person.province_id');
        if ($person === null || ! $this->incomingMatches($incoming, $person->id_provinsi)) {
            $rule->where('status', 1);
        }

        return ['bail', 'nullable', 'string', 'max:2', $rule];
    }

    /** @return array<int, mixed> */
    private function regencyRules(?MasterPersonIndex $person, ?string $provinceId): array
    {
        $rule = SimrsRule::exists(Regency::class);
        if ($provinceId !== null) {
            $rule->where('id_provinsi', $provinceId);
        }

        $incoming = $this->input('person.regency_id');
        if ($person === null || ! $this->incomingMatches($incoming, $person->id_kabupaten)) {
            $rule->where('status', 1);
        }

        return ['bail', 'nullable', 'string', 'max:4', $rule];
    }

    /** @return array<int, mixed> */
    private function districtRules(?MasterPersonIndex $person, ?string $regencyId): array
    {
        $rule = SimrsRule::exists(District::class);
        if ($regencyId !== null) {
            $rule->where('id_kabupaten', $regencyId);
        }

        $incoming = $this->input('person.district_id');
        if ($person === null || ! $this->incomingMatches($incoming, $person->id_kecamatan)) {
            $rule->where('status', 1);
        }

        return ['bail', 'nullable', 'string', 'max:7', $rule];
    }

    /** @return array<int, mixed> */
    private function villageRules(?MasterPersonIndex $person, ?string $districtId): array
    {
        $rule = SimrsRule::exists(Village::class);
        if ($districtId !== null) {
            $rule->where('id_kecamatan', $districtId);
        }

        $incoming = $this->input('person.village_id');
        if ($person === null || ! $this->incomingMatches($incoming, $person->id_kelurahan)) {
            $rule->where('status', 1);
        }

        return ['bail', 'nullable', 'integer', 'min:1', 'max:2147483647', $rule];
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array{provided: bool, value: ?string}
     */
    private function resolveIhsNumber(array $validated): array
    {
        $person = is_array($validated['person'] ?? null) ? $validated['person'] : [];
        $prof = is_array($validated['professional'] ?? null) ? $validated['professional'] : [];

        if (array_key_exists('ihs_number', $person)) {
            $val = $person['ihs_number'];

            return ['provided' => true, 'value' => is_string($val) ? $val : null];
        }

        if (array_key_exists('ihs_number', $prof)) {
            $val = $prof['ihs_number'];

            return ['provided' => true, 'value' => is_string($val) ? $val : null];
        }

        return ['provided' => false, 'value' => null];
    }

    /**
     * @param  array<mixed, mixed>  $data
     * @param  array<int, string>  $keys
     * @return array<mixed, mixed>
     */
    private function normalizeNestedStrings(array $data, array $keys): array
    {
        foreach ($keys as $key) {
            if (! array_key_exists($key, $data)) {
                continue;
            }
            if (is_string($data[$key])) {
                $trimmed = trim($data[$key]);
                $data[$key] = $trimmed === '' ? null : $trimmed;
            }
        }

        return $data;
    }

    private function normalizeBoolean(mixed $value): ?bool
    {
        if (is_bool($value)) {
            return $value;
        }

        return match ($value) {
            1, '1', 'true' => true,
            0, '0', 'false' => false,
            default => null,
        };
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
