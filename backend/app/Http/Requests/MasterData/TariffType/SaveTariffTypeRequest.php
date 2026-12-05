<?php

namespace App\Http\Requests\MasterData\TariffType;

use Closure;
use Illuminate\Foundation\Http\FormRequest;

final class SaveTariffTypeRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $merge = [];

        if ($this->exists('name') && is_string($this->input('name'))) {
            $trimmed = trim($this->input('name'));
            $merge['name'] = $trimmed === '' ? null : $trimmed;
        }

        if ($this->exists('code') && is_string($this->input('code'))) {
            $trimmed = trim($this->input('code'));
            $merge['code'] = $trimmed === '' ? null : strtoupper($trimmed);
        }

        if ($this->exists('description') && is_string($this->input('description'))) {
            $trimmed = trim($this->input('description'));
            $merge['description'] = $trimmed === '' ? null : $trimmed;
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
            'code' => ['bail', 'nullable', 'string', 'max:10', $this->latin1()],
            'name' => ['bail', ...$required, 'string', 'max:255', $this->latin1()],
            'description' => ['bail', 'nullable', 'string', 'max:255', $this->latin1()],
            'is_active' => ['sometimes', 'boolean'],
            'components' => ['bail', ...$required, 'array', 'min:1'],
            'components.*.id' => ['nullable', 'integer', 'min:1'],
            'components.*.tariff_component_id' => ['required', 'integer', 'min:1', 'distinct'],
            'components.*.percentage' => ['required', 'numeric', 'min:0', 'max:100'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'code.max' => 'Kode jenis tarif maksimal 10 karakter.',
            'name.required' => 'Nama jenis tarif wajib diisi.',
            'name.max' => 'Nama jenis tarif maksimal 255 karakter.',
            'description.max' => 'Deskripsi jenis tarif maksimal 255 karakter.',
            'is_active.boolean' => 'Status jenis tarif harus bernilai boolean.',
            'components.required' => 'Minimal pilih satu komponen pembentuk tarif.',
            'components.min' => 'Minimal pilih satu komponen pembentuk tarif.',
            'components.*.tariff_component_id.required' => 'Komponen tarif wajib dipilih.',
            'components.*.tariff_component_id.distinct' => 'Komponen pembentuk tarif tidak boleh duplikat.',
            'components.*.percentage.required' => 'Persentase komponen wajib diisi.',
            'components.*.percentage.numeric' => 'Persentase komponen harus berupa angka.',
            'components.*.percentage.min' => 'Persentase komponen minimal 0%.',
            'components.*.percentage.max' => 'Persentase komponen maksimal 100%.',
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

        if (array_key_exists('description', $validated)) {
            $columns['deskripsi'] = (string) ($validated['description'] ?? '');
        }

        if (array_key_exists('is_active', $validated)) {
            $columns['status'] = $this->boolean('is_active') ? 1 : 0;
        }

        return $columns;
    }

    /** @return array<int, array{id: int|null, tariff_component_id: int, percentage: float}>|null */
    public function componentInputs(): ?array
    {
        $validated = $this->validated();
        if (! array_key_exists('components', $validated) || ! is_array($validated['components'])) {
            return null;
        }

        $items = [];
        foreach ($validated['components'] as $component) {
            $items[] = [
                'id' => isset($component['id']) ? (int) $component['id'] : null,
                'tariff_component_id' => (int) $component['tariff_component_id'],
                'percentage' => (float) $component['percentage'],
            ];
        }

        return $items;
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
