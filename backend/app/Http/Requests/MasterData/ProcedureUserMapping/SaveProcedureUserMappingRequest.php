<?php

namespace App\Http\Requests\MasterData\ProcedureUserMapping;

use Illuminate\Foundation\Http\FormRequest;

final class SaveProcedureUserMappingRequest extends FormRequest
{
    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        $required = $this->isMethod('patch') ? ['sometimes', 'required'] : ['required'];

        return [
            'procedure_id' => [...$required, 'integer', 'min:1'],
            'employee_ids' => [...$required, 'array', 'min:1'],
            'employee_ids.*' => ['required', 'integer', 'min:1', 'distinct'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'procedure_id.required' => 'Tindakan wajib dipilih.',
            'procedure_id.integer' => 'Tindakan tidak valid.',
            'employee_ids.required' => 'Minimal satu pegawai wajib dipilih.',
            'employee_ids.min' => 'Minimal satu pegawai wajib dipilih.',
            'employee_ids.*.integer' => 'Pegawai yang dipilih tidak valid.',
            'employee_ids.*.distinct' => 'Pegawai yang sama tidak boleh dipilih lebih dari sekali.',
        ];
    }

    public function procedureId(): ?int
    {
        $validated = $this->validated();

        return array_key_exists('procedure_id', $validated) ? (int) $validated['procedure_id'] : null;
    }

    /** @return array<int, int>|null */
    public function employeeIds(): ?array
    {
        $validated = $this->validated();
        if (! array_key_exists('employee_ids', $validated) || ! is_array($validated['employee_ids'])) {
            return null;
        }

        return array_values(array_map('intval', $validated['employee_ids']));
    }
}
