<?php

namespace App\Http\Requests\Examination;

use App\Models\MasterData\Doctor;
use App\Models\MasterData\Employee;
use App\Rules\SimrsRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class SaveClinicalAssessmentRequest extends FormRequest
{
    public const array VALID_GENERAL_CONDITIONS = ['Baik', 'Lemah', 'Sedang', 'Sakit', 'Ringan', 'Berat'];

    public const array VALID_CONSCIOUSNESS = ['Compos mentis', 'Somnolen', 'Stupor', 'Koma'];

    protected function prepareForValidation(): void
    {
        $merge = [];

        if ($this->input('chief_complaint') === null && $this->input('anamnesa') !== null) {
            $merge['chief_complaint'] = $this->input('anamnesa');
        }
        if ($this->input('subjective') === null && ($this->input('catatan_s') !== null || $this->input('subjektif') !== null)) {
            $merge['subjective'] = $this->input('catatan_s') ?? $this->input('subjektif');
        }
        if ($this->input('objective') === null && ($this->input('catatan_o') !== null || $this->input('objektif') !== null)) {
            $merge['objective'] = $this->input('catatan_o') ?? $this->input('objektif');
        }
        if ($this->input('assessment') === null && $this->input('catatan_a') !== null) {
            $merge['assessment'] = $this->input('catatan_a');
        }
        if ($this->input('plan') === null && ($this->input('catatan_p') !== null || $this->input('planning') !== null)) {
            $merge['plan'] = $this->input('catatan_p') ?? $this->input('planning');
        }
        if ($this->input('physical_general') === null && $this->input('pemeriksaan_fisik') !== null) {
            $merge['physical_general'] = $this->input('pemeriksaan_fisik');
        }
        if ($this->input('ppa_instruction') === null && $this->input('advice') !== null) {
            $merge['ppa_instruction'] = $this->input('advice');
        }
        if ($this->input('smoking_status') === null && $this->input('smoking') !== null) {
            $rawSmoking = trim((string) $this->input('smoking'));
            if ($rawSmoking === 'Ya') {
                $merge['smoking_status'] = 'Ya';
            } elseif ($rawSmoking === 'Tidak' || $rawSmoking === 'Mantan Perokok') {
                $merge['smoking_status'] = 'Tidak';
            }
        }
        if ($this->input('allergy_note') === null && $this->input('ket_riwayat_alergi_obat_makanan') !== null) {
            $merge['allergy_note'] = $this->input('ket_riwayat_alergi_obat_makanan');
        }

        if ($merge !== []) {
            $this->merge($merge);
        }
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'role' => ['nullable', 'string', Rule::in(['dokter', 'perawat'])],
            'doctor_id' => ['nullable', 'integer', 'min:1', SimrsRule::exists(Doctor::class)->where('status', '1')],
            'nurse_id' => ['nullable', 'integer', 'min:1', SimrsRule::exists(Employee::class)->where('status', '1')],
            'chief_complaint' => ['nullable', 'string', 'max:255'],
            'subjective' => ['nullable', 'string', 'max:5000'],
            'objective' => ['nullable', 'string', 'max:5000'],
            'assessment' => ['nullable', 'string', 'max:5000'],
            'plan' => ['nullable', 'string', 'max:5000'],
            'ppa_instruction' => ['nullable', 'string', 'max:5000'],
            'physical_general' => ['nullable', 'string', 'max:500'],
            'consciousness' => ['nullable', 'string', 'max:100'],
            'smoking_status' => ['nullable', 'string', Rule::in(['Tidak', 'Ya'])],
            'physical_head' => ['nullable', 'string', 'max:2000'],
            'physical_neck' => ['nullable', 'string', 'max:2000'],
            'physical_chest' => ['nullable', 'string', 'max:2000'],
            'physical_abdomen' => ['nullable', 'string', 'max:2000'],
            'physical_extremities' => ['nullable', 'string', 'max:2000'],
            'physical_localis' => ['nullable', 'string', 'max:2000'],
            'nursing_notes' => ['nullable', 'string', 'max:5000'],
            'allergy_note' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /** @return array<string, mixed> */
    public function toColumns(): array
    {
        $validated = $this->validated();

        $generalCondition = null;
        $physicalGeneralText = null;
        if (array_key_exists('physical_general', $validated)) {
            $rawGeneral = trim((string) ($validated['physical_general'] ?? ''));
            if (in_array($rawGeneral, self::VALID_GENERAL_CONDITIONS, true)) {
                $generalCondition = $rawGeneral;
            }
            $physicalGeneralText = $rawGeneral;
        }

        $consciousness = null;
        if (array_key_exists('consciousness', $validated)) {
            $rawCons = trim((string) ($validated['consciousness'] ?? ''));
            if (in_array($rawCons, self::VALID_CONSCIOUSNESS, true)) {
                $consciousness = $rawCons;
            }
        }

        return [
            'role' => $validated['role'] ?? 'dokter',
            'has_doctor_id' => array_key_exists('doctor_id', $validated),
            'doctor_id' => isset($validated['doctor_id']) ? (int) $validated['doctor_id'] : null,
            'has_nurse_id' => array_key_exists('nurse_id', $validated),
            'nurse_id' => isset($validated['nurse_id']) ? (int) $validated['nurse_id'] : null,
            'subjek_keluhan' => $validated['chief_complaint'] ?? null,
            'subjektif' => $validated['subjective'] ?? null,
            'objektif' => $validated['objective'] ?? null,
            'ket_diagnosis_mulut' => $validated['assessment'] ?? null,
            'planning' => $validated['plan'] ?? null,
            'advice' => $validated['ppa_instruction'] ?? null,
            'keadaan_umum' => $generalCondition,
            'pemeriksaan_fisik' => $physicalGeneralText,
            'kesadaran' => $consciousness,
            'status_merokok' => $validated['smoking_status'] ?? null,
            'kepala' => $validated['physical_head'] ?? null,
            'leher' => $validated['physical_neck'] ?? null,
            'thorax' => $validated['physical_chest'] ?? null,
            'abdomen' => $validated['physical_abdomen'] ?? null,
            'ekstremitas_all' => $validated['physical_extremities'] ?? null,
            'ket_lain' => $validated['physical_localis'] ?? null,
            'nursing_notes' => $validated['nursing_notes'] ?? null,
            'has_allergy' => array_key_exists('allergy_note', $validated),
            'allergy_note' => trim((string) ($validated['allergy_note'] ?? '')),
        ];
    }
}
