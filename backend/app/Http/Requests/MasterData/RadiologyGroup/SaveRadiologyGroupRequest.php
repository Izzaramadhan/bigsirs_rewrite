<?php

namespace App\Http\Requests\MasterData\RadiologyGroup;

use App\Models\MasterData\ActivityType;
use App\Models\MasterData\RadiologyCategory;
use App\Models\MasterData\RadiologyItemGroup;
use App\Models\MasterData\RadiologyType;
use App\Rules\SimrsRule;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

final class SaveRadiologyGroupRequest extends FormRequest
{
    public const MAX_INT_AMOUNT = 2147483647;

    protected function prepareForValidation(): void
    {
        $merge = [];

        foreach (['name', 'description', 'loinc_code', 'loinc_url'] as $key) {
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
            'name' => ['bail', ...$required, 'string', 'max:255', $this->latin1()],
            'radiology_category_id' => ['bail', ...$required, 'integer', 'min:1', SimrsRule::exists(RadiologyCategory::class)],
            'radiology_type_id' => ['bail', ...$required, 'integer', 'min:1', SimrsRule::exists(RadiologyType::class)],
            'activity_type_id' => ['bail', ...$required, 'integer', 'min:1', SimrsRule::exists(ActivityType::class)],
            'radiology_item_group_ids' => ['bail', 'sometimes', 'nullable', 'array'],
            'radiology_item_group_ids.*' => ['bail', 'required', 'integer', 'min:1', 'distinct', SimrsRule::exists(RadiologyItemGroup::class)],
            'description' => ['bail', 'nullable', 'string', 'max:255', $this->latin1()],
            'price' => ['bail', 'sometimes', 'nullable', 'integer', 'min:0', 'max:'.self::MAX_INT_AMOUNT],
            'interpretation_price' => ['bail', 'sometimes', 'nullable', 'integer', 'min:0', 'max:'.self::MAX_INT_AMOUNT],
            'is_active' => ['sometimes', 'boolean'],
            'loinc_code' => ['bail', 'nullable', 'string', 'max:255', $this->latin1()],
            'loinc_url' => ['bail', 'nullable', 'string', 'max:2048', 'url:http,https', $this->latin1()],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama grup radiologi wajib diisi.',
            'name.max' => 'Nama grup radiologi maksimal 255 karakter.',
            'radiology_category_id.required' => 'Kategori radiologi wajib dipilih.',
            'radiology_category_id.exists' => 'Kategori radiologi yang dipilih tidak ditemukan.',
            'radiology_type_id.required' => 'Tipe radiologi wajib dipilih.',
            'radiology_type_id.exists' => 'Tipe radiologi yang dipilih tidak ditemukan.',
            'activity_type_id.required' => 'Jenis kegiatan wajib dipilih.',
            'activity_type_id.exists' => 'Jenis kegiatan yang dipilih tidak ditemukan.',
            'radiology_item_group_ids.*.exists' => 'Kelompok item radiologi yang dipilih tidak ditemukan.',
            'radiology_item_group_ids.*.distinct' => 'Kelompok item radiologi tidak boleh duplikat.',
            'description.max' => 'Deskripsi grup radiologi maksimal 255 karakter.',
            'price.required' => 'Harga wajib diisi.',
            'price.integer' => 'Harga harus berupa bilangan bulat.',
            'price.min' => 'Harga tidak boleh bernilai negatif.',
            'price.max' => 'Harga melebihi batas maksimum.',
            'interpretation_price.required' => 'Harga interpretasi wajib diisi.',
            'interpretation_price.integer' => 'Harga interpretasi harus berupa bilangan bulat.',
            'interpretation_price.min' => 'Harga interpretasi tidak boleh bernilai negatif.',
            'interpretation_price.max' => 'Harga interpretasi melebihi batas maksimum.',
            'is_active.boolean' => 'Status grup radiologi harus bernilai boolean.',
            'loinc_code.max' => 'LOINC Code maksimal 255 karakter.',
            'loinc_url.max' => 'LOINC URL maksimal 2048 karakter.',
            'loinc_url.url' => 'Format URL LOINC tidak valid.',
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

        if (array_key_exists('radiology_category_id', $validated)) {
            $columns['id_kategori_rad'] = (int) $validated['radiology_category_id'];
        }

        if (array_key_exists('radiology_type_id', $validated)) {
            $columns['id_tipe_rad'] = (int) $validated['radiology_type_id'];
        }

        if (array_key_exists('activity_type_id', $validated)) {
            $columns['id_ref_jenis_kegiatan'] = (int) $validated['activity_type_id'];
        }

        if (array_key_exists('description', $validated)) {
            $columns['deskripsi'] = $validated['description'];
        }

        if (array_key_exists('price', $validated)) {
            $columns['harga'] = $validated['price'] !== null ? (int) $validated['price'] : null;
        }

        if (array_key_exists('interpretation_price', $validated)) {
            $columns['harga_interpretasi'] = $validated['interpretation_price'] !== null ? (int) $validated['interpretation_price'] : null;
        }

        if (array_key_exists('is_active', $validated)) {
            $columns['status'] = $this->boolean('is_active') ? 1 : 0;
        }

        if (array_key_exists('loinc_code', $validated)) {
            $columns['loinc_code'] = $validated['loinc_code'];
        }

        if (array_key_exists('loinc_url', $validated)) {
            $columns['loinc_url'] = $validated['loinc_url'];
        }

        return $columns;
    }

    /** @return array<int, int>|null */
    public function toItemGroupIds(): ?array
    {
        if (! $this->exists('radiology_item_group_ids')) {
            return $this->route('radiology_group') === null ? [] : null;
        }

        $validated = $this->validated();
        $rawIds = $validated['radiology_item_group_ids'] ?? [];
        if (! is_array($rawIds)) {
            return [];
        }

        return array_values(array_map(static fn (mixed $id): int => (int) $id, $rawIds));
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
