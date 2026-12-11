<?php

namespace App\Http\Requests\Examination;

use App\Enums\ActiveFlag;
use App\Models\MasterData\Doctor;
use App\Models\MasterData\Medicine;
use App\Models\MasterData\MedicinePackage;
use App\Models\MasterData\Warehouse;
use App\Rules\SimrsRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

final class SavePrescriptionOrderRequest extends FormRequest
{
    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'doctor_id' => ['nullable', 'integer', 'min:1', SimrsRule::exists(Doctor::class)->where('status', '1')],
            'warehouse_id' => ['nullable', 'integer', 'min:1', SimrsRule::exists(Warehouse::class)->where('status', ActiveFlag::Active->value)],
            'notes' => ['nullable', 'string', 'max:2000'],
            'referral_detail' => ['nullable', 'string', 'max:2000'],
            'narrative' => ['nullable', 'string', 'max:2000'],
            'take_home' => ['nullable', 'boolean'],
            'idempotency_key' => ['nullable', 'string', 'max:100'],

            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.type' => ['nullable', 'string', Rule::in(['satuan', 'paket', 'racikan'])],
            'items.*.stock_log_id' => ['nullable', 'integer', 'min:1'],
            'items.*.medicine_id' => ['nullable', 'integer', 'min:1', SimrsRule::exists(Medicine::class)->where('status', '1')],
            'items.*.package_id' => ['nullable', 'integer', 'min:1', SimrsRule::exists(MedicinePackage::class)->where('status', ActiveFlag::Active->value)],
            'items.*.warehouse_id' => ['nullable', 'integer', 'min:1', SimrsRule::exists(Warehouse::class)->where('status', ActiveFlag::Active->value)],
            'items.*.qty' => ['nullable', 'integer', 'min:1', 'max:10000'],
            'items.*.signa' => ['nullable', 'string', 'max:100'],
            'items.*.usage_rule' => ['nullable', 'string', 'max:255'],
            'items.*.note' => ['nullable', 'string', 'max:1000'],
            'items.*.is_chronic' => ['nullable', 'boolean'],

            // Field khusus item racikan
            'items.*.name' => ['nullable', 'string', 'max:255'],
            'items.*.ingredients' => ['nullable', 'array', 'max:30'],
            'items.*.ingredients.*.stock_log_id' => ['nullable', 'integer', 'min:1'],
            'items.*.ingredients.*.medicine_id' => ['nullable', 'integer', 'min:1', SimrsRule::exists(Medicine::class)->where('status', '1')],
            'items.*.ingredients.*.warehouse_id' => ['nullable', 'integer', 'min:1', SimrsRule::exists(Warehouse::class)->where('status', ActiveFlag::Active->value)],
            'items.*.ingredients.*.qty' => ['required_with:items.*.ingredients', 'integer', 'min:1', 'max:10000'],
            'items.*.ingredients.*.note' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v): void {
            $items = $this->input('items');
            if (! is_array($items)) {
                return;
            }

            foreach ($items as $idx => $item) {
                if (! is_array($item)) {
                    continue;
                }
                $type = (string) ($item['type'] ?? (
                    ! empty($item['package_id']) ? 'paket' : (! empty($item['ingredients']) ? 'racikan' : 'satuan')
                ));

                if ($type === 'satuan' && empty($item['stock_log_id']) && empty($item['medicine_id'])) {
                    $v->errors()->add("items.{$idx}", 'Item obat satuan wajib memilih stok obat atau katalog obat.');
                }
                if ($type === 'paket' && empty($item['package_id'])) {
                    $v->errors()->add("items.{$idx}.package_id", 'Item paket obat wajib memilih paket obat yang valid.');
                }
                if ($type === 'racikan') {
                    if (trim((string) ($item['name'] ?? '')) === '') {
                        $v->errors()->add("items.{$idx}.name", 'Nama racikan wajib diisi.');
                    }
                    $ingredients = $item['ingredients'] ?? [];
                    if (! is_array($ingredients) || $ingredients === []) {
                        $v->errors()->add("items.{$idx}.ingredients", 'Racikan wajib memiliki minimal satu obat komposisi.');
                    } else {
                        foreach ($ingredients as $ingIdx => $ing) {
                            if (empty($ing['stock_log_id']) && empty($ing['medicine_id'])) {
                                $v->errors()->add("items.{$idx}.ingredients.{$ingIdx}", 'Komposisi racikan wajib memilih stok atau obat.');
                            }
                        }
                    }
                }
            }
        });
    }

    /** @return array<string, mixed> */
    public function toPayload(): array
    {
        $validated = $this->validated();
        $defaultWarehouseId = isset($validated['warehouse_id']) ? (int) $validated['warehouse_id'] : null;

        $items = [];
        foreach ($validated['items'] as $raw) {
            $type = (string) ($raw['type'] ?? (
                ! empty($raw['package_id']) ? 'paket' : (! empty($raw['ingredients']) ? 'racikan' : 'satuan')
            ));

            $ingredients = [];
            foreach ($raw['ingredients'] ?? [] as $ing) {
                $ingredients[] = [
                    'stock_log_id' => isset($ing['stock_log_id']) ? (int) $ing['stock_log_id'] : null,
                    'medicine_id' => isset($ing['medicine_id']) ? (int) $ing['medicine_id'] : null,
                    'warehouse_id' => isset($ing['warehouse_id']) ? (int) $ing['warehouse_id'] : $defaultWarehouseId,
                    'qty' => max(1, (int) ($ing['qty'] ?? 1)),
                    'note' => trim((string) ($ing['note'] ?? '')),
                ];
            }

            $items[] = [
                'type' => $type,
                'stock_log_id' => isset($raw['stock_log_id']) ? (int) $raw['stock_log_id'] : null,
                'medicine_id' => isset($raw['medicine_id']) ? (int) $raw['medicine_id'] : null,
                'package_id' => isset($raw['package_id']) ? (int) $raw['package_id'] : null,
                'warehouse_id' => isset($raw['warehouse_id']) ? (int) $raw['warehouse_id'] : $defaultWarehouseId,
                'qty' => max(1, (int) ($raw['qty'] ?? 1)),
                'signa' => trim((string) ($raw['signa'] ?? '')),
                'usage_rule' => trim((string) ($raw['usage_rule'] ?? '')),
                'note' => trim((string) ($raw['note'] ?? '')),
                'is_chronic' => (bool) ($raw['is_chronic'] ?? false),
                'name' => trim((string) ($raw['name'] ?? '')),
                'ingredients' => $ingredients,
            ];
        }

        return [
            'doctor_id' => isset($validated['doctor_id']) ? (int) $validated['doctor_id'] : null,
            'warehouse_id' => $defaultWarehouseId,
            'notes' => trim((string) ($validated['notes'] ?? '')),
            'referral_detail' => trim((string) ($validated['referral_detail'] ?? '')),
            'narrative' => trim((string) ($validated['narrative'] ?? '')),
            'take_home' => (bool) ($validated['take_home'] ?? false),
            'idempotency_key' => trim((string) ($validated['idempotency_key'] ?? '')),
            'items' => $items,
        ];
    }
}
