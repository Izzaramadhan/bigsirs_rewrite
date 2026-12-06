<?php

namespace App\Http\Requests\MasterData\MedicalProcedure;

use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

final class SaveMedicalProcedureRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $merge = [];

        if ($this->exists('code') && is_string($this->input('code'))) {
            $trimmed = trim($this->input('code'));
            $merge['code'] = $trimmed === '' ? null : $trimmed;
        }

        if ($this->exists('name') && is_string($this->input('name'))) {
            $trimmed = trim($this->input('name'));
            $merge['name'] = $trimmed === '' ? null : $trimmed;
        }

        if ($this->exists('unit') && is_string($this->input('unit'))) {
            $trimmed = trim($this->input('unit'));
            $merge['unit'] = $trimmed === '' ? null : $trimmed;
        }

        if ($this->exists('icd9_cm_id') && $this->input('icd9_cm_id') === '') {
            $merge['icd9_cm_id'] = null;
        }

        if ($this->has('is_visible')) {
            $bool = match ($this->input('is_visible')) {
                true, 1, '1', 'true' => true,
                false, 0, '0', 'false' => false,
                default => null,
            };

            if ($bool !== null) {
                $merge['is_visible'] = $bool;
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
            'code' => ['bail', 'nullable', 'string', 'max:255', $this->latin1()],
            'name' => ['bail', ...$required, 'string', 'max:255', $this->latin1()],
            'unit' => ['bail', 'nullable', 'string', 'max:255', $this->latin1()],
            'procedure_category_id' => ['bail', ...$required, 'integer', 'min:1'],
            'icd9_cm_id' => ['bail', 'nullable', 'integer', 'min:1'],
            'is_visible' => ['sometimes', 'boolean'],
            'polyclinics' => ['sometimes', 'nullable', 'array'],
            'polyclinics.*' => ['required', 'integer', 'min:1', 'max:32767', 'distinct'],
            'report_groups' => ['sometimes', 'nullable', 'array'],
            'report_groups.*' => ['required', 'integer', 'min:1', 'max:32767', 'distinct'],
            'tariffs' => ['bail', ...$required, 'array', 'min:1'],
            'tariffs.*.tariff_type_id' => ['required', 'integer', 'min:1', 'distinct'],
            'tariffs.*.components' => ['required', 'array', 'min:1'],
            'tariffs.*.components.*.id' => ['nullable', 'integer', 'min:1'],
            'tariffs.*.components.*.tariff_component_id' => ['required', 'integer', 'min:1'],
            'tariffs.*.components.*.amount' => ['required', 'integer', 'min:0', 'max:2147483647'],
        ];
    }

    /** @return array<int, Closure(Validator): void> */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $tariffs = $this->input('tariffs');
                if (! is_array($tariffs)) {
                    return;
                }

                foreach ($tariffs as $tIndex => $tariff) {
                    if (! is_array($tariff) || ! is_array($tariff['components'] ?? null)) {
                        continue;
                    }

                    $seenComponents = [];
                    foreach ($tariff['components'] as $cIndex => $component) {
                        if (! is_array($component) || ! array_key_exists('tariff_component_id', $component)) {
                            continue;
                        }

                        $componentId = (string) $component['tariff_component_id'];
                        if ($componentId === '') {
                            continue;
                        }

                        if (in_array($componentId, $seenComponents, true)) {
                            $validator->errors()->add(
                                "tariffs.{$tIndex}.components.{$cIndex}.tariff_component_id",
                                'Komponen tarif tidak boleh duplikat dalam satu jenis tarif.',
                            );

                            continue;
                        }

                        $seenComponents[] = $componentId;
                    }
                }
            },
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'code.max' => 'Kode tindakan maksimal 255 karakter.',
            'name.required' => 'Nama tindakan wajib diisi.',
            'name.max' => 'Nama tindakan maksimal 255 karakter.',
            'unit.max' => 'Satuan tindakan maksimal 255 karakter.',
            'procedure_category_id.required' => 'Kategori tindakan wajib dipilih.',
            'procedure_category_id.integer' => 'Kategori tindakan tidak valid.',
            'icd9_cm_id.integer' => 'Kode ICD-9-CM tidak valid.',
            'is_visible.boolean' => 'Status tampilan tindakan harus bernilai boolean.',
            'polyclinics.*.integer' => 'Poliklinik tidak valid.',
            'polyclinics.*.max' => 'ID poliklinik melebihi batas tipe data SIMRS.',
            'polyclinics.*.distinct' => 'Poliklinik tidak boleh duplikat.',
            'report_groups.*.integer' => 'Kelompok laporan tidak valid.',
            'report_groups.*.max' => 'ID kelompok laporan melebihi batas tipe data SIMRS.',
            'report_groups.*.distinct' => 'Kelompok laporan tidak boleh duplikat.',
            'tariffs.required' => 'Tindakan harus memiliki setidaknya satu jenis tarif.',
            'tariffs.min' => 'Tindakan harus memiliki setidaknya satu jenis tarif.',
            'tariffs.*.tariff_type_id.required' => 'Jenis tarif wajib dipilih.',
            'tariffs.*.tariff_type_id.distinct' => 'Jenis tarif tidak boleh duplikat dalam satu tindakan.',
            'tariffs.*.components.required' => 'Rincian komponen tarif wajib dilengkapi.',
            'tariffs.*.components.min' => 'Rincian komponen tarif wajib dilengkapi.',
            'tariffs.*.components.*.tariff_component_id.required' => 'Komponen tarif wajib dipilih.',
            'tariffs.*.components.*.tariff_component_id.distinct' => 'Komponen tarif tidak boleh duplikat dalam satu jenis tarif.',
            'tariffs.*.components.*.amount.required' => 'Nominal biaya komponen wajib diisi.',
            'tariffs.*.components.*.amount.integer' => 'Nominal biaya komponen harus berupa bilangan bulat.',
            'tariffs.*.components.*.amount.min' => 'Nominal biaya komponen minimal 0.',
            'tariffs.*.components.*.amount.max' => 'Nominal biaya komponen melebihi batas maksimum.',
        ];
    }

    /** @return array<string, mixed> */
    public function toColumns(): array
    {
        $validated = $this->validated();
        $columns = [];

        if (array_key_exists('code', $validated)) {
            $columns['kode'] = $validated['code'];
        }

        if (array_key_exists('name', $validated)) {
            $columns['nama'] = (string) $validated['name'];
        }

        if (array_key_exists('unit', $validated)) {
            $columns['satuan'] = $validated['unit'];
        }

        if (array_key_exists('procedure_category_id', $validated)) {
            $columns['id_kategori'] = (int) $validated['procedure_category_id'];
        }

        if (array_key_exists('is_visible', $validated)) {
            $columns['status'] = $this->boolean('is_visible') ? '1' : '0';
        }

        return $columns;
    }

    public function hasIcd9CmId(): bool
    {
        return array_key_exists('icd9_cm_id', $this->validated());
    }

    public function icd9CmId(): ?int
    {
        $value = $this->validated()['icd9_cm_id'] ?? null;

        return $value === null ? null : (int) $value;
    }

    /** @return array<int, int>|null */
    public function polyclinicIds(): ?array
    {
        $validated = $this->validated();
        if (! array_key_exists('polyclinics', $validated)) {
            return null;
        }

        $items = $validated['polyclinics'];

        return is_array($items) ? array_map('intval', $items) : [];
    }

    /** @return array<int, int>|null */
    public function reportGroupIds(): ?array
    {
        $validated = $this->validated();
        if (! array_key_exists('report_groups', $validated)) {
            return null;
        }

        $items = $validated['report_groups'];

        return is_array($items) ? array_map('intval', $items) : [];
    }

    /** @return array<int, array{tariff_type_id: int, components: array<int, array{id: int|null, tariff_component_id: int, amount: int}>}>|null */
    public function tariffInputs(): ?array
    {
        $validated = $this->validated();
        if (! array_key_exists('tariffs', $validated) || ! is_array($validated['tariffs'])) {
            return null;
        }

        $result = [];
        foreach ($validated['tariffs'] as $tariff) {
            $components = [];
            foreach ($tariff['components'] as $component) {
                $components[] = [
                    'id' => isset($component['id']) ? (int) $component['id'] : null,
                    'tariff_component_id' => (int) $component['tariff_component_id'],
                    'amount' => (int) $component['amount'],
                ];
            }

            $result[] = [
                'tariff_type_id' => (int) $tariff['tariff_type_id'],
                'components' => $components,
            ];
        }

        return $result;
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
