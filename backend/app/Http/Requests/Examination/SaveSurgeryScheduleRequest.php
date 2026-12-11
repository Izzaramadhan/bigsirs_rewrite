<?php

namespace App\Http\Requests\Examination;

use App\Enums\ActiveFlag;
use App\Models\MasterData\Bed;
use App\Models\MasterData\Polyclinic;
use App\Models\MasterData\Specialization;
use App\Rules\SimrsRule;
use Illuminate\Foundation\Http\FormRequest;

final class SaveSurgeryScheduleRequest extends FormRequest
{
    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'bed_id' => ['required', 'integer', 'min:1', SimrsRule::exists(Bed::class)->where('status', ActiveFlag::Active->value)],
            'specialization_id' => ['required', 'integer', 'min:1', SimrsRule::exists(Specialization::class)->where('status', ActiveFlag::Active->value)],
            'polyclinic_id' => ['nullable', 'integer', 'min:1', SimrsRule::exists(Polyclinic::class)->where('status', ActiveFlag::Active->value)],
            'scheduled_at' => ['required', 'date'],
            'procedure_type' => ['required', 'string', 'max:2000'],
            'booking_code' => ['nullable', 'string', 'max:50'],
            'idempotency_key' => ['nullable', 'string', 'max:100'],
        ];
    }

    /** @return array<string, mixed> */
    public function toPayload(): array
    {
        $validated = $this->validated();

        return [
            'bed_id' => (int) $validated['bed_id'],
            'specialization_id' => (int) $validated['specialization_id'],
            'polyclinic_id' => isset($validated['polyclinic_id']) ? (int) $validated['polyclinic_id'] : null,
            'scheduled_at' => (string) $validated['scheduled_at'],
            'procedure_type' => trim((string) $validated['procedure_type']),
            'booking_code' => trim((string) ($validated['booking_code'] ?? '')),
            'idempotency_key' => trim((string) ($validated['idempotency_key'] ?? '')),
        ];
    }
}
