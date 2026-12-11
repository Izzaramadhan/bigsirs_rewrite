<?php

namespace App\Http\Requests\Examination;

use App\Models\Examination\SurgeryReport;
use App\Models\MasterData\Doctor;
use App\Models\MasterData\Employee;
use App\Rules\SimrsRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class SaveSurgeryReportRequest extends FormRequest
{
    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        $timeRegex = ['nullable', 'string', 'regex:/^\d{2}:\d{2}(:\d{2})?$/'];

        return [
            'surgeon_id' => ['required', 'integer', 'min:1', SimrsRule::exists(Doctor::class)->where('status', '1')],
            'assistant_id' => ['nullable', 'integer', 'min:1', SimrsRule::exists(Employee::class)->where('status', '1')],
            'anesthetist_id' => ['nullable', 'integer', 'min:1', SimrsRule::exists(Doctor::class)->where('status', '1')],
            'anesthesia_nurse_id' => ['nullable', 'integer', 'min:1', SimrsRule::exists(Employee::class)->where('status', '1')],
            'nurse_id' => ['nullable', 'integer', 'min:1', SimrsRule::exists(Employee::class)->where('status', '1')],
            'dpjp_id' => ['nullable', 'integer', 'min:1', SimrsRule::exists(Doctor::class)->where('status', '1')],
            'anesthesia_type' => ['nullable', 'string', 'max:100'],
            'pre_op_diagnosis' => ['nullable', 'string', 'max:2000'],
            'post_op_diagnosis' => ['nullable', 'string', 'max:2000'],
            'complications' => ['nullable', 'string', 'max:2000'],
            'bleeding_amount' => ['nullable', 'string', 'max:50'],
            'surgery_grade' => ['nullable', 'string', Rule::in(SurgeryReport::SURGERY_GRADES)],
            'surgery_name' => ['nullable', 'string', 'max:255'],
            'excised_tissue' => ['nullable', 'string', 'max:255'],
            'sent_to_pa' => ['nullable', 'string', Rule::in(['ya', 'tidak'])],
            'operation_date' => ['nullable', 'date'],
            'duration_minutes' => ['nullable', 'numeric', 'min:0', 'max:1440'],
            'start_time' => $timeRegex,
            'end_time' => $timeRegex,
            'findings' => ['required', 'string', 'max:10000'],
            'idempotency_key' => ['nullable', 'string', 'max:100'],
        ];
    }

    /** @return array<string, mixed> */
    public function toPayload(): array
    {
        $validated = $this->validated();

        $normalizeTime = static function (?string $raw): ?string {
            $trimmed = trim((string) $raw);
            if ($trimmed === '') {
                return null;
            }

            return strlen($trimmed) === 5 ? $trimmed.':00' : $trimmed;
        };

        return [
            'surgeon_id' => (int) $validated['surgeon_id'],
            'assistant_id' => isset($validated['assistant_id']) ? (int) $validated['assistant_id'] : null,
            'anesthetist_id' => isset($validated['anesthetist_id']) ? (int) $validated['anesthetist_id'] : null,
            'anesthesia_nurse_id' => isset($validated['anesthesia_nurse_id']) ? (int) $validated['anesthesia_nurse_id'] : null,
            'nurse_id' => isset($validated['nurse_id']) ? (int) $validated['nurse_id'] : null,
            'dpjp_id' => isset($validated['dpjp_id']) ? (int) $validated['dpjp_id'] : (int) $validated['surgeon_id'],
            'anesthesia_type' => ($t = trim((string) ($validated['anesthesia_type'] ?? ''))) !== '' ? $t : null,
            'pre_op_diagnosis' => ($t = trim((string) ($validated['pre_op_diagnosis'] ?? ''))) !== '' ? $t : null,
            'post_op_diagnosis' => ($t = trim((string) ($validated['post_op_diagnosis'] ?? ''))) !== '' ? $t : null,
            'complications' => ($t = trim((string) ($validated['complications'] ?? ''))) !== '' ? $t : null,
            'bleeding_amount' => ($t = trim((string) ($validated['bleeding_amount'] ?? ''))) !== '' ? $t : null,
            'surgery_grade' => $validated['surgery_grade'] ?? null,
            'surgery_name' => ($t = trim((string) ($validated['surgery_name'] ?? ''))) !== '' ? $t : null,
            'excised_tissue' => ($t = trim((string) ($validated['excised_tissue'] ?? ''))) !== '' ? $t : null,
            'sent_to_pa' => $validated['sent_to_pa'] ?? null,
            'operation_date' => $validated['operation_date'] ?? now('Asia/Jakarta')->toDateString(),
            'duration_minutes' => isset($validated['duration_minutes']) ? (float) $validated['duration_minutes'] : null,
            'start_time' => $normalizeTime($validated['start_time'] ?? null),
            'end_time' => $normalizeTime($validated['end_time'] ?? null),
            'findings' => trim((string) $validated['findings']),
            'idempotency_key' => trim((string) ($validated['idempotency_key'] ?? '')),
        ];
    }
}
