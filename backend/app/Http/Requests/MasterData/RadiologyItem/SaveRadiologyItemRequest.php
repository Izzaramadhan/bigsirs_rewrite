<?php

namespace App\Http\Requests\MasterData\RadiologyItem;

use App\Models\MasterData\RadiologyItem;
use App\Models\MasterData\RadiologyItemGroup;
use App\Rules\SimrsRule;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

final class SaveRadiologyItemRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $merge = [];

        if ($this->exists('name')) {
            $value = $this->input('name');
            if (is_string($value)) {
                $trimmed = trim($value);
                $merge['name'] = $trimmed === '' ? null : $trimmed;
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
        $item = $this->route('radiology_item');

        $groupRules = ['bail', ...$required, 'integer', 'min:1'];
        if (! $item instanceof RadiologyItem || (int) $this->input('radiology_item_group_id') !== $item->id_kelompok_item_rad) {
            $groupRules[] = SimrsRule::exists(RadiologyItemGroup::class)->where('status', '1');
        }

        return [
            'name' => ['bail', ...$required, 'string', 'max:255', $this->latin1()],
            'radiology_item_group_id' => $groupRules,
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama item radiologi wajib diisi.',
            'name.max' => 'Nama item radiologi maksimal 255 karakter.',
            'radiology_item_group_id.required' => 'Kelompok item radiologi wajib dipilih.',
            'radiology_item_group_id.integer' => 'Kelompok item radiologi tidak valid.',
            'radiology_item_group_id.min' => 'Kelompok item radiologi tidak valid.',
            'radiology_item_group_id.exists' => 'Kelompok item radiologi yang dipilih tidak aktif atau tidak ditemukan.',
            'is_active.boolean' => 'Status item radiologi harus bernilai boolean.',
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

        if (array_key_exists('radiology_item_group_id', $validated)) {
            $columns['id_kelompok_item_rad'] = (int) $validated['radiology_item_group_id'];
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
