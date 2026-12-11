<?php

namespace App\Http\Requests\Examination;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class SaveVitalsRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $normalized = self::normalizeInput($this->all());
        if ($normalized !== []) {
            $this->merge($normalized);
        }
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public static function normalizeInput(array $input): array
    {
        $merge = [];

        if (($input['systole'] ?? null) === null && ($input['sistole'] ?? null) !== null) {
            $merge['systole'] = $input['sistole'];
        }
        if (($input['blood_pressure'] ?? null) === null && ($input['nilai_tensi'] ?? null) !== null) {
            $merge['blood_pressure'] = $input['nilai_tensi'];
        }
        if (($input['heart_rate'] ?? null) === null && (($input['nadi'] ?? null) !== null || ($input['detak_nadi'] ?? null) !== null)) {
            $merge['heart_rate'] = $input['nadi'] ?? $input['detak_nadi'];
        }
        if (($input['respiratory_rate'] ?? null) === null && (($input['pernafasan'] ?? null) !== null || ($input['pernapasan'] ?? null) !== null)) {
            $merge['respiratory_rate'] = $input['pernafasan'] ?? $input['pernapasan'];
        }
        if (($input['temperature'] ?? null) === null && (($input['suhu'] ?? null) !== null || ($input['suhu_tubuh'] ?? null) !== null)) {
            $merge['temperature'] = $input['suhu'] ?? $input['suhu_tubuh'];
        }
        if (($input['spo2'] ?? null) === null && ($input['saturasi_o2'] ?? null) !== null) {
            $merge['spo2'] = $input['saturasi_o2'];
        }
        if (($input['weight'] ?? null) === null && ($input['berat_badan'] ?? null) !== null) {
            $merge['weight'] = $input['berat_badan'];
        }
        if (($input['height'] ?? null) === null && ($input['tinggi_badan'] ?? null) !== null) {
            $merge['height'] = $input['tinggi_badan'];
        }
        if (($input['waist_circumference'] ?? null) === null && ($input['lingkar_pinggang'] ?? null) !== null) {
            $merge['waist_circumference'] = $input['lingkar_pinggang'];
        }
        if (($input['gcs'] ?? null) === null && ($input['skor_gcs'] ?? null) !== null) {
            $merge['gcs'] = $input['skor_gcs'];
        }
        if (($input['blood_type'] ?? null) === null && ($input['gol_darah'] ?? null) !== null) {
            $merge['blood_type'] = $input['gol_darah'];
        }

        if (isset($merge['blood_type']) || ($input['blood_type'] ?? null) !== null) {
            $rawBt = trim((string) ($merge['blood_type'] ?? $input['blood_type']));
            if ($rawBt === '- (Belum Tahu)') {
                $merge['blood_type'] = '-';
            } elseif ($rawBt === '') {
                $merge['blood_type'] = null;
            }
        }

        return $merge;
    }

    /** @return array<string, array<int, mixed>> */
    public static function sharedRules(): array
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

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return self::sharedRules();
    }

    /** @return array<string, mixed> */
    public function toColumns(): array
    {
        return self::mapValidatedToColumns($this->validated());
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    public static function mapValidatedToColumns(array $validated): array
    {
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
            'nadi' => array_key_exists('heart_rate', $validated) ? ($validated['heart_rate'] !== null ? (float) $validated['heart_rate'] : 0.0) : null,
            'pernafasan' => array_key_exists('respiratory_rate', $validated) ? ($validated['respiratory_rate'] !== null ? (float) $validated['respiratory_rate'] : 0.0) : null,
            'suhu' => array_key_exists('temperature', $validated) ? ($validated['temperature'] !== null ? (float) $validated['temperature'] : 0.0) : null,
            'spo2' => array_key_exists('spo2', $validated) ? ($validated['spo2'] !== null ? (float) $validated['spo2'] : 0.0) : null,
            'berat_badan' => array_key_exists('weight', $validated) ? ($validated['weight'] !== null ? (float) $validated['weight'] : 0.0) : null,
            'tinggi_badan' => array_key_exists('height', $validated) ? ($validated['height'] !== null ? (float) $validated['height'] : 0.0) : null,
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
