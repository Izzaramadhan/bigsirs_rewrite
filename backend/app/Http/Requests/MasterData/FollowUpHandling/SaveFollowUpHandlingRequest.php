<?php

namespace App\Http\Requests\MasterData\FollowUpHandling;

use Closure;
use Illuminate\Foundation\Http\FormRequest;

final class SaveFollowUpHandlingRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $merge = [];

        if ($this->exists('name') && is_string($this->input('name'))) {
            $trimmed = trim(preg_replace('/\s+/', ' ', $this->input('name')) ?? '');
            $merge['name'] = $trimmed === '' ? null : $trimmed;
        }

        if ($this->exists('inacbg_code') && $this->input('inacbg_code') === '') {
            $merge['inacbg_code'] = null;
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
            'name' => ['bail', ...$required, 'string', 'max:250', self::latin1()],
            'inacbg_code' => ['bail', 'sometimes', 'nullable', 'integer', 'min:0', 'max:2147483647'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama penanganan lanjutan wajib diisi.',
            'name.max' => 'Nama penanganan lanjutan maksimal 250 karakter.',
            'inacbg_code.integer' => 'Kode INACBG harus berupa bilangan bulat.',
            'inacbg_code.min' => 'Kode INACBG tidak boleh bernilai negatif.',
            'inacbg_code.max' => 'Kode INACBG melebihi batas integer SIMRS.',
            'is_active.boolean' => 'Status penanganan lanjutan harus bernilai boolean.',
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

        if (array_key_exists('inacbg_code', $validated)) {
            $columns['kode_inacbg'] = $validated['inacbg_code'] === null ? null : (int) $validated['inacbg_code'];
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
}
