<?php

namespace App\Http\Requests\MasterData\LetterType;

use App\Enums\ActiveFlag;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

final class SaveLetterTypeRequest extends FormRequest
{
    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'name' => ['bail', 'required', 'string', 'max:50', $this->latin1()],
            'description' => ['bail', 'nullable', 'string', 'max:255', $this->latin1()],
            'legacy_resource' => ['bail', 'nullable', 'string', 'max:255', $this->latin1()],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama surat wajib diisi.',
            'name.max' => 'Nama surat maksimal 50 karakter.',
            'description.max' => 'Deskripsi surat maksimal 255 karakter.',
            'legacy_resource.max' => 'Resource surat maksimal 255 karakter.',
        ];
    }

    /** @return array{nama: string, deskripsi?: ?string, resource?: ?string, status?: ActiveFlag} */
    public function toColumns(): array
    {
        $validated = $this->validated();

        $columns = [
            'nama' => trim((string) $validated['name']),
        ];

        if (array_key_exists('description', $validated)) {
            $description = trim((string) ($validated['description'] ?? ''));
            $columns['deskripsi'] = $description === '' ? null : $description;
        }

        if (array_key_exists('legacy_resource', $validated)) {
            $resource = trim((string) ($validated['legacy_resource'] ?? ''));
            $columns['resource'] = $resource === '' ? null : $resource;
        }

        if ($this->has('is_active')) {
            $columns['status'] = $this->boolean('is_active') ? ActiveFlag::Active : ActiveFlag::Inactive;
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
