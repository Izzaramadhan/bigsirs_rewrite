<?php

namespace App\Http\Requests\MasterData\LaboratoryCategory;

use App\Models\MasterData\LaboratoryCategory;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class SaveLaboratoryCategoryRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $merge = [];

        foreach (['name', 'description', 'type', 'loinc_code', 'loinc_url', 'snomed_code', 'snomed_url'] as $key) {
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
            'description' => ['bail', 'nullable', 'string', 'max:65535'],
            'type' => ['bail', 'nullable', 'string', Rule::in(LaboratoryCategory::TYPES)],
            'loinc_code' => ['bail', 'nullable', 'string', 'max:255'],
            'loinc_url' => ['bail', 'nullable', 'string', 'max:2048', 'url:http,https'],
            'snomed_code' => ['bail', 'nullable', 'string', 'max:255'],
            'snomed_url' => ['bail', 'nullable', 'string', 'max:2048', 'url:http,https'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama kategori lab wajib diisi.',
            'name.max' => 'Nama kategori lab maksimal 255 karakter.',
            'description.max' => 'Deskripsi kategori lab terlalu panjang.',
            'type.in' => 'Tipe kategori lab harus lab klinik atau lab gigi.',
            'loinc_code.max' => 'LOINC Code maksimal 255 karakter.',
            'loinc_url.max' => 'LOINC URL maksimal 2048 karakter.',
            'loinc_url.url' => 'Format LOINC URL tidak valid.',
            'snomed_code.max' => 'SNOMED Code maksimal 255 karakter.',
            'snomed_url.max' => 'SNOMED URL maksimal 2048 karakter.',
            'snomed_url.url' => 'Format SNOMED URL tidak valid.',
            'is_active.boolean' => 'Status kategori lab harus bernilai boolean.',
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

        if (array_key_exists('description', $validated)) {
            $columns['deskripsi'] = $validated['description'];
        }

        if (array_key_exists('type', $validated)) {
            $columns['tipe'] = $validated['type'];
        }

        if (array_key_exists('loinc_code', $validated)) {
            $columns['loinc_code'] = $validated['loinc_code'];
        }

        if (array_key_exists('loinc_url', $validated)) {
            $columns['loinc_url'] = $validated['loinc_url'];
        }

        if (array_key_exists('snomed_code', $validated)) {
            $columns['snomed_code'] = $validated['snomed_code'];
        }

        if (array_key_exists('snomed_url', $validated)) {
            $columns['snomed_url'] = $validated['snomed_url'];
        }

        if (array_key_exists('is_active', $validated)) {
            $columns['status'] = $this->boolean('is_active') ? '1' : '0';
        }

        return $columns;
    }
}
