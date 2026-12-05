<?php

namespace App\Http\Requests\MasterData\Employee;

use App\Enums\ActiveFlag;
use App\Models\MasterData\District;
use App\Models\MasterData\Education;
use App\Models\MasterData\Employee;
use App\Models\MasterData\MasterPersonIndex;
use App\Models\MasterData\Occupation;
use App\Models\MasterData\Position;
use App\Models\MasterData\Province;
use App\Models\MasterData\Regency;
use App\Models\MasterData\Village;
use App\Rules\SimrsRule;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

final class SaveEmployeeRequest extends FormRequest
{
    private const BLOOD_TYPES = ['A', 'B', 'O', 'AB', '-'];

    private const RELIGIONS = ['Islam', 'Kristen', 'Katolik', 'Hindu', 'Budha', 'Khong Hucu'];

    private const MARITAL_STATUSES = ['Belum Kawin', 'Kawin', 'Cerai Hidup', 'Cerai Mati', 'Duda', 'Janda'];

    private const NATIONALITIES = ['WNI', 'WNA'];

    protected function prepareForValidation(): void
    {
        $stringKeys = [
            'national_id', 'code', 'name', 'birth_place', 'birth_date',
            'gender', 'blood_type', 'religion', 'marital_status', 'nationality',
            'allergies', 'address', 'postal_code', 'phone', 'email', 'ihs_number',
            'province_id', 'regency_id', 'district_id', 'village_id',
            'education_id', 'occupation_id', 'position_id',
        ];

        $merge = [];
        foreach ($stringKeys as $key) {
            if (! $this->exists($key)) {
                continue;
            }

            $val = $this->input($key);
            if (is_string($val)) {
                $trimmed = trim($val);
                $merge[$key] = $trimmed === '' ? null : $trimmed;
            }
        }

        if (! $this->exists('regency_id') && $this->exists('city_id')) {
            $cityVal = $this->input('city_id');
            $merge['regency_id'] = is_string($cityVal) && trim($cityVal) === '' ? null : $cityVal;
        }

        $bloodType = $merge['blood_type'] ?? $this->input('blood_type');
        if ($bloodType === 'Unknown') {
            $merge['blood_type'] = '-';
        }

        $religion = $merge['religion'] ?? $this->input('religion');
        if (is_string($religion)) {
            $merge['religion'] = match (mb_strtolower($religion)) {
                'buddha' => 'Budha',
                'khonghucu' => 'Khong Hucu',
                default => $religion,
            };
        }

        if ($this->has('is_active')) {
            $bool = $this->normalizeBoolean($this->input('is_active'));
            if ($bool !== null) {
                $merge['is_active'] = $bool;
            }
        }

        if ($this->has('remove_signature')) {
            $bool = $this->normalizeBoolean($this->input('remove_signature'));
            if ($bool !== null) {
                $merge['remove_signature'] = $bool;
            }
        }

        if ($merge !== []) {
            $this->merge($merge);
        }
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        $employee = $this->currentEmployee();
        $person = $employee?->person;
        $isPatch = $this->isMethod('patch');
        $required = $isPatch ? ['sometimes', 'required'] : ['required'];

        $provinceId = $this->effectiveValue('province_id', $person?->id_provinsi);
        $regencyId = $this->effectiveValue('regency_id', $person?->id_kabupaten);
        $districtId = $this->effectiveValue('district_id', $person?->id_kecamatan);

        return [
            'national_id' => [
                'bail', 'nullable', 'string', 'regex:/^\d{1,18}$/',
                SimrsRule::unique(MasterPersonIndex::class, 'no_ktp')->ignore($person),
            ],
            'code' => [
                'bail', 'nullable', 'string', 'max:30',
                $this->koi8r(),
                $this->uniqueEmployeeCode($employee),
            ],
            'name' => ['bail', ...$required, 'string', 'max:50', $this->latin1()],
            'birth_place' => ['bail', 'nullable', 'string', 'max:50', $this->latin1()],
            'birth_date' => ['nullable', 'date_format:Y-m-d'],
            'gender' => ['nullable', 'string', Rule::in(['L', 'P'])],
            'blood_type' => ['nullable', 'string', Rule::in(self::BLOOD_TYPES)],
            'religion' => ['nullable', 'string', Rule::in(self::RELIGIONS)],
            'marital_status' => ['nullable', 'string', Rule::in(self::MARITAL_STATUSES)],
            'nationality' => ['nullable', 'string', Rule::in(self::NATIONALITIES)],
            'allergies' => ['bail', 'nullable', 'string', 'max:255', $this->latin1()],
            'address' => ['bail', 'nullable', 'string', 'max:255', $this->latin1()],
            'postal_code' => ['bail', 'nullable', 'string', 'max:50', $this->latin1()],
            'phone' => ['bail', 'nullable', 'string', 'max:50', $this->latin1()],
            'email' => ['bail', 'nullable', 'email', 'max:50', $this->latin1()],
            'ihs_number' => ['bail', 'nullable', 'string', 'max:255', $this->latin1()],

            'education_id' => $this->educationRules($person),
            'occupation_id' => $this->occupationRules($person),
            'position_id' => $this->positionRules($employee),

            'province_id' => $this->provinceRules($person),
            'regency_id' => $this->regencyRules($person, $provinceId),
            'district_id' => $this->districtRules($person, $regencyId),
            'village_id' => $this->villageRules($person, $districtId),

            'is_active' => ['sometimes', 'boolean'],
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
                $person = $this->currentEmployee()?->person;
                $provinceId = $this->effectiveValue('province_id', $person?->id_provinsi);
                $regencyId = $this->effectiveValue('regency_id', $person?->id_kabupaten);
                $districtId = $this->effectiveValue('district_id', $person?->id_kecamatan);
                $villageId = $this->effectiveValue('village_id', $person?->id_kelurahan);

                if ($regencyId !== null && $provinceId === null) {
                    $errors->add('province_id', 'Provinsi wajib dipilih sebelum memilih kabupaten/kota.');
                } elseif (
                    $regencyId !== null
                    && ! $errors->hasAny(['province_id', 'regency_id'])
                    && ! Regency::query()->whereKey($regencyId)->where('id_provinsi', $provinceId)->exists()
                ) {
                    $errors->add('regency_id', 'Kabupaten/kota tidak ditemukan atau tidak berada pada provinsi yang dipilih.');
                }

                if ($districtId !== null && $regencyId === null) {
                    $errors->add('regency_id', 'Kabupaten/kota wajib dipilih sebelum memilih kecamatan.');
                } elseif (
                    $districtId !== null
                    && ! $errors->hasAny(['regency_id', 'district_id'])
                    && ! District::query()->whereKey($districtId)->where('id_kabupaten', $regencyId)->exists()
                ) {
                    $errors->add('district_id', 'Kecamatan tidak ditemukan atau tidak berada pada kabupaten/kota yang dipilih.');
                }

                if ($villageId !== null && $districtId === null) {
                    $errors->add('district_id', 'Kecamatan wajib dipilih sebelum memilih kelurahan.');
                } elseif (
                    $villageId !== null
                    && ! $errors->hasAny(['district_id', 'village_id'])
                    && ! Village::query()->whereKey((int) $villageId)->where('id_kecamatan', $districtId)->exists()
                ) {
                    $errors->add('village_id', 'Kelurahan tidak ditemukan atau tidak berada pada kecamatan yang dipilih.');
                }
            },
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'national_id.regex' => 'Nomor KTP (NIK) harus berupa angka maksimal 18 digit.',
            'national_id.unique' => 'Nomor KTP (NIK) sudah terdaftar pada data person lain.',
            'code.max' => 'NIP maksimal 30 karakter.',
            'name.required' => 'Nama lengkap pegawai wajib diisi.',
            'name.max' => 'Nama lengkap pegawai maksimal 50 karakter.',
            'birth_place.max' => 'Tempat lahir maksimal 50 karakter.',
            'gender.in' => 'Jenis kelamin yang dipilih tidak valid.',
            'blood_type.in' => 'Golongan darah yang dipilih tidak valid.',
            'religion.in' => 'Agama yang dipilih tidak valid.',
            'marital_status.in' => 'Status perkawinan yang dipilih tidak valid.',
            'nationality.in' => 'Kebangsaan yang dipilih tidak valid.',
            'education_id.exists' => 'Pendidikan yang dipilih tidak aktif atau tidak ditemukan.',
            'occupation_id.exists' => 'Pekerjaan yang dipilih tidak aktif atau tidak ditemukan.',
            'position_id.exists' => 'Jabatan yang dipilih tidak aktif atau tidak ditemukan.',
            'province_id.exists' => 'Provinsi yang dipilih tidak aktif atau tidak ditemukan.',
            'regency_id.exists' => 'Kabupaten/kota tidak ditemukan atau tidak berada pada provinsi yang dipilih.',
            'district_id.exists' => 'Kecamatan tidak ditemukan atau tidak berada pada kabupaten/kota yang dipilih.',
            'village_id.exists' => 'Kelurahan tidak ditemukan atau tidak berada pada kecamatan yang dipilih.',
            'email.email' => 'Format alamat email tidak valid.',
            'signature.image' => 'Tanda tangan harus berupa file gambar.',
            'signature.mimes' => 'Format tanda tangan harus berupa JPEG, JPG, atau PNG.',
            'signature.max' => 'Ukuran file tanda tangan maksimal 2MB.',
        ];
    }

    /** @return array<string, mixed> */
    public function toPersonColumns(): array
    {
        $validated = $this->validated();
        $columns = [];

        $directMap = [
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
            'postal_code' => 'kode_pos',
            'email' => 'email',
            'ihs_number' => 'ihs_id',
            'education_id' => 'id_pendidikan',
            'occupation_id' => 'id_pekerjaan',
            'province_id' => 'id_provinsi',
            'regency_id' => 'id_kabupaten',
            'district_id' => 'id_kecamatan',
        ];

        foreach ($directMap as $input => $column) {
            if (array_key_exists($input, $validated)) {
                $columns[$column] = $validated[$input];
            }
        }

        if (array_key_exists('village_id', $validated)) {
            $columns['id_kelurahan'] = $validated['village_id'] !== null ? (string) $validated['village_id'] : null;
        }

        if (array_key_exists('phone', $validated)) {
            $columns['no_hp'] = (string) ($validated['phone'] ?? '');
        }

        return $columns;
    }

    /** @return array<string, mixed> */
    public function toEmployeeColumns(): array
    {
        $validated = $this->validated();
        $columns = [];

        if (array_key_exists('code', $validated)) {
            $columns['nip'] = $validated['code'];
        }

        if (array_key_exists('position_id', $validated)) {
            $columns['id_jabatan'] = $validated['position_id'];
        }

        if (array_key_exists('is_active', $validated)) {
            $columns['status'] = $validated['is_active'] ? ActiveFlag::Active : ActiveFlag::Inactive;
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

    private function currentEmployee(): ?Employee
    {
        $employee = $this->route('employee');

        return $employee instanceof Employee ? $employee->loadMissing('person') : null;
    }

    private function effectiveValue(string $key, mixed $existing): ?string
    {
        if ($this->exists($key)) {
            $val = $this->input($key);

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
        $incoming = $this->input('education_id');
        if ($person === null || ! $this->incomingMatches($incoming, $person->id_pendidikan)) {
            $rule->where('status', ActiveFlag::Active->value);
        }

        return ['bail', 'nullable', 'integer', 'min:1', 'max:2147483647', $rule];
    }

    /** @return array<int, mixed> */
    private function occupationRules(?MasterPersonIndex $person): array
    {
        $rule = SimrsRule::exists(Occupation::class);
        $incoming = $this->input('occupation_id');
        if ($person === null || ! $this->incomingMatches($incoming, $person->id_pekerjaan)) {
            $rule->where('status', ActiveFlag::Active->value);
        }

        return ['bail', 'nullable', 'integer', 'min:1', 'max:2147483647', $rule];
    }

    /** @return array<int, mixed> */
    private function positionRules(?Employee $employee): array
    {
        $rule = SimrsRule::exists(Position::class);
        $incoming = $this->input('position_id');
        if ($employee === null || ! $this->incomingMatches($incoming, $employee->id_jabatan)) {
            $rule->where('status', ActiveFlag::Active->value);
        }

        return ['bail', 'nullable', 'integer', 'min:1', 'max:2147483647', $rule];
    }

    /** @return array<int, mixed> */
    private function provinceRules(?MasterPersonIndex $person): array
    {
        $rule = SimrsRule::exists(Province::class);
        $incoming = $this->input('province_id');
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

        $incoming = $this->input('regency_id');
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

        $incoming = $this->input('district_id');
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

        $incoming = $this->input('village_id');
        if ($person === null || ! $this->incomingMatches($incoming, $person->id_kelurahan)) {
            $rule->where('status', 1);
        }

        return ['bail', 'nullable', 'integer', 'min:1', 'max:2147483647', $rule];
    }

    private function uniqueEmployeeCode(?Employee $employee): Closure
    {
        return static function (string $attribute, mixed $value, Closure $fail) use ($employee): void {
            if (! is_string($value) || $value === '') {
                return;
            }

            $query = Employee::query()->whereRaw('LOWER(nip) = ?', [mb_strtolower($value)]);
            if ($employee !== null) {
                $query->whereKeyNot($employee->id);
            }

            if ($query->exists()) {
                $fail('NIP pegawai sudah digunakan.');
            }
        };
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

    private function koi8r(): Closure
    {
        return static function (string $attribute, mixed $value, Closure $fail): void {
            if (! is_string($value)) {
                return;
            }

            $encoded = mb_convert_encoding($value, 'KOI8-R', 'UTF-8');

            if (mb_convert_encoding($encoded, 'UTF-8', 'KOI8-R') !== $value) {
                $fail('Kolom :attribute berisi karakter yang tidak didukung skema SIMRS.');
            }
        };
    }
}
