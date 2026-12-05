<?php

namespace App\Http\Requests\MasterData\ProcedureCategory;

use Closure;
use Illuminate\Foundation\Http\FormRequest;

final class SaveProcedureCategoryRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $merge = [];

        foreach (['code', 'name', 'description'] as $key) {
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
            'code' => ['bail', 'nullable', 'string', 'max:3', $this->latin1()],
            'name' => ['bail', ...$required, 'string', 'max:255', $this->latin1()],
            'description' => ['bail', 'nullable', 'string', 'max:65535', $this->latin1()],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'code.max' => 'Kode kategori tindakan maksimal 3 karakter.',
            'name.required' => 'Nama kategori tindakan wajib diisi.',
            'name.max' => 'Nama kategori tindakan maksimal 255 karakter.',
            'description.max' => 'Deskripsi kategori tindakan terlalu panjang.',
            'is_active.boolean' => 'Status kategori tindakan harus bernilai boolean.',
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
