<?php

namespace App\Http\Requests\Logistics\Invoice;

use App\Enums\ActiveFlag;
use App\Models\MasterData\Medicine;
use App\Models\MasterData\Supplier;
use App\Models\MasterData\Warehouse;
use App\Rules\SimrsRule;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Unique;
use Illuminate\Validation\Validator;

class StoreInvoiceRequest extends FormRequest
{
    protected function shouldClearDueDateOnPaidStatus(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $merge = [];

        if ($this->exists('invoice_number') && is_string($this->input('invoice_number'))) {
            $trimmed = trim($this->input('invoice_number'));
            $merge['invoice_number'] = $trimmed === '' ? null : $trimmed;
        }

        if ($this->exists('notes') && is_string($this->input('notes'))) {
            $trimmed = trim($this->input('notes'));
            $merge['notes'] = $trimmed === '' ? null : $trimmed;
        }

        if ($this->shouldClearDueDateOnPaidStatus() && $this->input('status') === 'Lunas') {
            $merge['due_date'] = null;
        }

        if ($this->exists('paid_at') && is_string($this->input('paid_at'))) {
            $trimmedPaidAt = trim($this->input('paid_at'));
            $merge['paid_at'] = $trimmedPaidAt === '' ? null : $trimmedPaidAt;
        }

        if ($this->has('items') && is_array($this->input('items'))) {
            $items = [];
            foreach ($this->input('items') as $index => $item) {
                if (! is_array($item)) {
                    $items[$index] = $item;

                    continue;
                }

                if (isset($item['batch_number']) && is_string($item['batch_number'])) {
                    $trimmedBatch = trim($item['batch_number']);
                    $item['batch_number'] = $trimmedBatch === '' ? null : $trimmedBatch;
                }

                if (array_key_exists('is_repack', $item)) {
                    $bool = match ($item['is_repack']) {
                        true, 1, '1', 'true' => true,
                        false, 0, '0', 'false' => false,
                        default => $item['is_repack'],
                    };
                    $item['is_repack'] = $bool;
                }

                $items[$index] = $item;
            }
            $merge['items'] = $items;
        }

        if ($merge !== []) {
            $this->merge($merge);
        }
    }

    protected function invoiceNumberUniqueRule(): Unique
    {
        return Rule::unique('lgs_faktur', 'nomor');
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        $isPaid = $this->input('status') === 'Lunas';
        $dueDateRules = ['bail', $isPaid ? 'nullable' : 'required', 'date_format:Y-m-d'];
        if (! $isPaid && $this->filled('invoice_date')) {
            $dueDateRules[] = 'after_or_equal:invoice_date';
        }

        $paidAtRules = ['bail', 'nullable', 'date_format:Y-m-d'];
        if ($isPaid && $this->filled('invoice_date')) {
            $paidAtRules[] = 'after_or_equal:invoice_date';
        }

        return [
            'invoice_number' => ['bail', 'required', 'string', 'max:50', $this->utf8Bmp(), $this->invoiceNumberUniqueRule()],
            'invoice_date' => ['bail', 'required', 'date_format:Y-m-d'],
            'status' => ['bail', 'required', 'string', Rule::in(['Lunas', 'Belum Lunas'])],
            'due_date' => $dueDateRules,
            'paid_at' => $paidAtRules,
            'supplier_id' => ['bail', 'required', 'integer', SimrsRule::exists(Supplier::class)->where('status', 1)],
            'warehouse_id' => ['bail', 'required', 'integer', SimrsRule::exists(Warehouse::class)->where('status', ActiveFlag::Active->value)],
            'tax_type' => ['bail', 'required', 'string', Rule::in(['non_tax', 'ppn_11'])],
            'notes' => ['bail', 'nullable', 'string', 'max:2000', $this->utf8Bmp()],
            'items' => ['bail', 'required', 'array', 'min:1', 'max:200'],
            'items.*.medicine_id' => ['bail', 'required', 'integer', SimrsRule::exists(Medicine::class)->where('status', '1')],
            'items.*.quantity' => ['bail', 'required', 'integer', 'min:1', 'max:1000000'],
            'items.*.price' => ['bail', 'required', 'numeric', 'min:0', 'max:9999999999'],
            'items.*.discount_type' => ['bail', 'required', 'string', Rule::in(['percentage', 'nominal'])],
            'items.*.discount' => ['bail', 'nullable', 'numeric', 'min:0'],
            'items.*.is_repack' => ['sometimes', 'boolean'],
            'items.*.margin' => ['bail', 'nullable', 'numeric', 'min:0', 'max:10'],
            'items.*.batch_number' => ['bail', 'required', 'string', 'max:50', $this->utf8Bmp()],
            'items.*.expired_date' => ['bail', 'required', 'date_format:Y-m-d'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $items = $this->input('items');
            if (! is_array($items)) {
                return;
            }

            foreach ($items as $index => $item) {
                if (! is_array($item)) {
                    continue;
                }

                $discountType = $item['discount_type'] ?? 'percentage';
                $discount = isset($item['discount']) && is_numeric($item['discount']) ? (float) $item['discount'] : 0.0;
                $quantity = isset($item['quantity']) && is_numeric($item['quantity']) ? (float) $item['quantity'] : 0.0;
                $price = isset($item['price']) && is_numeric($item['price']) ? round((float) $item['price'], 2) : 0.0;
                $gross = round($quantity * $price, 2);

                if (isset($item['price']) && is_numeric($item['price']) && ! self::hasAtMostFourDecimals($item['price'])) {
                    $validator->errors()->add("items.{$index}.price", 'Harga beli maksimal 4 angka di belakang koma.');
                }

                if (isset($item['discount']) && is_numeric($item['discount']) && ! self::hasAtMostFourDecimals($item['discount'])) {
                    $validator->errors()->add("items.{$index}.discount", 'Diskon maksimal 4 angka di belakang koma.');
                }

                if (isset($item['margin']) && is_numeric($item['margin']) && ! self::hasAtMostFourDecimals($item['margin'])) {
                    $validator->errors()->add("items.{$index}.margin", 'Margin maksimal 4 angka di belakang koma.');
                }

                if ($discountType === 'percentage' && $discount > 100.0) {
                    $validator->errors()->add("items.{$index}.discount", 'Diskon persentase maksimal 100%.');
                }

                if ($discountType === 'nominal' && $discount > $gross) {
                    $validator->errors()->add("items.{$index}.discount", 'Diskon nominal tidak boleh melebihi subtotal item.');
                }
            }
        });
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'invoice_number.required' => 'Nomor faktur wajib diisi.',
            'invoice_number.max' => 'Nomor faktur maksimal 50 karakter.',
            'invoice_number.unique' => 'Nomor faktur sudah pernah digunakan.',
            'invoice_date.required' => 'Tanggal faktur wajib diisi.',
            'invoice_date.date_format' => 'Tanggal faktur harus berformat YYYY-MM-DD.',
            'status.required' => 'Status pembayaran wajib dipilih.',
            'status.in' => 'Status pembayaran harus Lunas atau Belum Lunas.',
            'due_date.required' => 'Tanggal jatuh tempo wajib diisi saat status Belum Lunas.',
            'due_date.date_format' => 'Tanggal jatuh tempo harus berformat YYYY-MM-DD.',
            'due_date.after_or_equal' => 'Tanggal jatuh tempo tidak boleh lebih awal dari tanggal faktur.',
            'paid_at.date_format' => 'Tanggal pelunasan harus berformat YYYY-MM-DD.',
            'paid_at.after_or_equal' => 'Tanggal pelunasan tidak boleh lebih awal dari tanggal faktur.',
            'supplier_id.required' => 'Supplier wajib dipilih.',
            'supplier_id.exists' => 'Supplier tidak ditemukan atau sudah tidak aktif.',
            'warehouse_id.required' => 'Gudang penerima wajib dipilih.',
            'warehouse_id.exists' => 'Gudang penerima tidak ditemukan atau sudah tidak aktif.',
            'tax_type.required' => 'Jenis pajak wajib dipilih.',
            'tax_type.in' => 'Jenis pajak harus Non PPN atau PPN 11%.',
            'items.required' => 'Minimal harus ada 1 item obat dalam faktur.',
            'items.min' => 'Minimal harus ada 1 item obat dalam faktur.',
            'items.*.medicine_id.required' => 'Obat wajib dipilih pada setiap baris.',
            'items.*.medicine_id.exists' => 'Obat tidak ditemukan atau sudah tidak aktif.',
            'items.*.quantity.required' => 'Kuantitas wajib diisi.',
            'items.*.quantity.integer' => 'Kuantitas harus berupa bilangan bulat.',
            'items.*.quantity.min' => 'Kuantitas minimal 1.',
            'items.*.price.required' => 'Harga beli wajib diisi.',
            'items.*.price.numeric' => 'Harga beli harus berupa angka.',
            'items.*.price.min' => 'Harga beli tidak boleh negatif.',
            'items.*.batch_number.required' => 'Nomor batch wajib diisi.',
            'items.*.batch_number.max' => 'Nomor batch maksimal 50 karakter.',
            'items.*.expired_date.required' => 'Tanggal kedaluwarsa wajib diisi.',
            'items.*.expired_date.date_format' => 'Tanggal kedaluwarsa harus berformat YYYY-MM-DD.',
        ];
    }

    /**
     * @return array{
     *     nomor: string,
     *     id_supplier: int,
     *     warehouse_id: int,
     *     tanggal: string,
     *     jatuh_tempo: string|null,
     *     due_date_provided?: bool,
     *     tanggal_lunas?: string|null,
     *     lunas: int,
     *     tax_type: 'non_tax'|'ppn_11',
     *     keterangan: string|null,
     * }
     */
    public function toColumns(): array
    {
        $validated = $this->validated();
        $isPaid = ($validated['status'] ?? null) === 'Lunas';
        $dueDate = $validated['due_date'] ?? null;

        return [
            'nomor' => (string) $validated['invoice_number'],
            'id_supplier' => (int) $validated['supplier_id'],
            'warehouse_id' => (int) $validated['warehouse_id'],
            'tanggal' => (string) $validated['invoice_date'],
            'jatuh_tempo' => $this->shouldClearDueDateOnPaidStatus() && $isPaid
                ? null
                : ($dueDate !== null ? (string) $dueDate : null),
            'due_date_provided' => $this->exists('due_date'),
            'tanggal_lunas' => $isPaid && isset($validated['paid_at']) ? (string) $validated['paid_at'] : null,
            'lunas' => $isPaid ? 1 : 0,
            'tax_type' => $validated['tax_type'],
            'keterangan' => $validated['notes'] ?? null,
        ];
    }

    /**
     * @return array<int, array{
     *     medicine_id: int,
     *     quantity: int,
     *     price: float,
     *     discount_type: 'percentage'|'nominal',
     *     discount: float,
     *     is_repack: bool,
     *     margin: float,
     *     batch_number: string,
     *     expired_date: string,
     * }>
     */
    public function itemInputs(): array
    {
        $validated = $this->validated();
        $items = [];

        foreach ($validated['items'] as $item) {
            $items[] = [
                'medicine_id' => (int) $item['medicine_id'],
                'quantity' => (int) $item['quantity'],
                'price' => round((float) $item['price'], 2),
                'discount_type' => $item['discount_type'] === 'nominal' ? 'nominal' : 'percentage',
                'discount' => isset($item['discount']) ? (float) $item['discount'] : 0.0,
                'is_repack' => (bool) ($item['is_repack'] ?? false),
                'margin' => isset($item['margin']) ? (float) $item['margin'] : 0.0,
                'batch_number' => (string) $item['batch_number'],
                'expired_date' => (string) $item['expired_date'],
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

    private static function hasAtMostFourDecimals(mixed $rawValue): bool
    {
        if (! is_numeric($rawValue)) {
            return false;
        }

        $str = is_string($rawValue) ? trim($rawValue) : sprintf('%.15g', (float) $rawValue);
        if (preg_match('/^\d+(?:\.\d{1,4})?0*$/', $str) === 1) {
            return true;
        }

        $floatVal = (float) $rawValue;

        return abs($floatVal - round($floatVal, 4)) <= 1e-13;
    }
}
