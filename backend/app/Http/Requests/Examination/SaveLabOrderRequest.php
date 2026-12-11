<?php

namespace App\Http\Requests\Examination;

use App\Models\MasterData\Doctor;
use App\Models\MasterData\Employee;
use App\Models\MasterData\LaboratoryGroup;
use App\Models\MasterData\LaboratoryItem;
use App\Rules\SimrsRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

final class SaveLabOrderRequest extends FormRequest
{
    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'doctor_id' => ['nullable', 'integer', 'min:1', SimrsRule::exists(Doctor::class)->where('status', '1')],
            'lab_doctor_id' => ['nullable', 'integer', 'min:1', SimrsRule::exists(Doctor::class)->where('status', '1')],
            'laboran_id' => ['nullable', 'integer', 'min:1', SimrsRule::exists(Employee::class)->where('status', '1')],
            'notes' => ['nullable', 'string', 'max:2000'],
            'referral_detail' => ['nullable', 'string', 'max:2000'],
            'idempotency_key' => ['nullable', 'string', 'max:100'],
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.group_id' => ['nullable', 'integer', 'min:1', SimrsRule::exists(LaboratoryGroup::class)->where('status', '1')],
            'items.*.item_id' => ['nullable', 'integer', 'min:1', SimrsRule::exists(LaboratoryItem::class)->where('status', '1')],
            'items.*.note' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v): void {
            $items = $this->input('items');
            if (! is_array($items)) {
                return;
            }
            foreach ($items as $idx => $item) {
                if (empty($item['group_id']) && empty($item['item_id'])) {
                    $v->errors()->add("items.{$idx}", 'Setiap baris order lab wajib memilih grup lab atau item lab.');
                }
            }
        });
    }

    /** @return array<string, mixed> */
    public function toPayload(): array
    {
        $validated = $this->validated();

        $items = [];
        foreach ($validated['items'] as $raw) {
            $items[] = [
                'group_id' => isset($raw['group_id']) ? (int) $raw['group_id'] : null,
                'item_id' => isset($raw['item_id']) ? (int) $raw['item_id'] : null,
                'note' => trim((string) ($raw['note'] ?? '')),
            ];
        }

        return [
            'doctor_id' => isset($validated['doctor_id']) ? (int) $validated['doctor_id'] : null,
            'lab_doctor_id' => isset($validated['lab_doctor_id']) ? (int) $validated['lab_doctor_id'] : null,
            'laboran_id' => isset($validated['laboran_id']) ? (int) $validated['laboran_id'] : null,
            'notes' => trim((string) ($validated['notes'] ?? '')),
            'referral_detail' => trim((string) ($validated['referral_detail'] ?? '')),
            'idempotency_key' => trim((string) ($validated['idempotency_key'] ?? '')),
            'items' => $items,
        ];
    }
}
