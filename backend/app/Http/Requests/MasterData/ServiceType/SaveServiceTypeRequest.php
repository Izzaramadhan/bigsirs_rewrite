<?php

namespace App\Http\Requests\MasterData\ServiceType;

use App\Enums\ActiveFlag;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

final class SaveServiceTypeRequest extends FormRequest
{
    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'name' => ['bail', 'required', 'string', 'max:45', $this->utf8Bmp()],
            'type' => ['bail', 'nullable', 'string', 'max:10', $this->utf8Bmp()],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama jenis layanan wajib diisi.',
            'name.max' => 'Nama jenis layanan maksimal 45 karakter.',
            'type.max' => 'Tipe jenis layanan maksimal 10 karakter.',
        ];
    }

    /** @return array{nama: string, tipe?: ?string, status?: ActiveFlag} */
    public function toColumns(): array
    {
        $validated = $this->validated();

        $columns = [
            'nama' => trim((string) $validated['name']),
        ];

        if (array_key_exists('type', $validated)) {
            $type = trim((string) ($validated['type'] ?? ''));
            $columns['tipe'] = $type === '' ? null : $type;
        }

        if ($this->has('is_active')) {
            $columns['status'] = $this->boolean('is_active') ? ActiveFlag::Active : ActiveFlag::Inactive;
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
