<?php

namespace App\Http\Requests\Admission;

use Illuminate\Foundation\Http\FormRequest;

final class CancelAdmissionRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if ($this->has('reason') && is_string($this->input('reason'))) {
            $trimmed = trim((string) $this->input('reason'));
            $this->merge(['reason' => $trimmed === '' ? null : $trimmed]);
        }
    }

    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return [
            'reason' => ['required', 'string', 'min:3', 'max:500'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'reason.required' => 'Alasan pembatalan admisi wajib diisi (BR-12).',
            'reason.min' => 'Alasan pembatalan admisi minimal 3 karakter.',
        ];
    }
}
