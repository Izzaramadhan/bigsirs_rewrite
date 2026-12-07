<?php

namespace App\Http\Requests\MasterData\RoomClass;

use App\Enums\ActiveFlag;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

final class SaveRoomClassRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $merge = [];

        if ($this->exists('name') && is_string($this->input('name'))) {
            $trimmed = trim(preg_replace('/\s+/', ' ', $this->input('name')) ?? '');
            $merge['name'] = $trimmed === '' ? null : $trimmed;
        }

        foreach (['code', 'description', 'aplicare_code', 'sirs_code'] as $key) {
            if (! $this->exists($key) || ! is_string($this->input($key))) {
                continue;
            }

            $trimmed = trim($this->input($key));
            $merge[$key] = $trimmed === '' ? null : $trimmed;
        }

        if ($this->exists('price') && $this->input('price') === '') {
            $merge['price'] = null;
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
            'name' => ['bail', ...$required, 'string', 'max:50', self::latin1()],
            'code' => ['bail', 'sometimes', 'nullable', 'string', 'max:10', self::latin1()],
            'price' => ['bail', 'sometimes', 'nullable', 'integer', 'min:0', 'max:9999999999'],
            'description' => ['bail', 'sometimes', 'nullable', 'string', 'max:50', self::latin1()],
            'aplicare_code' => ['bail', 'sometimes', 'nullable', 'string', 'max:5', self::latin1()],
            'sirs_code' => ['bail', 'sometimes', 'nullable', 'string', 'max:100', self::latin1()],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama kelas wajib diisi.',
            'name.max' => 'Nama kelas maksimal 50 karakter.',
            'code.max' => 'Kode kelas maksimal 10 karakter.',
            'price.integer' => 'Harga kelas harus berupa bilangan bulat.',
            'price.min' => 'Harga kelas tidak boleh bernilai negatif.',
            'price.max' => 'Harga kelas maksimal 10 digit.',
            'description.max' => 'Deskripsi kelas maksimal 50 karakter.',
            'aplicare_code.max' => 'Kode Aplicare maksimal 5 karakter.',
            'sirs_code.max' => 'Kode SIRS maksimal 100 karakter.',
            'is_active.boolean' => 'Status kelas harus bernilai boolean.',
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

        if (array_key_exists('code', $validated)) {
            $columns['kode'] = $validated['code'];
        }

        if (array_key_exists('price', $validated)) {
            $columns['harga'] = $validated['price'] === null ? null : (int) $validated['price'];
        }

        if (array_key_exists('description', $validated)) {
            $columns['deskripsi'] = $validated['description'];
        }

        if (array_key_exists('aplicare_code', $validated)) {
            $columns['kode_aplicares'] = $validated['aplicare_code'];
        }

        if (array_key_exists('sirs_code', $validated)) {
            $columns['kode_sirs'] = $validated['sirs_code'];
        }

        if (array_key_exists('is_active', $validated)) {
            $columns['status'] = $this->boolean('is_active') ? ActiveFlag::Active : ActiveFlag::Inactive;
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
