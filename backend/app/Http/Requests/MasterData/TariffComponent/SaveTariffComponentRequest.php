<?php

namespace App\Http\Requests\MasterData\TariffComponent;

use App\Enums\ActiveFlag;
use Illuminate\Foundation\Http\FormRequest;

final class SaveTariffComponentRequest extends FormRequest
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

    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        $required = $this->isMethod('patch') ? ['sometimes', 'required'] : ['required'];

        return [
            'code' => ['bail', 'nullable', 'string', 'max:50'],
            'name' => ['bail', ...$required, 'string', 'max:255'],
            'description' => ['bail', 'nullable', 'string', 'max:255'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'code.max' => 'Kode komponen maksimal 50 karakter.',
            'name.required' => 'Nama komponen tindakan wajib diisi.',
            'name.max' => 'Nama komponen maksimal 255 karakter.',
            'description.max' => 'Deskripsi komponen maksimal 255 karakter.',
            'is_active.boolean' => 'Status komponen harus bernilai boolean.',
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
            $columns['deskripsi'] = $validated['description'];
        }

        if (array_key_exists('is_active', $validated)) {
            $columns['status'] = $this->boolean('is_active') ? ActiveFlag::Active : ActiveFlag::Inactive;
        }

        return $columns;
    }
}
