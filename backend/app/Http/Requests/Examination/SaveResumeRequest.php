<?php

namespace App\Http\Requests\Examination;

use App\Models\MasterData\Doctor;
use App\Models\MasterData\Employee;
use App\Models\MasterData\FollowUpHandling;
use App\Rules\SimrsRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class SaveResumeRequest extends FormRequest
{
    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'follow_up_handling_id' => ['required', 'integer', 'min:1', SimrsRule::exists(FollowUpHandling::class)->where('status', 1)],
            'doctor_id' => ['required', 'integer', 'min:1', SimrsRule::exists(Doctor::class)->where('status', '1')],
            'paramedic_id' => ['nullable', 'integer', 'min:1', SimrsRule::exists(Employee::class)->where('status', '1')],
            'final_condition' => ['nullable', 'string', 'max:45'],
            'discharge_transport' => ['nullable', 'string', 'max:45'],
            'discharge_transport_other' => ['nullable', 'string', 'max:45'],
            'discharge_education' => ['nullable', 'string', 'max:2000'],
            'discharge_instruction' => ['nullable', 'string', 'max:2000'],
            'internal_referral_reason' => ['nullable', 'string', 'max:2000'],
            'control_letter_consent' => ['nullable', 'string', Rule::in(['ya', 'tidak'])],
            'finalize' => ['nullable', 'boolean'],
        ];
    }

    /** @return array<string, mixed> */
    public function toPayload(): array
    {
        $validated = $this->validated();

        return [
            'follow_up_handling_id' => (int) $validated['follow_up_handling_id'],
            'doctor_id' => (int) $validated['doctor_id'],
            'paramedic_id' => isset($validated['paramedic_id']) ? (int) $validated['paramedic_id'] : null,
            'final_condition' => ($t = trim((string) ($validated['final_condition'] ?? ''))) !== '' ? $t : null,
            'discharge_transport' => ($t = trim((string) ($validated['discharge_transport'] ?? ''))) !== '' ? $t : null,
            'discharge_transport_other' => ($t = trim((string) ($validated['discharge_transport_other'] ?? ''))) !== '' ? $t : null,
            'discharge_education' => ($t = trim((string) ($validated['discharge_education'] ?? ''))) !== '' ? $t : null,
            'discharge_instruction' => ($t = trim((string) ($validated['discharge_instruction'] ?? ''))) !== '' ? $t : null,
            'internal_referral_reason' => ($t = trim((string) ($validated['internal_referral_reason'] ?? ''))) !== '' ? $t : null,
            'control_letter_consent' => $validated['control_letter_consent'] ?? 'tidak',
            'finalize' => (bool) ($validated['finalize'] ?? false),
        ];
    }
}
