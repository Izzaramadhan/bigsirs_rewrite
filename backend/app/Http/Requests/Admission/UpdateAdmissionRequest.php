<?php

namespace App\Http\Requests\Admission;

use App\Enums\ActiveFlag;
use App\Models\Admission\Admission;
use App\Models\MasterData\Doctor;
use App\Models\MasterData\Guarantor;
use App\Models\MasterData\Polyclinic;
use App\Models\MasterData\ReferralSource;
use App\Rules\SimrsRule;
use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Foundation\Http\FormRequest;

final class UpdateAdmissionRequest extends FormRequest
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

        foreach (['insurance_number', 'referral_name', 'notes', 'case_type', 'kode_booking', 'visit_type', 'reason'] as $field) {
            if ($this->has($field) && is_string($this->input($field))) {
                $trimmed = trim((string) $this->input($field));
                $updates[$field] = $trimmed === '' ? null : $trimmed;
            }
        }

        if ($updates !== []) {
            $this->merge($updates);
        }
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        $admission = $this->currentAdmission();
        $visit = $admission?->latestVisit;

        $polyclinicRule = SimrsRule::exists(Polyclinic::class);
        if ($visit === null || (int) $this->input('polyclinic_id') !== (int) $visit->id_poliklinik) {
            $polyclinicRule->where('status', ActiveFlag::Active->value);
        }

        $doctorRule = SimrsRule::exists(Doctor::class);
        if ($visit === null || (int) $this->input('doctor_id') !== (int) $visit->id_dokter) {
            $doctorRule->where('status', ActiveFlag::Active->value);
        }

        $guarantorRule = SimrsRule::exists(Guarantor::class);
        if ($admission === null || (int) $this->input('guarantor_id') !== (int) $admission->id_jenis_asuransi) {
            $guarantorRule->where('status', 1);
        }

        $referralRule = SimrsRule::exists(ReferralSource::class);
        if ($admission === null || (int) $this->input('referral_source_id') !== (int) $admission->id_asal_rujukan) {
            $referralRule->where('status', 1);
        }

        return [
            'visit_id' => ['nullable', 'integer', 'min:1'],
            'polyclinic_id' => ['bail', 'required', 'integer', 'min:1', 'max:2147483647', $polyclinicRule],
            'doctor_id' => ['bail', 'required', 'integer', 'min:1', 'max:2147483647', $doctorRule],
            'guarantor_id' => ['bail', 'required', 'integer', 'min:1', 'max:2147483647', $guarantorRule],
            'insurance_number' => ['nullable', 'string', 'max:30'],
            'referral_source_id' => ['bail', 'nullable', 'integer', 'min:1', $referralRule],
            'referral_name' => ['nullable', 'string', 'max:255'],
            'visit_type' => ['nullable', 'string', 'in:rawat-jalan,igd,rawat-inap'],
            'case_type' => ['nullable', 'string', 'max:50'],
            'admission_date' => ['nullable', 'date_format:Y-m-d'],
            'admission_time' => ['nullable', 'regex:/^\d{2}:\d{2}(:\d{2})?$/'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'reason' => ['nullable', 'string', 'max:500'],
            'kode_booking' => ['nullable', 'string', 'max:20'],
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
            'polyclinic_id.required' => 'Poliklinik / unit tujuan wajib dipilih.',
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

    /** @return array<string, mixed> */
    public function toPayload(): array
    {
        $admission = $this->currentAdmission();
        $validated = $this->validated();
        $tz = new DateTimeZone('Asia/Jakarta');
        $existingTimestamp = $admission?->waktu_admisi?->format('Y-m-d H:i:s');
        $fallback = $existingTimestamp !== null
            ? new DateTimeImmutable($existingTimestamp, $tz)
            : new DateTimeImmutable('now', $tz);

        $date = $validated['admission_date'] ?? $fallback->format('Y-m-d');
        $time = $validated['admission_time'] ?? $fallback->format('H:i:s');
        if (strlen($time) === 5) {
            $time .= ':00';
        }
        $parsed = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', "{$date} {$time}", $tz) ?: $fallback;

        $visitType = (string) ($validated['visit_type'] ?? 'rawat-jalan');
        $caraMasuk = $visitType === 'igd' ? 'igd' : 'poliklinik';
        $emergencyContact = is_array($validated['emergency_contact'] ?? null) ? $validated['emergency_contact'] : [];

        return [
            'visit_id' => isset($validated['visit_id']) ? (int) $validated['visit_id'] : null,
            'polyclinic_id' => (int) $validated['polyclinic_id'],
            'doctor_id' => (int) $validated['doctor_id'],
            'guarantor_id' => (int) $validated['guarantor_id'],
            'insurance_number' => $validated['insurance_number'] ?? null,
            'referral_source_id' => isset($validated['referral_source_id']) ? (int) $validated['referral_source_id'] : null,
            'referral_name' => $validated['referral_name'] ?? null,
            'cara_masuk' => $caraMasuk,
            'case_type' => $validated['case_type'] ?? null,
            'notes' => $validated['notes'] ?? null,
            'reason' => $validated['reason'] ?? null,
            'kode_booking' => $validated['kode_booking'] ?? null,
            'has_date_change' => array_key_exists('admission_date', $validated) && $validated['admission_date'] !== null,
            'has_time_change' => array_key_exists('admission_time', $validated) && $validated['admission_time'] !== null,
            'admission_date' => $parsed->format('Y-m-d'),
            'admission_datetime' => $parsed->format('Y-m-d H:i:s'),
            'has_emergency_contact' => array_key_exists('emergency_contact', $validated),
            'emergency_contact' => [
                'name' => isset($emergencyContact['name']) ? trim((string) $emergencyContact['name']) : null,
                'relationship' => isset($emergencyContact['relationship']) ? trim((string) $emergencyContact['relationship']) : null,
                'phone' => isset($emergencyContact['phone']) ? trim((string) $emergencyContact['phone']) : null,
                'address' => isset($emergencyContact['address']) ? trim((string) $emergencyContact['address']) : null,
            ],
        ];
    }

    private function currentAdmission(): ?Admission
    {
        $raw = $this->route('admission');
        if ($raw instanceof Admission) {
            return $raw->loadMissing('latestVisit');
        }

        if (is_numeric($raw)) {
            return Admission::query()->with('latestVisit')->find((int) $raw);
        }

        return null;
    }
}
