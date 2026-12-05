<?php

namespace App\Http\Requests\MasterData\ActivityType;

use App\Models\MasterData\ActivityType;
use App\Rules\SimrsRule;
use Closure;
use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;

final class SaveActivityTypeRequest extends FormRequest
{
    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'name' => ['bail', 'required', 'string', 'max:100', $this->latin1()],
            'parent_id' => [
                'nullable',
                'integer',
                SimrsRule::exists(ActivityType::class, 'id')
                    ->where(static fn (Builder $query) => $query->where('status', 1)),
            ],
            'type' => ['bail', 'nullable', 'string', 'max:255', $this->latin1()],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama jenis kegiatan wajib diisi.',
            'name.max' => 'Nama jenis kegiatan maksimal 100 karakter.',
            'parent_id.integer' => 'Induk jenis kegiatan tidak valid.',
            'parent_id.exists' => 'Induk jenis kegiatan tidak ditemukan atau nonaktif.',
            'type.max' => 'Tipe jenis kegiatan maksimal 255 karakter.',
        ];
    }

    /** @return array{nama: string, parent_id: ?int, tipe?: ?string, status?: bool} */
    public function toColumns(): array
    {
        $validated = $this->validated();

        $columns = [
            'nama' => trim((string) $validated['name']),
            'parent_id' => $validated['parent_id'] !== null ? (int) $validated['parent_id'] : null,
        ];

        if (array_key_exists('type', $validated)) {
            $type = trim((string) ($validated['type'] ?? ''));
            $columns['tipe'] = $type === '' ? null : $type;
        }

        if ($this->has('is_active')) {
            $columns['status'] = $this->boolean('is_active');
        }

        return $columns;
    }

    protected function prepareForValidation(): void
    {
        if ($this->input('parent_id') === '' || $this->input('parent_id') === 'null') {
            $this->merge(['parent_id' => null]);
        }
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
