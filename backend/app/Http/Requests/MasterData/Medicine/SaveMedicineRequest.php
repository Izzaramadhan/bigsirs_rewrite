<?php

namespace App\Http\Requests\MasterData\Medicine;

use App\Models\MasterData\GenericMedicine;
use App\Models\MasterData\Medicine;
use App\Models\MasterData\MedicineCategory;
use App\Models\MasterData\MedicineClassification;
use App\Models\MasterData\MedicineRoute;
use App\Models\MasterData\MedicineUnit;
use App\Rules\SimrsRule;
use Illuminate\Foundation\Http\FormRequest;

final class SaveMedicineRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $merge = [];

        foreach (['code', 'name', 'kfa_code', 'function', 'description'] as $key) {
            if (! $this->exists($key)) {
                continue;
            }

            $value = $this->input($key);
            if (is_string($value)) {
                $trimmed = trim($value);
                $merge[$key] = $trimmed === '' ? null : $trimmed;
            }
        }

        foreach ([
            'medicine_unit_id',
            'medicine_category_id',
            'medicine_classification_id',
            'medicine_route_id',
            'generic_medicine_id',
        ] as $key) {
            if ($this->exists($key) && $this->input($key) === '') {
                $merge[$key] = null;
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
        $medicine = $this->route('medicine');

        $unitRules = ['bail', 'nullable', 'integer', 'min:1'];
        if ($this->filled('medicine_unit_id') && (! $medicine instanceof Medicine || (int) $this->input('medicine_unit_id') !== $medicine->id_satuan_obat)) {
            $unitRules[] = SimrsRule::exists(MedicineUnit::class)->where('status', '1');
        }

        $categoryRules = ['bail', 'nullable', 'integer', 'min:1'];
        if ($this->filled('medicine_category_id') && (! $medicine instanceof Medicine || (int) $this->input('medicine_category_id') !== $medicine->id_kategori_obat)) {
            $categoryRules[] = SimrsRule::exists(MedicineCategory::class)->where('status', '1');
        }

        $classificationRules = ['bail', 'nullable', 'integer', 'min:1'];
        if ($this->filled('medicine_classification_id') && (! $medicine instanceof Medicine || (int) $this->input('medicine_classification_id') !== $medicine->id_golongan)) {
            $classificationRules[] = SimrsRule::exists(MedicineClassification::class)->where('status', 1);
        }

        $routeRules = ['bail', 'nullable', 'integer', 'min:1'];
        if ($this->filled('medicine_route_id') && (! $medicine instanceof Medicine || (int) $this->input('medicine_route_id') !== $medicine->id_obat_jalur_masuk)) {
            $routeRules[] = SimrsRule::exists(MedicineRoute::class)->where('status', 1);
        }

        $genericRules = ['bail', 'nullable', 'integer', 'min:1'];
        if ($this->filled('generic_medicine_id') && (! $medicine instanceof Medicine || (int) $this->input('generic_medicine_id') !== $medicine->id_generik)) {
            $genericRules[] = SimrsRule::exists(GenericMedicine::class)->where('status', 1);
        }

        return [
            'code' => ['bail', 'nullable', 'string', 'max:255'],
            'name' => ['bail', ...$required, 'string', 'max:255'],
            'kfa_code' => ['bail', 'nullable', 'string', 'max:255'],
            'function' => ['bail', 'nullable', 'string', 'max:255'],
            'medicine_unit_id' => $unitRules,
            'medicine_category_id' => $categoryRules,
            'medicine_classification_id' => $classificationRules,
            'medicine_route_id' => $routeRules,
            'generic_medicine_id' => $genericRules,
            'description' => ['bail', 'nullable', 'string', 'max:1000'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'code.max' => 'Kode obat maksimal 255 karakter.',
            'name.required' => 'Nama obat wajib diisi.',
            'name.max' => 'Nama obat maksimal 255 karakter.',
            'kfa_code.max' => 'Kode KFA maksimal 255 karakter.',
            'function.max' => 'Fungsi obat maksimal 255 karakter.',
            'description.max' => 'Deskripsi obat maksimal 1000 karakter.',
            'medicine_unit_id.exists' => 'Satuan obat yang dipilih tidak aktif atau tidak ditemukan.',
            'medicine_category_id.exists' => 'Kategori obat yang dipilih tidak aktif atau tidak ditemukan.',
            'medicine_classification_id.exists' => 'Golongan obat yang dipilih tidak aktif atau tidak ditemukan.',
            'medicine_route_id.exists' => 'Jalur masuk obat yang dipilih tidak aktif atau tidak ditemukan.',
            'generic_medicine_id.exists' => 'Generik obat yang dipilih tidak aktif atau tidak ditemukan.',
            'is_active.boolean' => 'Status obat harus bernilai boolean.',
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

        if (array_key_exists('kfa_code', $validated)) {
            $columns['kode_kfa'] = $validated['kfa_code'];
        }

        if (array_key_exists('function', $validated)) {
            $columns['fungsi'] = $validated['function'];
        }

        if (array_key_exists('medicine_unit_id', $validated)) {
            $columns['id_satuan_obat'] = $validated['medicine_unit_id'];
        }

        if (array_key_exists('medicine_category_id', $validated)) {
            $columns['id_kategori_obat'] = $validated['medicine_category_id'];
        }

        if (array_key_exists('medicine_classification_id', $validated)) {
            $columns['id_golongan'] = $validated['medicine_classification_id'];
        }

        if (array_key_exists('medicine_route_id', $validated)) {
            $columns['id_obat_jalur_masuk'] = $validated['medicine_route_id'];
        }

        if (array_key_exists('generic_medicine_id', $validated)) {
            $columns['id_generik'] = $validated['generic_medicine_id'];
        }

        if (array_key_exists('description', $validated)) {
            $columns['deskripsi'] = $validated['description'];
        }

        if (array_key_exists('is_active', $validated)) {
            $columns['status'] = $this->boolean('is_active') ? '1' : '0';
        }

        return $columns;
    }
}
