<?php

namespace App\Http\Requests\Examination;

use App\Models\Examination\ProcedureOrder;
use App\Rules\SimrsRule;
use Illuminate\Foundation\Http\FormRequest;

final class SaveVkProcedureLogRequest extends FormRequest
{
    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        $timeRegex = ['nullable', 'string', 'regex:/^\d{2}:\d{2}(:\d{2})?$/'];

        return [
            'procedure_order_id' => ['required', 'integer', 'min:1', SimrsRule::exists(ProcedureOrder::class)->where('status', 1)],
            'qty' => ['required', 'integer', 'min:1', 'max:1000'],
            'time' => ['required', 'string', 'regex:/^\d{2}:\d{2}(:\d{2})?$/'],
            'response_time' => $timeRegex,
            'morning_qty' => ['nullable', 'integer', 'min:0', 'max:1000'],
            'morning_time' => $timeRegex,
            'morning_response' => ['nullable', 'string', 'max:200'],
            'afternoon_qty' => ['nullable', 'integer', 'min:0', 'max:1000'],
            'afternoon_time' => $timeRegex,
            'afternoon_response' => ['nullable', 'string', 'max:200'],
            'night_qty' => ['nullable', 'integer', 'min:0', 'max:1000'],
            'night_time' => $timeRegex,
            'night_response' => ['nullable', 'string', 'max:200'],
            'idempotency_key' => ['nullable', 'string', 'max:100'],
        ];
    }

    /** @return array<string, mixed> */
    public function toPayload(): array
    {
        $validated = $this->validated();

        $normalizeTime = static function (?string $raw, string $fallback = '00:00:00'): string {
            $trimmed = trim((string) $raw);
            if ($trimmed === '') {
                return $fallback;
            }

            return strlen($trimmed) === 5 ? $trimmed.':00' : $trimmed;
        };

        return [
            'procedure_order_id' => (int) $validated['procedure_order_id'],
            'qty' => (int) $validated['qty'],
            'time' => $normalizeTime((string) $validated['time']),
            'response_time' => $normalizeTime($validated['response_time'] ?? null),
            'morning_qty' => (int) ($validated['morning_qty'] ?? 0),
            'morning_time' => $normalizeTime($validated['morning_time'] ?? null),
            'morning_response' => trim((string) ($validated['morning_response'] ?? '')),
            'afternoon_qty' => (int) ($validated['afternoon_qty'] ?? 0),
            'afternoon_time' => $normalizeTime($validated['afternoon_time'] ?? null),
            'afternoon_response' => trim((string) ($validated['afternoon_response'] ?? '')),
            'night_qty' => (int) ($validated['night_qty'] ?? 0),
            'night_time' => $normalizeTime($validated['night_time'] ?? null),
            'night_response' => trim((string) ($validated['night_response'] ?? '')),
            'idempotency_key' => trim((string) ($validated['idempotency_key'] ?? '')),
        ];
    }
}
