<?php

namespace App\Http\Requests\Examination;

use Illuminate\Foundation\Http\FormRequest;

final class SaveAssessmentRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $clinicalInput = SaveClinicalAssessmentRequest::normalizeInput($this->all());
        if ($clinicalInput !== []) {
            $this->merge($clinicalInput);
        }

        $vitalsRaw = $this->input('vitals');
        if (is_array($vitalsRaw)) {
            $normalizedVitals = SaveVitalsRequest::normalizeInput($vitalsRaw);
            if ($normalizedVitals !== []) {
                $this->merge(['vitals' => array_merge($vitalsRaw, $normalizedVitals)]);
            }
        }
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        $rules = SaveClinicalAssessmentRequest::sharedRules();
        $rules['vitals'] = ['nullable', 'array'];

        foreach (SaveVitalsRequest::sharedRules() as $field => $fieldRules) {
            $rules["vitals.{$field}"] = $fieldRules;
        }

        return $rules;
    }

    /** @return array{vitals: array<string, mixed>, clinical: array<string, mixed>, has_vitals: bool} */
    public function toPayloads(): array
    {
        $validated = $this->validated();
        $vitalsValidated = is_array($validated['vitals'] ?? null) ? $validated['vitals'] : [];

        return [
            'has_vitals' => array_key_exists('vitals', $validated) && $vitalsValidated !== [],
            'vitals' => SaveVitalsRequest::mapValidatedToColumns($vitalsValidated),
            'clinical' => SaveClinicalAssessmentRequest::mapValidatedToColumns($validated),
        ];
    }
}
