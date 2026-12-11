<?php

namespace App\Http\Requests\Billing;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class StoreBillingChargeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'jenis' => ['required', 'string', Rule::in(['ADM', 'AMB', 'TDK'])],
            'procedure_id' => ['nullable', 'integer', 'min:1'],
            'code' => ['nullable', 'string', 'max:50'],
            'name' => ['required_without:procedure_id', 'nullable', 'string', 'max:255'],
            'price' => ['required_without:procedure_id', 'nullable', 'integer', 'min:0', 'max:16000000'],
            'qty' => ['required', 'integer', 'min:1', 'max:1000'],
            'discount' => ['nullable', 'integer', 'min:0'],
            'reason' => ['required', 'string', 'min:3', 'max:500'],
            'idempotency_key' => ['nullable', 'string', 'max:120'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'jenis.required' => 'Jenis komponen biaya wajib dipilih.',
            'jenis.in' => 'Jenis komponen biaya hanya boleh ADM, AMB, atau TDK.',
            'name.required_without' => 'Nama komponen biaya wajib diisi.',
            'price.required_without' => 'Tarif komponen biaya wajib diisi.',
            'price.max' => 'Tarif komponen per satuan maksimal Rp 16.000.000 agar presisi tersimpan akurat.',
            'reason.required' => 'Alasan penambahan komponen biaya wajib diisi.',
            'reason.min' => 'Alasan penambahan biaya minimal 3 karakter.',
        ];
    }

    /** @return array<string, mixed> */
    public function toPayload(): array
    {
        $validated = $this->validated();

        return [
            'jenis' => strtoupper((string) $validated['jenis']),
            'procedure_id' => isset($validated['procedure_id']) ? (int) $validated['procedure_id'] : null,
            'code' => (string) ($validated['code'] ?? ''),
            'name' => (string) ($validated['name'] ?? ''),
            'price' => isset($validated['price']) ? (int) $validated['price'] : 0,
            'qty' => (int) $validated['qty'],
            'discount' => isset($validated['discount']) ? (int) $validated['discount'] : 0,
            'reason' => trim((string) $validated['reason']),
            'idempotency_key' => $validated['idempotency_key'] ?? null,
        ];
    }
}
