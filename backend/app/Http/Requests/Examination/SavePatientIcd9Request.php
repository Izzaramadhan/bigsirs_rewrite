<?php

namespace App\Http\Requests\Examination;

use App\Models\MasterData\Icd9Cm;
use App\Rules\SimrsRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class SavePatientIcd9Request extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $merge = [];

        if ($this->input('icd9_id') === null && $this->input('id_icd_9') !== null) {
            $merge['icd9_id'] = $this->input('id_icd_9');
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
            'icd9_id' => [
                $isUpdate ? 'sometimes' : 'required',
                'integer',
                'min:1',
                SimrsRule::exists(Icd9Cm::class)->where('status', 1),
            ],
            'group' => ['nullable', 'string', Rule::in(['umum', 'gigi'])],
            'odontogram_id' => ['nullable', 'integer', 'min:0'],
        ];
    }

    /** @return array<string, mixed> */
    public function toColumns(): array
    {
        $validated = $this->validated();

        return [
            'has_icd9_id' => array_key_exists('icd9_id', $validated),
            'id_icd_9' => isset($validated['icd9_id']) ? (int) $validated['icd9_id'] : null,
            'has_group' => array_key_exists('group', $validated) && $validated['group'] !== null,
            'group' => $validated['group'] ?? null,
            'has_odontogram_id' => array_key_exists('odontogram_id', $validated),
            'id_odontogram' => array_key_exists('odontogram_id', $validated)
                ? (int) ($validated['odontogram_id'] ?? 0)
                : null,
        ];
    }
}
