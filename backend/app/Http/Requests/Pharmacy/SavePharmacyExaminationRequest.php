<?php

namespace App\Http\Requests\Pharmacy;

use Illuminate\Foundation\Http\FormRequest;

final class SavePharmacyExaminationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'expected_version' => ['nullable', 'integer', 'min:1'],
            'idempotency_key' => ['nullable', 'string', 'max:100'],
            'doctor_id' => ['nullable', 'integer', 'min:1'],
            'pharmacist_id' => ['required', 'integer', 'min:1'],
            'assistant_pharmacist_id' => ['nullable', 'integer', 'min:1'],
            'items' => ['present', 'array'],
            'items.*.id' => ['nullable', 'integer', 'min:1'],
            'items.*.stock_log_id' => ['required', 'integer', 'min:1'],
            'items.*.unit_id' => ['nullable', 'integer', 'min:1'],
            'items.*.qty' => ['required', 'integer', 'min:0', 'max:100000'],
            'items.*.signa' => ['nullable', 'string', 'max:100'],
            'items.*.usage_rule' => ['nullable', 'string', 'max:255'],
            'items.*.notes' => ['nullable', 'string', 'max:1000'],
            'items.*.is_chronic' => ['sometimes', 'boolean'],
            'compounds' => ['present', 'array'],
            'compounds.*.id' => ['nullable', 'integer', 'min:1'],
            'compounds.*.name' => ['required', 'string', 'max:255'],
            'compounds.*.qty' => ['required', 'integer', 'min:0', 'max:100000'],
            'compounds.*.signa' => ['nullable', 'string', 'max:100'],
            'compounds.*.usage_rule' => ['nullable', 'string', 'max:255'],
            'compounds.*.notes' => ['nullable', 'string', 'max:1000'],
            'compounds.*.ingredients' => ['required', 'array', 'min:1'],
            'compounds.*.ingredients.*.id' => ['nullable', 'integer', 'min:1'],
            'compounds.*.ingredients.*.stock_log_id' => ['required', 'integer', 'min:1'],
            'compounds.*.ingredients.*.qty' => ['required', 'integer', 'min:0', 'max:100000'],
            'compounds.*.ingredients.*.notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'pharmacist_id.required' => 'Apoteker wajib dipilih.',
            'pharmacist_id.integer' => 'Pilihan Apoteker tidak valid.',
            'items.present' => 'Daftar obat satuan harus disertakan.',
            'items.*.stock_log_id.required' => 'Referensi stok obat wajib dipilih.',
            'items.*.qty.required' => 'Jumlah obat wajib diisi.',
            'items.*.qty.min' => 'Jumlah obat tidak boleh bernilai negatif.',
            'compounds.present' => 'Daftar racikan harus disertakan.',
            'compounds.*.name.required' => 'Nama racikan wajib diisi.',
            'compounds.*.qty.required' => 'Jumlah hasil racikan wajib diisi.',
            'compounds.*.qty.min' => 'Jumlah hasil racikan tidak boleh negatif.',
            'compounds.*.ingredients.required' => 'Racikan wajib memiliki minimal satu bahan obat.',
            'compounds.*.ingredients.min' => 'Racikan wajib memiliki minimal satu bahan obat.',
            'compounds.*.ingredients.*.stock_log_id.required' => 'Referensi stok bahan racikan wajib dipilih.',
            'compounds.*.ingredients.*.qty.required' => 'Jumlah bahan racikan wajib diisi.',
            'compounds.*.ingredients.*.qty.min' => 'Jumlah bahan racikan tidak boleh negatif.',
        ];
    }

    /**
     * Memetakan input secara eksplisit dan mengabaikan field harga/total dari klien
     * agar seluruh kalkulasi uang berasal dari server.
     *
     * @return array<string, mixed>
     */
    public function toExaminationPayload(): array
    {
        $validated = $this->validated();

        $items = [];
        foreach ((array) ($validated['items'] ?? []) as $item) {
            $items[] = [
                'id' => isset($item['id']) ? (int) $item['id'] : null,
                'stock_log_id' => (int) $item['stock_log_id'],
                'unit_id' => isset($item['unit_id']) ? (int) $item['unit_id'] : null,
                'qty' => (int) $item['qty'],
                'signa' => trim((string) ($item['signa'] ?? '')),
                'usage_rule' => trim((string) ($item['usage_rule'] ?? '')),
                'notes' => trim((string) ($item['notes'] ?? '')),
                'is_chronic' => ! empty($item['is_chronic']),
            ];
        }

        $compounds = [];
        foreach ((array) ($validated['compounds'] ?? []) as $compound) {
            $ingredients = [];
            foreach ((array) ($compound['ingredients'] ?? []) as $ing) {
                $ingredients[] = [
                    'id' => isset($ing['id']) ? (int) $ing['id'] : null,
                    'stock_log_id' => (int) $ing['stock_log_id'],
                    'qty' => (int) $ing['qty'],
                    'notes' => trim((string) ($ing['notes'] ?? '')),
                ];
            }

            $compounds[] = [
                'id' => isset($compound['id']) ? (int) $compound['id'] : null,
                'name' => trim((string) $compound['name']),
                'qty' => (int) $compound['qty'],
                'signa' => trim((string) ($compound['signa'] ?? '')),
                'usage_rule' => trim((string) ($compound['usage_rule'] ?? '')),
                'notes' => trim((string) ($compound['notes'] ?? '')),
                'ingredients' => $ingredients,
            ];
        }

        return [
            'expected_version' => isset($validated['expected_version']) ? (int) $validated['expected_version'] : null,
            'idempotency_key' => trim((string) ($validated['idempotency_key'] ?? '')),
            'doctor_id' => isset($validated['doctor_id']) ? (int) $validated['doctor_id'] : null,
            'pharmacist_id' => (int) $validated['pharmacist_id'],
            'assistant_pharmacist_id' => isset($validated['assistant_pharmacist_id'])
                ? (int) $validated['assistant_pharmacist_id']
                : null,
            'items' => $items,
            'compounds' => $compounds,
        ];
    }
}
