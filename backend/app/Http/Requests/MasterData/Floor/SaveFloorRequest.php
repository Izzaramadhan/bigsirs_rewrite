<?php

namespace App\Http\Requests\MasterData\Floor;

use App\Enums\ActiveFlag;
use App\Models\MasterData\Building;
use App\Models\MasterData\Floor;
use App\Rules\SimrsRule;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

final class SaveFloorRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $merge = [];

        foreach (['name', 'description'] as $key) {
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
        $floor = $this->route('floor');

        $buildingRules = ['bail', ...$required, 'integer', 'min:1'];
        if (! $floor instanceof Floor || (int) $this->input('building_id') !== (int) $floor->id_gedung) {
            $buildingRules[] = SimrsRule::exists(Building::class)->where('status', ActiveFlag::Active->value);
        }

        return [
            'building_id' => $buildingRules,
            'name' => ['bail', ...$required, 'string', 'max:100', $this->latin1()],
            'description' => ['bail', 'nullable', 'string', 'max:65535', $this->latin1()],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'building_id.required' => 'Nama gedung wajib dipilih.',
            'building_id.exists' => 'Gedung yang dipilih tidak aktif atau tidak ditemukan.',
            'name.required' => 'Nama lantai wajib diisi.',
            'name.max' => 'Nama lantai maksimal 100 karakter.',
            'description.max' => 'Deskripsi lantai maksimal 65535 karakter.',
            'is_active.boolean' => 'Status lantai harus bernilai boolean.',
        ];
    }

    /** @return array<string, mixed> */
    public function toColumns(): array
    {
        $validated = $this->validated();
        $columns = [];

        if (array_key_exists('building_id', $validated)) {
            $columns['id_gedung'] = (int) $validated['building_id'];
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
