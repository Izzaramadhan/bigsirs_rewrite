<?php

namespace App\Http\Requests\Logistics\Mutation;

use App\Enums\ActiveFlag;
use App\Models\MasterData\Medicine;
use App\Models\MasterData\Warehouse;
use App\Rules\SimrsRule;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

final class StoreStockMutationRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $merge = [];

        if ($this->exists('notes') && is_string($this->input('notes'))) {
            $trimmed = trim($this->input('notes'));
            $merge['notes'] = $trimmed === '' ? null : $trimmed;
        }

        if ($this->exists('mutation_date') && is_string($this->input('mutation_date'))) {
            $rawDate = trim($this->input('mutation_date'));
            if (preg_match('/^(\d{4}-\d{2}-\d{2})(?:[T\s].*)?$/', $rawDate, $matches) === 1) {
                $merge['mutation_date'] = $matches[1];
                $merge['mutation_datetime'] = str_replace('T', ' ', $rawDate);
            }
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

                $items[$index] = $item;
            }
            $merge['items'] = $items;
        }

        if (! $this->exists('idempotency_key')) {
            $headerKey = $this->header('Idempotency-Key') ?? $this->header('X-Idempotency-Key');
            if (is_string($headerKey) && trim($headerKey) !== '') {
                $merge['idempotency_key'] = trim($headerKey);
            }
        } elseif (is_string($this->input('idempotency_key'))) {
            $trimmedKey = trim($this->input('idempotency_key'));
            $merge['idempotency_key'] = $trimmedKey === '' ? null : $trimmedKey;
        }

        if ($merge !== []) {
            $this->merge($merge);
        }
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'idempotency_key' => ['bail', 'nullable', 'string', 'max:128'],
            'mutation_date' => ['bail', 'required', 'date_format:Y-m-d'],
            'source_warehouse_id' => ['bail', 'required', 'integer', SimrsRule::exists(Warehouse::class)->where('status', ActiveFlag::Active->value)],
            'target_warehouse_id' => ['bail', 'required', 'integer', 'different:source_warehouse_id', SimrsRule::exists(Warehouse::class)->where('status', ActiveFlag::Active->value)],
            'notes' => ['bail', 'nullable', 'string', 'max:255', $this->utf8Bmp()],
            'items' => ['bail', 'required', 'array', 'min:1', 'max:200'],
            'items.*.warehouse_stock_id' => ['bail', 'nullable', 'integer', 'min:1'],
            'items.*.medicine_id' => ['bail', 'required', 'integer', SimrsRule::exists(Medicine::class)->where('status', '1')],
            'items.*.quantity' => ['bail', 'required', 'integer', 'min:1', 'max:1000000'],
            'items.*.batch_number' => ['bail', 'nullable', 'string', 'max:50', $this->utf8Bmp()],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'mutation_date.required' => 'Tanggal mutasi wajib diisi.',
            'mutation_date.date_format' => 'Tanggal mutasi harus berformat YYYY-MM-DD.',
            'source_warehouse_id.required' => 'Gudang asal wajib dipilih.',
            'source_warehouse_id.exists' => 'Gudang asal tidak ditemukan atau sudah tidak aktif.',
            'target_warehouse_id.required' => 'Gudang tujuan wajib dipilih.',
            'target_warehouse_id.exists' => 'Gudang tujuan tidak ditemukan atau sudah tidak aktif.',
            'target_warehouse_id.different' => 'Gudang tujuan tidak boleh sama dengan gudang asal.',
            'notes.max' => 'Catatan mutasi maksimal 255 karakter.',
            'items.required' => 'Minimal satu item obat harus ditambahkan.',
            'items.min' => 'Minimal satu item obat harus ditambahkan.',
            'items.*.medicine_id.required' => 'Obat wajib dipilih.',
            'items.*.medicine_id.exists' => 'Obat tidak ditemukan atau sudah tidak aktif.',
            'items.*.quantity.required' => 'Kuantitas mutasi wajib diisi.',
            'items.*.quantity.integer' => 'Kuantitas mutasi harus berupa bilangan bulat.',
            'items.*.quantity.min' => 'Kuantitas mutasi minimal 1.',
            'items.*.batch_number.max' => 'Nomor batch maksimal 50 karakter.',
        ];
    }

    /**
     * @return array{
     *     id_gudang_asal: int,
     *     id_gudang_tujuan: int,
     *     tanggal: string,
     *     note: string,
     * }
     */
    public function toColumns(): array
    {
        $validated = $this->validated();

        return [
            'id_gudang_asal' => (int) $validated['source_warehouse_id'],
            'id_gudang_tujuan' => (int) $validated['target_warehouse_id'],
            'tanggal' => (string) $validated['mutation_date'],
            'note' => (string) ($validated['notes'] ?? ''),
        ];
    }

    /**
     * @return array<int, array{
     *     warehouse_stock_id: int|null,
     *     medicine_id: int,
     *     quantity: int,
     *     batch_number: string|null,
     * }>
     */
    public function itemInputs(): array
    {
        $validated = $this->validated();
        $items = [];

        foreach ($validated['items'] as $item) {
            $items[] = [
                'warehouse_stock_id' => isset($item['warehouse_stock_id']) ? (int) $item['warehouse_stock_id'] : null,
                'medicine_id' => (int) $item['medicine_id'],
                'quantity' => (int) $item['quantity'],
                'batch_number' => $item['batch_number'] ?? null,
            ];
        }

        return $items;
    }

    public function idempotencyKey(): ?string
    {
        $raw = $this->validated()['idempotency_key'] ?? null;

        return is_string($raw) && $raw !== '' ? $raw : null;
    }

    public function idempotencyFingerprint(): string
    {
        return hash('sha256', (string) json_encode([
            'columns' => $this->toColumns(),
            'items' => $this->itemInputs(),
        ]));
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
