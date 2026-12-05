<?php

namespace App\Http\Requests\MasterData\DoctorSchedule;

use App\Enums\ActiveFlag;
use App\Models\MasterData\Doctor;
use App\Models\MasterData\DoctorSchedule;
use App\Models\MasterData\Polyclinic;
use App\Rules\SimrsRule;
use Illuminate\Foundation\Http\FormRequest;

final class SaveDoctorScheduleRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $updates = [];

        foreach (['start_time', 'end_time'] as $field) {
            if ($this->has($field) && is_string($this->input($field))) {
                $trimmed = trim((string) $this->input($field));
                if (preg_match('/^(\d{2}:\d{2}):\d{2}$/', $trimmed, $matches) === 1) {
                    $updates[$field] = $matches[1];
                } else {
                    $updates[$field] = $trimmed;
                }
            }
        }

        if ($this->has('online_quota') && $this->input('online_quota') === '') {
            $updates['online_quota'] = null;
        }

        if ($updates !== []) {
            $this->merge($updates);
        }
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        $schedule = $this->currentSchedule();
        $required = $this->isMethod('patch') ? ['sometimes', 'required'] : ['required'];

        $doctorRule = SimrsRule::exists(Doctor::class);
        if ($schedule === null || (int) $this->input('doctor_id') !== $schedule->id_dokter) {
            $doctorRule->where('status', ActiveFlag::Active->value);
        }

        $polyclinicRule = SimrsRule::exists(Polyclinic::class);
        if ($schedule === null || (int) $this->input('polyclinic_id') !== $schedule->id_poliklinik) {
            $polyclinicRule->where('status', ActiveFlag::Active->value);
        }

        $startTime = $this->input('start_time') ?? $this->formatHi($schedule?->jam_mulai);
        $endRules = ['bail', ...$required, 'date_format:H:i'];
        if (is_string($startTime) && preg_match('/^\d{2}:\d{2}$/', $startTime) === 1) {
            $endRules[] = 'after:'.$startTime;
        }

        return [
            'doctor_id' => ['bail', ...$required, 'integer', 'min:1', 'max:2147483647', $doctorRule],
            'polyclinic_id' => ['bail', ...$required, 'integer', 'min:1', 'max:2147483647', $polyclinicRule],
            'day_of_week' => ['bail', ...$required, 'integer', 'between:1,7'],
            'start_time' => ['bail', ...$required, 'date_format:H:i'],
            'end_time' => $endRules,
            'is_holiday' => ['sometimes', 'boolean'],
            'online_quota' => ['nullable', 'integer', 'min:0', 'max:2147483647'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'doctor_id.required' => 'Dokter wajib dipilih.',
            'doctor_id.exists' => 'Dokter yang dipilih tidak aktif atau tidak ditemukan.',
            'polyclinic_id.required' => 'Poliklinik wajib dipilih.',
            'polyclinic_id.exists' => 'Poliklinik yang dipilih tidak aktif atau tidak ditemukan.',
            'day_of_week.required' => 'Hari praktik wajib dipilih.',
            'day_of_week.between' => 'Hari praktik harus antara Senin (1) sampai Minggu (7).',
            'start_time.required' => 'Jam mulai wajib diisi.',
            'start_time.date_format' => 'Format jam mulai harus JJ:MM.',
            'end_time.required' => 'Jam selesai wajib diisi.',
            'end_time.date_format' => 'Format jam selesai harus JJ:MM.',
            'end_time.after' => 'Jam selesai harus lebih besar dari jam mulai.',
            'online_quota.min' => 'Kuota online minimal 0.',
        ];
    }

    /** @return array<string, mixed> */
    public function toColumns(): array
    {
        $validated = $this->validated();
        $columns = [];

        if (array_key_exists('doctor_id', $validated)) {
            $columns['id_dokter'] = (int) $validated['doctor_id'];
        }

        if (array_key_exists('polyclinic_id', $validated)) {
            $columns['id_poliklinik'] = (int) $validated['polyclinic_id'];
        }

        if (array_key_exists('day_of_week', $validated)) {
            $day = (int) $validated['day_of_week'];
            $columns['index_hari'] = $day;
            $columns['hari_praktik'] = DoctorSchedule::DAY_NAMES[$day];
        }

        if (array_key_exists('start_time', $validated)) {
            $columns['jam_mulai'] = $validated['start_time'].':00';
        }

        if (array_key_exists('end_time', $validated)) {
            $columns['jam_selesai'] = $validated['end_time'].':00';
        }

        if (array_key_exists('is_holiday', $validated)) {
            $columns['libur'] = $validated['is_holiday'] ? 1 : 0;
        }

        if (array_key_exists('online_quota', $validated)) {
            $columns['kuota_online'] = $validated['online_quota'];
        }

        return $columns;
    }

    private function currentSchedule(): ?DoctorSchedule
    {
        $schedule = $this->route('doctor_schedule');

        return $schedule instanceof DoctorSchedule ? $schedule : null;
    }

    private function formatHi(?string $time): ?string
    {
        return $time !== null && strlen($time) >= 5 ? substr($time, 0, 5) : null;
    }
}
