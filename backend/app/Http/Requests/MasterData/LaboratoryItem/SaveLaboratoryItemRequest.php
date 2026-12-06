<?php

namespace App\Http\Requests\MasterData\LaboratoryItem;

use Closure;
use Illuminate\Foundation\Http\FormRequest;

final class SaveLaboratoryItemRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $merge = [];

        foreach (['name', 'reference_value', 'unit', 'lionic_code', 'lionic_name', 'lionic_link'] as $key) {
            if (! $this->exists($key)) {
                continue;
            }

            $value = $this->input($key);
            if (is_string($value)) {
                $trimmed = trim($value);
                $merge[$key] = $trimmed === '' ? null : $trimmed;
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
            'name' => ['bail', ...$required, 'string', 'max:255'],
            'reference_value' => ['bail', 'nullable', 'string', 'max:255', $this->utf8Bmp()],
            'unit' => ['bail', 'nullable', 'string', 'max:255'],
            'is_active' => ['sometimes', 'boolean'],
            'lionic_code' => ['bail', 'nullable', 'string', 'max:10'],
            'lionic_name' => ['bail', 'nullable', 'string', 'max:255'],
            'lionic_link' => ['bail', 'nullable', 'string', 'max:2048', 'url:http,https'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama item lab wajib diisi.',
            'name.max' => 'Nama item lab maksimal 255 karakter.',
            'reference_value.max' => 'Standar normal maksimal 255 karakter.',
            'unit.max' => 'Satuan maksimal 255 karakter.',
            'is_active.boolean' => 'Status item lab harus bernilai boolean.',
            'lionic_code.max' => 'Kode LOINC maksimal 10 karakter.',
            'lionic_name.max' => 'Nama LOINC maksimal 255 karakter.',
            'lionic_link.max' => 'Tautan LOINC maksimal 2048 karakter.',
            'lionic_link.url' => 'Format tautan LOINC tidak valid.',
        ];
    }

    /** @return array<string, mixed> */
    public function toColumns(): array
    {
        $validated = $this->validated();
        $columns = [];

        if (array_key_exists('name', $validated)) {
            $columns['nama'] = (string) $validated['name'];
        }

        if (array_key_exists('reference_value', $validated)) {
            $columns['standar_normal'] = $validated['reference_value'];
        }

        if (array_key_exists('unit', $validated)) {
            $columns['satuan'] = $validated['unit'];
        }

        if (array_key_exists('is_active', $validated)) {
            $columns['status'] = $this->boolean('is_active') ? '1' : '0';
        }

        if (array_key_exists('lionic_code', $validated)) {
            $columns['lionic_code'] = $validated['lionic_code'];
        }

        if (array_key_exists('lionic_name', $validated)) {
            $columns['lionic_name'] = $validated['lionic_name'];
        }

        if (array_key_exists('lionic_link', $validated)) {
            $columns['lionic_link'] = $validated['lionic_link'];
        }

        return $columns;
    }

    private function utf8Bmp(): Closure
    {
        return static function (string $attribute, mixed $value, Closure $fail): void {
            if (! is_string($value)) {
                return;
            }

            if (preg_match('/[\x{10000}-\x{10FFFF}]/u', $value) === 1) {
                $fail('Kolom :attribute berisi karakter yang tidak didukung skema SIMRS.');
            }
        };
    }
}
