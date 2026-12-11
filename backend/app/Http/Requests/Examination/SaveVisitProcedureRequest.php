<?php

namespace App\Http\Requests\Examination;

use App\Enums\ActiveFlag;
use App\Models\MasterData\Doctor;
use App\Models\MasterData\Employee;
use App\Models\MasterData\MedicalProcedure;
use App\Models\MasterData\ProcedurePackage;
use App\Rules\SimrsRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class SaveVisitProcedureRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $merge = [];

        if ($this->input('procedure_id') === null && $this->input('id_tindakan') !== null) {
            $merge['procedure_id'] = $this->input('id_tindakan');
        }
        if ($this->input('package_id') === null && $this->input('id_paket_tindakan') !== null) {
            $merge['package_id'] = $this->input('id_paket_tindakan');
        }
        if ($this->input('discount') === null && $this->input('diskon') !== null) {
            $merge['discount'] = $this->input('diskon');
        }
        if ($this->input('notes') === null && ($this->input('keterangan') !== null || $this->input('note') !== null)) {
            $merge['notes'] = $this->input('keterangan') ?? $this->input('note');
        }
        if ($this->input('odontogram_id') === null && $this->input('id_odontogram') !== null) {
            $merge['odontogram_id'] = $this->input('id_odontogram');
        }

        if ($merge !== []) {
            $this->merge($merge);
        }
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        $isUpdate = $this->isMethod('put') || $this->isMethod('patch');

        return [
            'procedure_id' => [
                $isUpdate ? 'sometimes' : 'required_without:package_id',
                'nullable',
                'integer',
                'min:1',
                SimrsRule::exists(MedicalProcedure::class)->where('status', '1'),
            ],
            'package_id' => [
                $isUpdate ? 'prohibited' : 'required_without:procedure_id',
                'nullable',
                'integer',
                'min:1',
                SimrsRule::exists(ProcedurePackage::class)->where('status', ActiveFlag::Active->value),
            ],
            'qty' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'discount' => ['nullable', 'integer', 'min:0'],
            'group' => ['nullable', 'string', Rule::in(['umum', 'gigi', 'ranap'])],
            'odontogram_id' => ['nullable', 'integer', 'min:1'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'doctor_id' => ['nullable', 'integer', 'min:1', SimrsRule::exists(Doctor::class)->where('status', '1')],
            'paramedic_id' => ['nullable', 'integer', 'min:1', SimrsRule::exists(Employee::class)->where('status', '1')],
            'actor_ids' => ['nullable', 'array', 'max:20'],
            'actor_ids.*' => ['integer', 'min:1', SimrsRule::exists(Employee::class)->where('status', '1')],
            'idempotency_key' => ['nullable', 'string', 'max:100'],
        ];
    }

    /** @return array<string, mixed> */
    public function toColumns(): array
    {
        $validated = $this->validated();

        return [
            'has_procedure_id' => array_key_exists('procedure_id', $validated) && $validated['procedure_id'] !== null,
            'procedure_id' => isset($validated['procedure_id']) ? (int) $validated['procedure_id'] : null,
            'has_package_id' => array_key_exists('package_id', $validated) && $validated['package_id'] !== null,
            'package_id' => isset($validated['package_id']) ? (int) $validated['package_id'] : null,
            'has_qty' => array_key_exists('qty', $validated) && $validated['qty'] !== null,
            'qty' => isset($validated['qty']) ? (int) $validated['qty'] : 1,
            'has_discount' => array_key_exists('discount', $validated) && $validated['discount'] !== null,
            'discount' => isset($validated['discount']) ? (int) $validated['discount'] : 0,
            'has_group' => array_key_exists('group', $validated) && $validated['group'] !== null,
            'group' => $validated['group'] ?? null,
            'has_odontogram_id' => array_key_exists('odontogram_id', $validated),
            'odontogram_id' => isset($validated['odontogram_id']) ? (int) $validated['odontogram_id'] : null,
            'has_notes' => array_key_exists('notes', $validated),
            'notes' => trim((string) ($validated['notes'] ?? '')),
            'has_doctor_id' => array_key_exists('doctor_id', $validated),
            'doctor_id' => isset($validated['doctor_id']) ? (int) $validated['doctor_id'] : null,
            'has_paramedic_id' => array_key_exists('paramedic_id', $validated),
            'paramedic_id' => isset($validated['paramedic_id']) ? (int) $validated['paramedic_id'] : null,
            'has_actor_ids' => array_key_exists('actor_ids', $validated),
            'actor_ids' => array_map('intval', is_array($validated['actor_ids'] ?? null) ? $validated['actor_ids'] : []),
            'idempotency_key' => trim((string) ($validated['idempotency_key'] ?? '')),
        ];
    }
}
