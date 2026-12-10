<?php

namespace App\Http\Requests\Admission;

use App\Enums\ActiveFlag;
use App\Models\MasterData\Doctor;
use App\Models\MasterData\Guarantor;
use App\Models\MasterData\Polyclinic;
use App\Models\MasterData\ReferralSource;
use App\Models\Registration\Patient;
use App\Rules\SimrsRule;
use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Foundation\Http\FormRequest;

final class StoreAdmissionRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $updates = [];

        if ($this->has('admission_date') && is_string($this->input('admission_date'))) {
            $rawDate = trim((string) $this->input('admission_date'));
            if (preg_match('/^(\d{2})-(\d{2})-(\d{4})$/', $rawDate, $matches) === 1) {
                $updates['admission_date'] = "{$matches[3]}-{$matches[2]}-{$matches[1]}";
            } elseif ($rawDate === '') {
                $updates['admission_date'] = null;
            }
        }

        if ($this->has('admission_time') && is_string($this->input('admission_time'))) {
            $rawTime = trim((string) $this->input('admission_time'));
            if (preg_match('/^\d{2}:\d{2}$/', $rawTime) === 1) {
                $updates['admission_time'] = "{$rawTime}:00";
            } elseif ($rawTime === '') {
                $updates['admission_time'] = null;
            }
        }

        foreach (['insurance_number', 'referral_name', 'notes', 'case_type', 'kode_booking', 'visit_type'] as $field) {
            if ($this->has($field) && is_string($this->input($field))) {
                $trimmed = trim((string) $this->input($field));
                $updates[$field] = $trimmed === '' ? null : $trimmed;
            }
        }

        if ($this->has('idempotency_key') && is_string($this->input('idempotency_key'))) {
            $trimmed = trim((string) $this->input('idempotency_key'));
            $updates['idempotency_key'] = $trimmed === '' ? null : $trimmed;
        } elseif ($this->header('X-Idempotency-Key') !== null) {
            $headerKey = trim((string) $this->header('X-Idempotency-Key'));
            if ($headerKey !== '') {
                $updates['idempotency_key'] = $headerKey;
            }
        }

        if ($updates !== []) {
            $this->merge($updates);
        }
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'patient_id' => [
                'bail',
                'required',
                'integer',
                'min:1',
                'max:2147483647',
                SimrsRule::exists(Patient::class)->where('status', ActiveFlag::Active->value),
            ],
            'polyclinic_id' => [
                'bail',
                'required',
                'integer',
                'min:1',
                'max:2147483647',
                SimrsRule::exists(Polyclinic::class)->where('status', ActiveFlag::Active->value),
            ],
            'doctor_id' => [
                'bail',
                'required',
                'integer',
                'min:1',
                'max:2147483647',
                SimrsRule::exists(Doctor::class)->where('status', ActiveFlag::Active->value),
            ],
            'guarantor_id' => [
                'bail',
                'required',
                'integer',
                'min:1',
                'max:2147483647',
                SimrsRule::exists(Guarantor::class)->where('status', 1),
            ],
            'insurance_number' => ['nullable', 'string', 'max:30'],
            'referral_source_id' => [
                'bail',
                'nullable',
                'integer',
                'min:1',
                SimrsRule::exists(ReferralSource::class)->where('status', 1),
            ],
            'referral_name' => ['nullable', 'string', 'max:255'],
            'visit_type' => ['nullable', 'string', 'in:rawat-jalan,igd,rawat-inap'],
            'case_type' => ['nullable', 'string', 'max:50'],
            'admission_date' => ['nullable', 'date_format:Y-m-d'],
            'admission_time' => ['nullable', 'regex:/^\d{2}:\d{2}(:\d{2})?$/'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'kode_booking' => ['nullable', 'string', 'max:20'],
            'idempotency_key' => ['nullable', 'string', 'max:120'],
            'emergency_contact' => ['nullable', 'array'],
            'emergency_contact.name' => ['nullable', 'string', 'max:255'],
            'emergency_contact.relationship' => ['nullable', 'string', 'max:255'],
            'emergency_contact.phone' => ['nullable', 'string', 'max:255'],
            'emergency_contact.address' => ['nullable', 'string', 'max:255'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'patient_id.required' => 'Pasien wajib dipilih.',
            'patient_id.exists' => 'Data pasien tidak ditemukan atau tidak aktif.',
            'polyclinic_id.required' => 'Poliklinik / unit pelayanan wajib dipilih.',
            'polyclinic_id.exists' => 'Poliklinik yang dipilih tidak ditemukan atau tidak aktif.',
            'doctor_id.required' => 'Dokter pemeriksa wajib dipilih.',
            'doctor_id.exists' => 'Dokter yang dipilih tidak ditemukan atau tidak aktif.',
            'guarantor_id.required' => 'Jenis asuransi / penjamin wajib dipilih.',
            'guarantor_id.exists' => 'Jenis asuransi / penjamin tidak ditemukan atau tidak aktif.',
            'insurance_number.max' => 'Nomor asuransi maksimal 30 karakter.',
            'referral_source_id.exists' => 'Asal rujukan tidak ditemukan atau tidak aktif.',
            'kode_booking.max' => 'Kode booking maksimal 20 karakter.',
        ];
    }

    public function resolvedAdmissionTimestamp(): DateTimeImmutable
    {
        $tz = new DateTimeZone('Asia/Jakarta');
        $now = new DateTimeImmutable('now', $tz);
        $date = $this->validated('admission_date') ?? $now->format('Y-m-d');
        $time = $this->validated('admission_time') ?? $now->format('H:i:s');
        if (strlen($time) === 5) {
            $time .= ':00';
        }

        $parsed = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', "{$date} {$time}", $tz);

        return $parsed instanceof DateTimeImmutable ? $parsed : $now;
    }

    /** @return array<string, mixed> */
    public function toPayload(): array
    {
        $validated = $this->validated();
        $timestamp = $this->resolvedAdmissionTimestamp();
        $visitType = (string) ($validated['visit_type'] ?? 'rawat-jalan');
        $caraMasuk = $visitType === 'igd' ? 'igd' : 'poliklinik';
        $emergencyContact = is_array($validated['emergency_contact'] ?? null) ? $validated['emergency_contact'] : [];

        return [
            'idempotency_key' => $validated['idempotency_key'] ?? null,
            'patient_id' => (int) $validated['patient_id'],
            'polyclinic_id' => (int) $validated['polyclinic_id'],
            'doctor_id' => (int) $validated['doctor_id'],
            'guarantor_id' => (int) $validated['guarantor_id'],
            'insurance_number' => $validated['insurance_number'] ?? null,
            'referral_source_id' => isset($validated['referral_source_id']) ? (int) $validated['referral_source_id'] : null,
            'referral_name' => $validated['referral_name'] ?? null,
            'cara_masuk' => $caraMasuk,
            'case_type' => $validated['case_type'] ?? 'pemeriksaan kasus baru',
            'notes' => $validated['notes'] ?? null,
            'kode_booking' => $validated['kode_booking'] ?? null,
            'admission_date' => $timestamp->format('Y-m-d'),
            'admission_datetime' => $timestamp->format('Y-m-d H:i:s'),
            'emergency_contact' => [
                'name' => isset($emergencyContact['name']) ? trim((string) $emergencyContact['name']) : null,
                'relationship' => isset($emergencyContact['relationship']) ? trim((string) $emergencyContact['relationship']) : null,
                'phone' => isset($emergencyContact['phone']) ? trim((string) $emergencyContact['phone']) : null,
                'address' => isset($emergencyContact['address']) ? trim((string) $emergencyContact['address']) : null,
            ],
        ];
    }
}
