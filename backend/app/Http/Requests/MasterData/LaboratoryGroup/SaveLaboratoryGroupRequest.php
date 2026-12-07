<?php

namespace App\Http\Requests\MasterData\LaboratoryGroup;

use App\Models\MasterData\LaboratoryCategory;
use App\Models\MasterData\LaboratoryItem;
use App\Rules\SimrsRule;
use Illuminate\Foundation\Http\FormRequest;

final class SaveLaboratoryGroupRequest extends FormRequest
{
    public const MAX_FLOAT_AMOUNT = 16777216;

    protected function prepareForValidation(): void
    {
        $merge = [];

        foreach (['name', 'description', 'loinc_code', 'loinc_url', 'snomed_code', 'snomed_url'] as $key) {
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

        if (! $this->exists('laboratory_item_ids') && $this->exists('laboratory_item_id')) {
            $singleId = $this->input('laboratory_item_id');
            if ($singleId !== null && $singleId !== '') {
                $merge['laboratory_item_ids'] = [is_numeric($singleId) ? (int) $singleId : $singleId];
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
            'name' => ['bail', ...$required, 'string', 'max:50'],
            'laboratory_category_id' => ['bail', ...$required, 'integer', 'min:1', SimrsRule::exists(LaboratoryCategory::class)],
            'laboratory_item_id' => ['bail', 'nullable', 'integer', 'min:1'],
            'laboratory_item_ids' => ['bail', ...$required, 'array', 'min:1'],
            'laboratory_item_ids.*' => ['bail', 'required', 'integer', 'min:1', 'distinct', SimrsRule::exists(LaboratoryItem::class)],
            'description' => ['bail', 'nullable', 'string', 'max:65535'],
            'price' => ['bail', 'nullable', 'numeric', 'min:0', 'max:'.self::MAX_FLOAT_AMOUNT],
            'discount' => ['bail', 'nullable', 'numeric', 'min:0', 'max:'.self::MAX_FLOAT_AMOUNT],
            'harga_jaspel' => ['bail', 'nullable', 'numeric', 'min:0', 'max:'.self::MAX_FLOAT_AMOUNT],
            'is_active' => ['sometimes', 'boolean'],
            'loinc_code' => ['bail', 'nullable', 'string', 'max:255'],
            'loinc_url' => ['bail', 'nullable', 'string', 'max:2048', 'url:http,https'],
            'snomed_code' => ['bail', 'nullable', 'string', 'max:255'],
            'snomed_url' => ['bail', 'nullable', 'string', 'max:2048', 'url:http,https'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama grup lab wajib diisi.',
            'name.max' => 'Nama grup lab maksimal 50 karakter.',
            'laboratory_category_id.required' => 'Kategori lab wajib dipilih.',
            'laboratory_category_id.exists' => 'Kategori lab yang dipilih tidak ditemukan.',
            'laboratory_item_ids.required' => 'Item lab wajib dipilih.',
            'laboratory_item_ids.min' => 'Item lab wajib dipilih.',
            'laboratory_item_ids.*.exists' => 'Item lab yang dipilih tidak ditemukan.',
            'laboratory_item_ids.*.distinct' => 'Item lab tidak boleh duplikat.',
            'price.numeric' => 'Harga harus berupa angka.',
            'price.min' => 'Harga tidak boleh bernilai negatif.',
            'price.max' => 'Harga maksimal 16.777.216.',
            'discount.numeric' => 'Diskon harus berupa angka.',
            'discount.min' => 'Diskon tidak boleh bernilai negatif.',
            'discount.max' => 'Diskon maksimal 16.777.216.',
            'harga_jaspel.numeric' => 'Harga jaspel harus berupa angka.',
            'harga_jaspel.min' => 'Harga jaspel tidak boleh bernilai negatif.',
            'harga_jaspel.max' => 'Harga jaspel maksimal 16.777.216.',
            'is_active.boolean' => 'Status grup lab harus bernilai boolean.',
            'loinc_code.max' => 'LOINC Code maksimal 255 karakter.',
            'loinc_url.max' => 'LOINC URL maksimal 2048 karakter.',
            'loinc_url.url' => 'Format URL LOINC tidak valid.',
            'snomed_code.max' => 'SNOMED Code maksimal 255 karakter.',
            'snomed_url.max' => 'SNOMED URL maksimal 2048 karakter.',
            'snomed_url.url' => 'Format URL SNOMED tidak valid.',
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

        if (array_key_exists('laboratory_category_id', $validated)) {
            $columns['id_kategori_lab'] = (int) $validated['laboratory_category_id'];
        }

        if (array_key_exists('description', $validated)) {
            $columns['deskripsi'] = $validated['description'];
        }

        if (array_key_exists('price', $validated)) {
            $columns['harga'] = $validated['price'] !== null ? (float) $validated['price'] : null;
        }

        if (array_key_exists('discount', $validated)) {
            $columns['diskon'] = $validated['discount'] !== null ? (float) $validated['discount'] : null;
        }

        if (array_key_exists('harga_jaspel', $validated)) {
            $columns['harga_jaspel'] = $validated['harga_jaspel'] !== null ? (float) $validated['harga_jaspel'] : null;
        }

        if (array_key_exists('is_active', $validated)) {
            $columns['status'] = $this->boolean('is_active') ? '1' : '0';
        }

        foreach (['loinc_code', 'loinc_url', 'snomed_code', 'snomed_url'] as $field) {
            if (array_key_exists($field, $validated)) {
                $columns[$field] = $validated[$field];
            }
        }

        return $columns;
    }

    /** @return array<int, int>|null */
    public function toItemIds(): ?array
    {
        $validated = $this->validated();
        if (! array_key_exists('laboratory_item_ids', $validated)) {
            return null;
        }

        return array_values(array_map('intval', $validated['laboratory_item_ids']));
    }
}
