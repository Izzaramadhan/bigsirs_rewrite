<?php

namespace App\Http\Requests\Pharmacy;

use Illuminate\Foundation\Http\FormRequest;

final class DispensePharmacyOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'staff_id' => ['required', 'integer', 'min:1'],
            'idempotency_key' => ['nullable', 'string', 'max:100'],
            'expected_version' => ['nullable', 'integer', 'min:1'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'staff_id.required' => 'Petugas wajib dipilih.',
            'staff_id.integer' => 'Pilihan petugas tidak valid.',
            'staff_id.min' => 'Pilihan petugas tidak valid.',
        ];
    }

    /**
     * Memetakan input secara eksplisit agar status, waktu, atau identitas audit tidak bisa dipalsukan klien.
     *
     * @return array{staff_id: int, idempotency_key: string, expected_version: int|null}
     */
    public function toDispensePayload(): array
    {
        $validated = $this->validated();

        return [
            'staff_id' => (int) $validated['staff_id'],
            'idempotency_key' => trim((string) ($validated['idempotency_key'] ?? '')),
            'expected_version' => isset($validated['expected_version'])
                ? (int) $validated['expected_version']
                : null,
        ];
    }
}
