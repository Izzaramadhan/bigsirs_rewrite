<?php

namespace App\Http\Requests\Examination;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class SaveVitalsRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $merge = [];

        if ($this->input('systole') === null && $this->input('sistole') !== null) {
            $merge['systole'] = $this->input('sistole');
        }
        if ($this->input('blood_pressure') === null && $this->input('nilai_tensi') !== null) {
            $merge['blood_pressure'] = $this->input('nilai_tensi');
        }
        if ($this->input('heart_rate') === null && ($this->input('nadi') !== null || $this->input('detak_nadi') !== null)) {
            $merge['heart_rate'] = $this->input('nadi') ?? $this->input('detak_nadi');
        }
        if ($this->input('respiratory_rate') === null && ($this->input('pernafasan') !== null || $this->input('pernapasan') !== null)) {
            $merge['respiratory_rate'] = $this->input('pernafasan') ?? $this->input('pernapasan');
        }
        if ($this->input('temperature') === null && ($this->input('suhu') !== null || $this->input('suhu_tubuh') !== null)) {
            $merge['temperature'] = $this->input('suhu') ?? $this->input('suhu_tubuh');
        }
        if ($this->input('spo2') === null && $this->input('saturasi_o2') !== null) {
            $merge['spo2'] = $this->input('saturasi_o2');
        }
        if ($this->input('weight') === null && $this->input('berat_badan') !== null) {
            $merge['weight'] = $this->input('berat_badan');
        }
        if ($this->input('height') === null && $this->input('tinggi_badan') !== null) {
            $merge['height'] = $this->input('tinggi_badan');
        }
        if ($this->input('waist_circumference') === null && $this->input('lingkar_pinggang') !== null) {
            $merge['waist_circumference'] = $this->input('lingkar_pinggang');
        }
        if ($this->input('gcs') === null && $this->input('skor_gcs') !== null) {
            $merge['gcs'] = $this->input('skor_gcs');
        }
        if ($this->input('blood_type') === null && $this->input('gol_darah') !== null) {
            $merge['blood_type'] = $this->input('gol_darah');
        }

        if (isset($merge['blood_type']) || $this->input('blood_type') !== null) {
            $rawBt = trim((string) ($merge['blood_type'] ?? $this->input('blood_type')));
            if ($rawBt === '- (Belum Tahu)') {
                $merge['blood_type'] = '-';
            } elseif ($rawBt === '') {
                $merge['blood_type'] = null;
            }
        }

        if ($merge !== []) {
            $this->merge($merge);
        }
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'systole' => ['nullable', 'numeric', 'min:0', 'max:400'],
            'diastole' => ['nullable', 'numeric', 'min:0', 'max:300'],
            'blood_pressure' => ['nullable', 'string', 'max:30', 'regex:/^\s*\d{1,3}(\.\d+)?\s*(\/\s*\d{1,3}(\.\d+)?\s*)?$/'],
            'heart_rate' => ['nullable', 'numeric', 'min:0', 'max:300'],
            'respiratory_rate' => ['nullable', 'numeric', 'min:0', 'max:120'],
            'temperature' => ['nullable', 'numeric', 'min:0', 'max:45'],
            'spo2' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'weight' => ['nullable', 'numeric', 'min:0', 'max:500'],
            'height' => ['nullable', 'numeric', 'min:0', 'max:300'],
            'waist_circumference' => ['nullable', 'numeric', 'min:0', 'max:300'],
            'gcs' => ['nullable', 'string', 'max:100'],
            'blood_type' => ['nullable', 'string', Rule::in(['-', 'A', 'B', 'AB', 'O'])],
            'complaint' => ['nullable', 'string', 'max:2000'],
            'findings' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /** @return array<string, mixed> */
    public function toColumns(): array
    {
        $validated = $this->validated();

        $systole = array_key_exists('systole', $validated) && $validated['systole'] !== null
            ? (float) $validated['systole']
            : null;
        $diastole = array_key_exists('diastole', $validated) && $validated['diastole'] !== null
            ? (float) $validated['diastole']
            : null;

        if (($systole === null || $diastole === null) && ! empty($validated['blood_pressure'])) {
            $parts = explode('/', (string) $validated['blood_pressure']);
            if (count($parts) === 2) {
                $systole ??= (float) trim($parts[0]);
                $diastole ??= (float) trim($parts[1]);
            }
        }

        $gcs = null;
        if (array_key_exists('gcs', $validated)) {
            $rawGcs = trim((string) ($validated['gcs'] ?? ''));
            if ($rawGcs !== '') {
                if (is_numeric($rawGcs)) {
                    $gcs = (float) $rawGcs;
                } elseif (preg_match_all('/[EVM]\s*(\d+)/i', $rawGcs, $matches) > 0) {
                    $gcs = (float) array_sum(array_map('intval', $matches[1]));
                }
            }
        }

        return [
            'has_systole' => array_key_exists('systole', $validated) || array_key_exists('blood_pressure', $validated),
            'has_diastole' => array_key_exists('diastole', $validated) || array_key_exists('blood_pressure', $validated),
            'sistole' => $systole,
            'diastole' => $diastole,
            'nilai_tensi' => $validated['blood_pressure'] ?? null,
            'nadi' => array_key_exists('heart_rate', $validated) ? (float) ($validated['heart_rate'] ?? 0) : null,
            'pernafasan' => array_key_exists('respiratory_rate', $validated) ? (float) ($validated['respiratory_rate'] ?? 0) : null,
            'suhu' => array_key_exists('temperature', $validated) ? (float) ($validated['temperature'] ?? 0) : null,
            'spo2' => array_key_exists('spo2', $validated) ? (float) ($validated['spo2'] ?? 0) : null,
            'berat_badan' => array_key_exists('weight', $validated) ? (float) ($validated['weight'] ?? 0) : null,
            'tinggi_badan' => array_key_exists('height', $validated) ? (float) ($validated['height'] ?? 0) : null,
            'has_waist' => array_key_exists('waist_circumference', $validated),
            'lingkar_pinggang' => array_key_exists('waist_circumference', $validated) && $validated['waist_circumference'] !== null
                ? (float) $validated['waist_circumference']
                : null,
            'has_gcs' => array_key_exists('gcs', $validated),
            'skor_gcs' => $gcs,
            'gol_darah' => $validated['blood_type'] ?? null,
            'keluhan' => $validated['complaint'] ?? null,
            'temuan' => $validated['findings'] ?? null,
        ];
    }
}
