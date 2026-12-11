<?php

namespace App\Http\Requests\Examination;

use App\Models\MasterData\Doctor;
use App\Models\MasterData\Employee;
use App\Models\MasterData\RadiologyGroup;
use App\Rules\SimrsRule;
use Illuminate\Foundation\Http\FormRequest;

final class SaveRadiologyOrderRequest extends FormRequest
{
    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'doctor_id' => ['nullable', 'integer', 'min:1', SimrsRule::exists(Doctor::class)->where('status', '1')],
            'rad_doctor_id' => ['nullable', 'integer', 'min:1', SimrsRule::exists(Doctor::class)->where('status', '1')],
            'radiographer_id' => ['nullable', 'integer', 'min:1', SimrsRule::exists(Employee::class)->where('status', '1')],
            'notes' => ['nullable', 'string', 'max:2000'],
            'referral_detail' => ['nullable', 'string', 'max:2000'],
            'idempotency_key' => ['nullable', 'string', 'max:100'],
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.group_id' => ['required', 'integer', 'min:1', SimrsRule::exists(RadiologyGroup::class)->where('status', 1)],
            'items.*.note' => ['nullable', 'string', 'max:500'],
        ];
    }

    /** @return array<string, mixed> */
    public function toPayload(): array
    {
        $validated = $this->validated();

        $items = [];
        foreach ($validated['items'] as $raw) {
            $items[] = [
                'group_id' => (int) $raw['group_id'],
                'note' => trim((string) ($raw['note'] ?? '')),
            ];
        }

        return [
            'doctor_id' => isset($validated['doctor_id']) ? (int) $validated['doctor_id'] : null,
            'rad_doctor_id' => isset($validated['rad_doctor_id']) ? (int) $validated['rad_doctor_id'] : null,
            'radiographer_id' => isset($validated['radiographer_id']) ? (int) $validated['radiographer_id'] : null,
            'notes' => trim((string) ($validated['notes'] ?? '')),
            'referral_detail' => trim((string) ($validated['referral_detail'] ?? '')),
            'idempotency_key' => trim((string) ($validated['idempotency_key'] ?? '')),
            'items' => $items,
        ];
    }
}
