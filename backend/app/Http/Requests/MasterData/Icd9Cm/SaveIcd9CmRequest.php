<?php

namespace App\Http\Requests\MasterData\Icd9Cm;

use App\Models\MasterData\Icd9Cm;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

final class SaveIcd9CmRequest extends FormRequest
{
    public const MAX_FLOAT_AMOUNT = 16777200;

    protected function prepareForValidation(): void
    {
        $merge = [];

        foreach (['code', 'name'] as $key) {
            if (! $this->exists($key) || ! is_string($this->input($key))) {
                continue;
            }

            $trimmed = trim(preg_replace('/\s+/', ' ', $this->input($key)) ?? '');
            $merge[$key] = $trimmed === '' ? null : $trimmed;
        }

        foreach (['inacbg_code', 'inacbg_name'] as $key) {
            if (! $this->exists($key) || ! is_string($this->input($key))) {
                continue;
            }

            $trimmed = trim($this->input($key));
            $merge[$key] = $trimmed === '' ? null : $trimmed;
        }

        foreach (['class_1_tariff', 'class_2_tariff', 'class_3_tariff', 'outpatient_tariff'] as $key) {
            if ($this->exists($key) && $this->input($key) === '') {
                $merge[$key] = null;
            }
        }

        if ($this->has('is_active')) {
            $bool = match ($this->input('is_active')) {
                true, 1, '1', 'true' => true,
                false, 0, '0', 'false' => false,
                default => null,
            };

            if ($bool !== null) {
                $merge['is_active'] = $bool;
            }
        }

        if ($merge !== []) {
            $this->merge($merge);
        }
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        $required = $this->isMethod('patch') ? ['sometimes', 'required'] : ['required'];

        return [
            'code' => ['bail', ...$required, 'string', 'max:255', self::latin1()],
            'name' => ['bail', ...$required, 'string', 'max:65535', self::latin1()],
            'inacbg_code' => ['bail', 'sometimes', 'nullable', 'string', 'max:100', self::latin1()],
            'inacbg_name' => ['bail', 'sometimes', 'nullable', 'string', 'max:65535', self::latin1()],
            'class_1_tariff' => ['bail', 'sometimes', 'nullable', 'numeric', 'min:0', $this->floatPrecision('tarif_kelas1', 'Tarif Kelas 1')],
            'class_2_tariff' => ['bail', 'sometimes', 'nullable', 'numeric', 'min:0', $this->floatPrecision('tarif_kelas2', 'Tarif Kelas 2')],
            'class_3_tariff' => ['bail', 'sometimes', 'nullable', 'numeric', 'min:0', $this->floatPrecision('tarif_kelas3', 'Tarif Kelas 3')],
            'outpatient_tariff' => ['bail', 'sometimes', 'nullable', 'numeric', 'min:0', $this->floatPrecision('tarif_rawat_jalan', 'Tarif rawat jalan')],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'code.required' => 'Kode ICD-9 wajib diisi.',
            'code.max' => 'Kode ICD-9 maksimal 255 karakter.',
            'name.required' => 'Nama ICD-9 wajib diisi.',
            'name.max' => 'Nama ICD-9 maksimal 65535 karakter.',
            'inacbg_code.max' => 'Kode INACBG maksimal 100 karakter.',
            'class_1_tariff.numeric' => 'Tarif Kelas 1 harus berupa angka.',
            'class_1_tariff.min' => 'Tarif Kelas 1 tidak boleh bernilai negatif.',
            'class_1_tariff.max' => 'Tarif Kelas 1 maksimal Rp16.777.200 sesuai batas kolom FLOAT SIMRS.',
            'class_2_tariff.numeric' => 'Tarif Kelas 2 harus berupa angka.',
            'class_2_tariff.min' => 'Tarif Kelas 2 tidak boleh bernilai negatif.',
            'class_2_tariff.max' => 'Tarif Kelas 2 maksimal Rp16.777.200 sesuai batas kolom FLOAT SIMRS.',
            'class_3_tariff.numeric' => 'Tarif Kelas 3 harus berupa angka.',
            'class_3_tariff.min' => 'Tarif Kelas 3 tidak boleh bernilai negatif.',
            'class_3_tariff.max' => 'Tarif Kelas 3 maksimal Rp16.777.200 sesuai batas kolom FLOAT SIMRS.',
            'outpatient_tariff.numeric' => 'Tarif rawat jalan harus berupa angka.',
            'outpatient_tariff.min' => 'Tarif rawat jalan tidak boleh bernilai negatif.',
            'outpatient_tariff.max' => 'Tarif rawat jalan maksimal Rp16.777.200 sesuai batas kolom FLOAT SIMRS.',
            'is_active.boolean' => 'Status ICD-9 harus bernilai boolean.',
        ];
    }

    /** @return array<string, mixed> */
    public function toColumns(): array
    {
        $validated = $this->validated();
        $columns = [];

        if (array_key_exists('code', $validated)) {
            $columns['kode'] = (string) $validated['code'];
        }

        if (array_key_exists('name', $validated)) {
            $columns['nama'] = (string) $validated['name'];
        }

        if (array_key_exists('inacbg_code', $validated)) {
            $columns['kode_inacbg'] = $validated['inacbg_code'];
        }

        if (array_key_exists('inacbg_name', $validated)) {
            $columns['deskripsi_inacbg'] = $validated['inacbg_name'];
        }

        if (array_key_exists('class_1_tariff', $validated)) {
            $columns['tarif_kelas1'] = $validated['class_1_tariff'] === null ? null : (float) $validated['class_1_tariff'];
        }

        if (array_key_exists('class_2_tariff', $validated)) {
            $columns['tarif_kelas2'] = $validated['class_2_tariff'] === null ? null : (float) $validated['class_2_tariff'];
        }

        if (array_key_exists('class_3_tariff', $validated)) {
            $columns['tarif_kelas3'] = $validated['class_3_tariff'] === null ? null : (float) $validated['class_3_tariff'];
        }

        if (array_key_exists('outpatient_tariff', $validated)) {
            $columns['tarif_rawat_jalan'] = $validated['outpatient_tariff'] === null ? null : (float) $validated['outpatient_tariff'];
        }

        if (array_key_exists('is_active', $validated)) {
            $columns['status'] = $this->boolean('is_active') ? 1 : 0;
        }

        return $columns;
    }

    public static function latin1(): Closure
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

    public function floatPrecision(string $column, string $label): Closure
    {
        $existing = $this->route('icd9_cm') ?? $this->route('icd9Cm');

        return static function (string $attribute, mixed $value, Closure $fail) use ($existing, $column, $label): void {
            if ($value === null || ! is_numeric($value)) {
                return;
            }

            $numeric = (float) $value;

            if ($existing instanceof Icd9Cm) {
                $stored = match ($column) {
                    'tarif_kelas1' => $existing->tarif_kelas1,
                    'tarif_kelas2' => $existing->tarif_kelas2,
                    'tarif_kelas3' => $existing->tarif_kelas3,
                    'tarif_rawat_jalan' => $existing->tarif_rawat_jalan,
                    default => null,
                };

                if ($stored !== null && abs($numeric - (float) $stored) <= max(1e-6, abs((float) $stored) * 1e-6)) {
                    return;
                }
            }

            if ($numeric > self::MAX_FLOAT_AMOUNT) {
                $fail("{$label} maksimal Rp16.777.200 sesuai batas kolom FLOAT SIMRS.");

                return;
            }

            $rounded = (float) sprintf('%.6G', $numeric);

            if (abs($rounded - $numeric) > 1e-6) {
                $fail('Nominal tarif maksimal 6 digit signifikan agar tersimpan presisi di kolom FLOAT SIMRS.');
            }
        };
    }
}
