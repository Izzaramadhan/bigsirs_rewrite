<?php

namespace App\Http\Requests\Examination;

use Illuminate\Foundation\Http\FormRequest;

final class SaveAllergyRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if ($this->input('allergy_note') === null && $this->input('notes') !== null) {
            $this->merge(['allergy_note' => $this->input('notes')]);
        }
    }

    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return [
            'allergy_note' => ['nullable', 'string', 'max:1000'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'has_allergy' => ['nullable', 'boolean'],
        ];
    }

    /** @return array{note: string, has_allergy: bool} */
    public function toPayload(): array
    {
        $rawNote = trim((string) ($this->validated('allergy_note') ?? $this->validated('notes') ?? ''));
        $normalizedEmpty = in_array(strtolower($rawNote), ['', '-', 'tidak', 'tidak ada', 'tidak ada alergi'], true);

        return [
            'note' => $normalizedEmpty ? '' : $rawNote,
            'has_allergy' => ! $normalizedEmpty,
        ];
    }
}
