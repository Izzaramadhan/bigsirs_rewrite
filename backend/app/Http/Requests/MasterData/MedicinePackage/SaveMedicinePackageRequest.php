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
            'version' => ['sometimes', 'nullable', 'string', 'max:128'],
            'items' => ['bail', ...$required, 'array', 'min:1'],
            'items.*.id' => ['nullable', 'integer', 'min:1'],
            'items.*.medicine_id' => ['required', 'integer', 'min:1', 'distinct'],
            'items.*.quantity' => ['nullable', 'integer', 'min:0', 'max:2147483647'],
            'items.*.unit_price' => ['nullable', 'numeric', 'min:0', 'max:2147483647'],
            'items.*.subtotal' => ['sometimes', 'nullable', 'numeric', 'min:0'],
            'item_changes' => ['sometimes', 'array'],
            'item_changes.upsert' => ['sometimes', 'array'],
            'item_changes.upsert.*.id' => ['nullable', 'integer', 'min:1'],
            'item_changes.upsert.*.medicine_id' => ['required', 'integer', 'min:1', 'distinct'],
            'item_changes.upsert.*.quantity' => ['nullable', 'integer', 'min:0', 'max:2147483647'],
            'item_changes.upsert.*.unit_price' => ['nullable', 'numeric', 'min:0', 'max:2147483647'],
            'item_changes.upsert.*.subtotal' => ['sometimes', 'nullable', 'numeric', 'min:0'],
            'item_changes.upsert.*.expected_quantity' => ['sometimes', 'nullable', 'integer', 'min:0'],
            'item_changes.upsert.*.expected_subtotal' => ['sometimes', 'nullable', 'numeric', 'min:0'],
            'item_changes.remove_ids' => ['sometimes', 'array'],
            'item_changes.remove_ids.*' => ['integer', 'min:1', 'distinct'],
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
            $itemChanges = $this->input('item_changes');

            if (is_array($items) && is_array($itemChanges)) {
                $validator->errors()->add('item_changes', 'Gunakan items atau item_changes secara terpisah.');

                return;
            }

            if (! is_array($items) && ! is_array($itemChanges)) {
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

            if (is_array($items)) {
                $this->validateItemRows($validator, $items, 'items', $existingPivots, $existingByMedId);

                return;
            }

            $upserts = $itemChanges['upsert'] ?? [];
            $removeIds = $itemChanges['remove_ids'] ?? [];
            if ((! is_array($upserts) || $upserts === []) && (! is_array($removeIds) || $removeIds === [])) {
                $validator->errors()->add('item_changes', 'Perubahan item paket obat tidak boleh kosong.');

                return;
            }

            if (is_array($upserts) && $upserts !== []) {
                $this->validateItemRows($validator, $upserts, 'item_changes.upsert', $existingPivots, $existingByMedId);
            }
        });
    }

    /**
     * Validasi baris item paket obat pada `items` maupun `item_changes.upsert` tanpa menduplikasi aturan.
     *
     * @param  array<int|string, mixed>  $items
     * @param  EloquentCollection<int, MedicinePackageItem>  $existingPivots
     * @param  EloquentCollection<int, MedicinePackageItem>  $existingByMedId
     */
    private function validateItemRows(
        Validator $validator,
        array $items,
        string $prefix,
        EloquentCollection $existingPivots,
        EloquentCollection $existingByMedId,
    ): void {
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
            $subtotal = $item['subtotal'] ?? null;

            $qty = is_numeric($quantity) ? (int) $quantity : null;
            $pricePerUnit = is_numeric($unitPrice) ? (float) $unitPrice : null;
            $submittedSubtotal = is_numeric($subtotal) ? (int) round((float) $subtotal) : null;

            $medicineId = isset($item['medicine_id']) && is_numeric($item['medicine_id']) ? (int) $item['medicine_id'] : 0;
            $itemId = isset($item['id']) && is_numeric($item['id']) ? (int) $item['id'] : null;
            $target = $itemId !== null
                ? $existingPivots->get($itemId)
                : $existingByMedId->get($medicineId);

            if (
                $target instanceof MedicinePackageItem
                && ($itemId !== null || ! in_array($target->id, $claimedPivotIds, true))
                && SaveMedicinePackage::matchesUnchangedPivot($target, $medicineId, $qty, $pricePerUnit, $submittedSubtotal)
            ) {
                if ($itemId === null) {
                    $claimedPivotIds[] = $target->id;
                }

                continue;
            }

            if ($qty === null) {
                $validator->errors()->add("{$prefix}.{$index}.quantity", 'Jumlah obat wajib diisi.');
            } elseif ($qty <= 0) {
                $validator->errors()->add("{$prefix}.{$index}.quantity", 'Jumlah obat harus lebih dari 0.');
            }

            if ($pricePerUnit === null) {
                $validator->errors()->add("{$prefix}.{$index}.unit_price", 'Harga satuan obat belum tersedia atau wajib diisi.');
            } elseif ($pricePerUnit < 0) {
                $validator->errors()->add("{$prefix}.{$index}.unit_price", 'Harga satuan tidak boleh negatif.');
            }

            if ($qty !== null && $qty > 0 && $pricePerUnit !== null && $pricePerUnit >= 0) {
                $computedSubtotal = round((float) $qty * $pricePerUnit);
                if (! is_finite($computedSubtotal) || $computedSubtotal > 2147483647) {
                    $validator->errors()->add(
                        "{$prefix}.{$index}.subtotal",
                        'Subtotal item melebihi batas maksimum kapasitas kolom.'
                    );
                }
            }
        }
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

    public function expectedVersion(): ?string
    {
        $validated = $this->validated();

        return isset($validated['version']) && is_string($validated['version']) && $validated['version'] !== ''
            ? $validated['version']
            : null;
    }

    /**
     * @return array{upsert: array<int, array{id: int|null, medicine_id: int, quantity: int|null, unit_price: float|null, subtotal: int|null, has_expected_quantity: bool, expected_quantity: int|null, has_expected_subtotal: bool, expected_subtotal: int|null}>, remove_ids: array<int, int>}|null
     */
    public function itemChangesInput(): ?array
    {
        $validated = $this->validated();
        if (! array_key_exists('item_changes', $validated) || ! is_array($validated['item_changes'])) {
            return null;
        }

        $changes = $validated['item_changes'];
        $upserts = [];

        foreach (($changes['upsert'] ?? []) as $item) {
            $hasExpectedQty = array_key_exists('expected_quantity', $item);
            $hasExpectedSub = array_key_exists('expected_subtotal', $item);

            $upserts[] = [
                'id' => isset($item['id']) ? (int) $item['id'] : null,
                'medicine_id' => (int) $item['medicine_id'],
                'quantity' => isset($item['quantity']) && is_numeric($item['quantity']) ? (int) $item['quantity'] : null,
                'unit_price' => isset($item['unit_price']) && is_numeric($item['unit_price']) ? (float) $item['unit_price'] : null,
                'subtotal' => isset($item['subtotal']) && is_numeric($item['subtotal']) ? (int) round((float) $item['subtotal']) : null,
                'has_expected_quantity' => $hasExpectedQty,
                'expected_quantity' => $hasExpectedQty && is_numeric($item['expected_quantity']) ? (int) $item['expected_quantity'] : null,
                'has_expected_subtotal' => $hasExpectedSub,
                'expected_subtotal' => $hasExpectedSub && is_numeric($item['expected_subtotal']) ? (int) round((float) $item['expected_subtotal']) : null,
            ];
        }

        $removeIds = array_values(array_map(
            static fn (mixed $id): int => (int) $id,
            is_array($changes['remove_ids'] ?? null) ? $changes['remove_ids'] : []
        ));

        return [
            'upsert' => $upserts,
            'remove_ids' => $removeIds,
        ];
    }

    /** @return array<int, array{id: int|null, medicine_id: int, quantity: int|null, unit_price: float|null, subtotal: int|null}>|null */
    public function itemInputs(): ?array
    {
        $validated = $this->validated();
        if (! array_key_exists('items', $validated) || ! is_array($validated['items'])) {
            return null;
        }

        $items = [];
        foreach ($validated['items'] as $item) {
            $quantity = isset($item['quantity']) && is_numeric($item['quantity']) ? (int) $item['quantity'] : null;
            $unitPrice = isset($item['unit_price']) && is_numeric($item['unit_price']) ? (float) $item['unit_price'] : null;
            $subtotal = isset($item['subtotal']) && is_numeric($item['subtotal']) ? (int) round((float) $item['subtotal']) : null;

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
