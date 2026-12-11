<?php

namespace App\Http\Requests\Examination;

use App\Enums\ActiveFlag;
use App\Models\MasterData\Icd10Code;
use App\Rules\SimrsRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class SavePatientDiagnosisRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $merge = [];

        if ($this->input('diagnosis_id') === null && $this->input('id_diagnosa') !== null) {
            $merge['diagnosis_id'] = $this->input('id_diagnosa');
        }
        if ($this->input('note') === null && ($this->input('catatan') !== null || $this->input('notes') !== null)) {
            $merge['note'] = $this->input('catatan') ?? $this->input('notes');
        }
        if ($this->input('odontogram_id') === null && $this->input('id_odontogram') !== null) {
            $merge['odontogram_id'] = $this->input('id_odontogram');
        }
        if ($this->input('type') === null && $this->input('kategori') !== null) {
            $merge['type'] = $this->input('kategori');
        }
        if ($this->input('case_type') === null && $this->input('kasus') !== null) {
            $merge['case_type'] = $this->input('kasus');
        }
        if ($this->input('category') === null && $this->input('jenis_diagnosis') !== null) {
            $merge['category'] = $this->input('jenis_diagnosis');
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
            'diagnosis_id' => [
                $isUpdate ? 'sometimes' : 'required',
                'integer',
                'min:1',
                SimrsRule::exists(Icd10Code::class)->where('status', ActiveFlag::Active->value),
            ],
            'type' => ['nullable', 'string', Rule::in(['Utama', 'Primer', 'Sekunder'])],
            'case_type' => ['nullable', 'string', Rule::in(['Kasus Baru', 'Kasus Lama'])],
            'category' => ['nullable', 'string', Rule::in(['Diagnosis Awal', 'Diagnosis Kerja', 'Diagnosis Akhir', 'awal', 'kerja', 'akhir'])],
            'group' => ['nullable', 'string', Rule::in(['umum', 'gigi', 'ranap'])],
            'odontogram_id' => ['nullable', 'integer', 'min:1'],
            'note' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /** @return array<string, mixed> */
    public function toColumns(): array
    {
        $validated = $this->validated();

        $kategori = null;
        if (array_key_exists('type', $validated) && $validated['type'] !== null) {
            $kategori = in_array($validated['type'], ['Utama', 'Primer'], true) ? 'Primer' : 'Sekunder';
        }

        $jenis = null;
        $hasJenis = array_key_exists('category', $validated);
        if ($hasJenis && $validated['category'] !== null && $validated['category'] !== '') {
            $jenis = match ($validated['category']) {
                'Diagnosis Awal', 'awal' => 'awal',
                'Diagnosis Akhir', 'akhir' => 'akhir',
                default => 'kerja',
            };
        }

        $odontogramId = array_key_exists('odontogram_id', $validated)
            ? ($validated['odontogram_id'] !== null ? (int) $validated['odontogram_id'] : null)
            : null;

        return [
            'has_diagnosis_id' => array_key_exists('diagnosis_id', $validated),
            'id_diagnosa' => isset($validated['diagnosis_id']) ? (int) $validated['diagnosis_id'] : null,
            'has_kategori' => array_key_exists('type', $validated) && $kategori !== null,
            'kategori' => $kategori,
            'has_kasus' => array_key_exists('case_type', $validated) && $validated['case_type'] !== null,
            'kasus' => $validated['case_type'] ?? null,
            'has_jenis' => $hasJenis,
            'jenis_diagnosis' => $jenis,
            'has_group' => array_key_exists('group', $validated) && $validated['group'] !== null,
            'group' => $validated['group'] ?? null,
            'has_odontogram_id' => array_key_exists('odontogram_id', $validated),
            'id_odontogram' => $odontogramId,
            'has_catatan' => array_key_exists('note', $validated),
            'catatan' => trim((string) ($validated['note'] ?? '')),
        ];
    }
}
