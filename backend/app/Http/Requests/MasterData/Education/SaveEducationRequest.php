<?php

namespace App\Http\Requests\MasterData\Education;

use App\Enums\ActiveFlag;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

final class SaveEducationRequest extends FormRequest
{
    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'name' => ['bail', 'required', 'string', 'max:50', $this->latin1()],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama pendidikan wajib diisi.',
            'name.max' => 'Nama pendidikan maksimal 50 karakter.',
        ];
    }

    /** @return array{pendidikan: string, status?: ActiveFlag} */
    public function toColumns(): array
    {
        $columns = [
            'pendidikan' => trim((string) $this->validated('name')),
        ];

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
                $fail('Nama pendidikan berisi karakter yang tidak didukung skema SIMRS.');
            }
        };
    }
}
