<?php

namespace App\Http\Requests\MasterData\MedicinePackage;

use App\Actions\MasterData\MedicinePackage\SaveMedicinePackage;
use App\Enums\ActiveFlag;
use App\Models\MasterData\MedicinePackage;
use App\Models\MasterData\MedicinePackageItem;
use Closure;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

final class SaveMedicinePackageRequest extends FormRequest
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

        return [
            'name' => ['bail', ...$required, 'string', 'max:255', $this->utf8Bmp()],
            'price' => ['bail', ...$required, 'numeric', 'min:0', 'max:2147483647'],
            'quantity' => ['bail', 'nullable', 'integer', 'min:0', 'max:2147483647'],
            'description' => ['bail', 'nullable', 'string', 'max:45', $this->utf8Bmp()],
            'is_active' => ['sometimes', 'boolean'],
            'items' => ['bail', ...$required, 'array', 'min:1'],
            'items.*.id' => ['nullable', 'integer', 'min:1'],
            'items.*.medicine_id' => ['required', 'integer', 'min:1', 'distinct'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:2147483647'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0', 'max:2147483647'],
            'items.*.subtotal' => ['sometimes', 'nullable', 'numeric', 'min:0'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $price = $this->input('price');
            if (is_numeric($price) && round((float) $price) > 2147483647) {
                $validator->errors()->add('price', 'Harga paket melebihi batas maksimum kapasitas kolom.');
            }

            $items = $this->input('items');
            if (! is_array($items)) {
                return;
            }

            $existingPackage = $this->route('medicine_package') ?? $this->route('medicinePackage');
            /** @var EloquentCollection<int, MedicinePackageItem> $existingPivots */
            $existingPivots = $existingPackage instanceof MedicinePackage
                ? MedicinePackageItem::query()
                    ->where('id_ref_paket_obat', $existingPackage->id)
                    ->get()
                    ->keyBy('id')
                : new EloquentCollection;
            $existingByMedId = $existingPivots->keyBy('id_ref_obat');
            $claimedPivotIds = [];

            foreach ($items as $item) {
                if (is_array($item) && isset($item['id']) && is_numeric($item['id'])) {
                    $claimedPivotIds[] = (int) $item['id'];
                }
            }

            foreach ($items as $index => $item) {
                if (! is_array($item)) {
                    continue;
                }

                $quantity = $item['quantity'] ?? null;
                $unitPrice = $item['unit_price'] ?? null;
                if (! is_numeric($quantity) || ! is_numeric($unitPrice)) {
                    continue;
                }

                $qty = (int) $quantity;
                $pricePerUnit = (float) $unitPrice;
                if ($qty <= 0 || $pricePerUnit < 0) {
                    continue;
                }

                $medicineId = isset($item['medicine_id']) && is_numeric($item['medicine_id']) ? (int) $item['medicine_id'] : 0;
                $itemId = isset($item['id']) && is_numeric($item['id']) ? (int) $item['id'] : null;
                $target = $itemId !== null
                    ? $existingPivots->get($itemId)
                    : $existingByMedId->get($medicineId);

                if (
                    $target instanceof MedicinePackageItem
                    && ($itemId !== null || ! in_array($target->id, $claimedPivotIds, true))
                    && SaveMedicinePackage::unchangedSubtotal($target, $medicineId, $qty, $pricePerUnit) !== null
                ) {
                    if ($itemId === null) {
                        $claimedPivotIds[] = $target->id;
                    }

                    continue;
                }

                $computedSubtotal = round((float) $qty * $pricePerUnit);
                if (! is_finite($computedSubtotal) || $computedSubtotal > 2147483647) {
                    $validator->errors()->add(
                        "items.{$index}.subtotal",
                        'Subtotal item melebihi batas maksimum kapasitas kolom.'
                    );
                }
            }
        });
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama paket obat wajib diisi.',
            'name.max' => 'Nama paket obat maksimal 255 karakter.',
            'price.required' => 'Harga paket wajib diisi.',
            'price.numeric' => 'Harga paket harus berupa angka.',
            'price.min' => 'Harga paket tidak boleh negatif.',
            'quantity.integer' => 'Jumlah paket harus berupa bilangan bulat.',
            'quantity.min' => 'Jumlah paket tidak boleh negatif.',
            'description.max' => 'Deskripsi paket obat maksimal 45 karakter.',
            'is_active.boolean' => 'Status paket obat harus bernilai boolean.',
            'items.required' => 'Paket obat harus memiliki minimal satu item obat.',
            'items.min' => 'Paket obat harus memiliki minimal satu item obat.',
            'items.*.medicine_id.required' => 'Obat wajib dipilih.',
            'items.*.medicine_id.distinct' => 'Obat yang sama tidak boleh dipilih lebih dari sekali dalam satu paket.',
            'items.*.quantity.required' => 'Jumlah obat wajib diisi.',
            'items.*.quantity.min' => 'Jumlah obat harus lebih dari 0.',
            'items.*.unit_price.required' => 'Harga satuan obat belum tersedia atau wajib diisi.',
            'items.*.unit_price.min' => 'Harga satuan tidak boleh negatif.',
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

        if (array_key_exists('price', $validated)) {
            $columns['harga'] = (int) round((float) $validated['price']);
        }

        if (array_key_exists('quantity', $validated)) {
            $columns['jumlah'] = $validated['quantity'] !== null ? (int) $validated['quantity'] : null;
        }

        if (array_key_exists('description', $validated)) {
            $columns['deskripsi'] = $validated['description'];
        }

        if (array_key_exists('is_active', $validated)) {
            $columns['status'] = $this->boolean('is_active') ? ActiveFlag::Active : ActiveFlag::Inactive;
        }

        return $columns;
    }

    /** @return array<int, array{id: int|null, medicine_id: int, quantity: int, unit_price: float, subtotal: int}>|null */
    public function itemInputs(): ?array
    {
        $validated = $this->validated();
        if (! array_key_exists('items', $validated) || ! is_array($validated['items'])) {
            return null;
        }

        $items = [];
        foreach ($validated['items'] as $item) {
            $quantity = (int) $item['quantity'];
            $unitPrice = (float) $item['unit_price'];
            $subtotal = (int) round($quantity * $unitPrice);

            $items[] = [
                'id' => isset($item['id']) ? (int) $item['id'] : null,
                'medicine_id' => (int) $item['medicine_id'],
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
                'subtotal' => $subtotal,
            ];
        }

        return $items;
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
