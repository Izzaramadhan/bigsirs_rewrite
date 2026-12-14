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
        $normalized = self::normalizeInput($this->all());
        if ($normalized !== []) {
            $this->merge($normalized);
        }
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public static function normalizeInput(array $input): array
    {
        $merge = [];

        if (($input['chief_complaint'] ?? null) === null && ($input['anamnesa'] ?? null) !== null) {
            $merge['chief_complaint'] = $input['anamnesa'];
        }
        if (($input['subjective'] ?? null) === null && (($input['catatan_s'] ?? null) !== null || ($input['subjektif'] ?? null) !== null)) {
            $merge['subjective'] = $input['catatan_s'] ?? $input['subjektif'];
        }
        if (($input['objective'] ?? null) === null && (($input['catatan_o'] ?? null) !== null || ($input['objektif'] ?? null) !== null)) {
            $merge['objective'] = $input['catatan_o'] ?? $input['objektif'];
        }
        if (($input['assessment'] ?? null) === null && ($input['catatan_a'] ?? null) !== null) {
            $merge['assessment'] = $input['catatan_a'];
        }
        if (($input['plan'] ?? null) === null && (($input['catatan_p'] ?? null) !== null || ($input['planning'] ?? null) !== null)) {
            $merge['plan'] = $input['catatan_p'] ?? $input['planning'];
        }
        if (($input['physical_general'] ?? null) === null && ($input['pemeriksaan_fisik'] ?? null) !== null) {
            $merge['physical_general'] = $input['pemeriksaan_fisik'];
        }
        if (($input['ppa_instruction'] ?? null) === null && ($input['advice'] ?? null) !== null) {
            $merge['ppa_instruction'] = $input['advice'];
        }
        if (($input['smoking_status'] ?? null) === null && ($input['smoking'] ?? null) !== null) {
            $rawSmoking = trim((string) $input['smoking']);
            if ($rawSmoking === '') {
                $merge['smoking_status'] = null;
            } elseif (in_array($rawSmoking, ['Ya', 'Tidak'], true)) {
                $merge['smoking_status'] = $rawSmoking;
            } else {
                $merge['smoking_status'] = $rawSmoking;
            }
        }
        if (array_key_exists('consciousness', $input) && trim((string) ($input['consciousness'] ?? '')) === '') {
            $merge['consciousness'] = null;
        }
        if (array_key_exists('smoking_status', $input) && trim((string) ($input['smoking_status'] ?? '')) === '') {
            $merge['smoking_status'] = null;
        }
        if (($input['allergy_note'] ?? null) === null && ($input['ket_riwayat_alergi_obat_makanan'] ?? null) !== null) {
            $merge['allergy_note'] = $input['ket_riwayat_alergi_obat_makanan'];
        }

        return $merge;
    }

    /** @return array<string, array<int, mixed>> */
    public static function sharedRules(): array
    {
        return [
            'role' => ['nullable', 'string', Rule::in(['dokter', 'perawat', 'bidan'])],
            'doctor_id' => ['nullable', 'integer', 'min:1', SimrsRule::exists(Doctor::class)->where('status', '1')],
            'nurse_id' => ['nullable', 'integer', 'min:1', SimrsRule::exists(Employee::class)->where('status', '1')],
            'midwife_id' => ['nullable', 'integer', 'min:1', SimrsRule::exists(Employee::class)->where('status', '1')],
            'midwifery_data' => ['nullable', 'array'],
            'chief_complaint' => ['nullable', 'string', 'max:255'],
            'subjective' => ['nullable', 'string', 'max:5000'],
            'objective' => ['nullable', 'string', 'max:5000'],
            'assessment' => ['nullable', 'string', 'max:5000'],
            'plan' => ['nullable', 'string', 'max:5000'],
            'ppa_instruction' => ['nullable', 'string', 'max:5000'],
            'physical_general' => ['nullable', 'string', 'max:500'],
            'consciousness' => ['nullable', 'string', Rule::in(self::VALID_CONSCIOUSNESS)],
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

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return self::sharedRules();
    }

    /** @return array<string, mixed> */
    public function toColumns(): array
    {
        return self::mapValidatedToColumns($this->validated());
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    public static function mapValidatedToColumns(array $validated): array
    {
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
            'has_midwife_id' => array_key_exists('midwife_id', $validated),
            'midwife_id' => isset($validated['midwife_id']) ? (int) $validated['midwife_id'] : null,
            'has_midwifery_data' => array_key_exists('midwifery_data', $validated),
            'midwifery_data' => is_array($validated['midwifery_data'] ?? null) ? $validated['midwifery_data'] : null,
            'has_chief_complaint' => array_key_exists('chief_complaint', $validated),
            'subjek_keluhan' => $validated['chief_complaint'] ?? null,
            'has_subjective' => array_key_exists('subjective', $validated),
            'subjektif' => $validated['subjective'] ?? null,
            'has_objective' => array_key_exists('objective', $validated),
            'objektif' => $validated['objective'] ?? null,
            'has_assessment' => array_key_exists('assessment', $validated),
            'ket_diagnosis_mulut' => $validated['assessment'] ?? null,
            'has_plan' => array_key_exists('plan', $validated),
            'planning' => $validated['plan'] ?? null,
            'has_advice' => array_key_exists('ppa_instruction', $validated),
            'advice' => $validated['ppa_instruction'] ?? null,
            'has_keadaan_umum' => $generalCondition !== null,
            'keadaan_umum' => $generalCondition,
            'has_pemeriksaan_fisik' => array_key_exists('physical_general', $validated),
            'pemeriksaan_fisik' => $physicalGeneralText,
            'has_kesadaran' => $consciousness !== null,
            'kesadaran' => $consciousness,
            'has_status_merokok' => array_key_exists('smoking_status', $validated) && $validated['smoking_status'] !== null,
            'status_merokok' => $validated['smoking_status'] ?? null,
            'kepala' => $validated['physical_head'] ?? null,
            'leher' => $validated['physical_neck'] ?? null,
            'thorax' => $validated['physical_chest'] ?? null,
            'abdomen' => $validated['physical_abdomen'] ?? null,
            'ekstremitas_all' => $validated['physical_extremities'] ?? null,
            'ket_lain' => $validated['physical_localis'] ?? null,
            'has_nursing_notes' => array_key_exists('nursing_notes', $validated),
            'nursing_notes' => $validated['nursing_notes'] ?? null,
            'has_allergy' => array_key_exists('allergy_note', $validated),
            'allergy_note' => trim((string) ($validated['allergy_note'] ?? '')),
        ];
    }
}
