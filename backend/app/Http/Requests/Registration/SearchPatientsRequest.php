<?php

namespace App\Http\Requests\Registration;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

final class SearchPatientsRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if ($this->has('q') && is_string($this->input('q'))) {
            $normalized = preg_replace('/\s+/u', ' ', trim($this->input('q')));
            $this->merge([
                'q' => ($normalized === '' || $normalized === null) ? null : $normalized,
            ]);
        }
    }

    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'min:2', 'max:100'],
            'birth_date' => ['nullable', 'date_format:Y-m-d'],
            'guarantor_id' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    /** @return array<int, callable(Validator): void> */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $q = $this->validated('q');
                $birthDate = $this->validated('birth_date');

                if (($q === null || $q === '') && ($birthDate === null || $birthDate === '')) {
                    $validator->errors()->add('q', 'Masukkan minimal kata kunci (NIK, No. RM, atau Nama) atau Tanggal Lahir.');
                }
            },
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'q.min' => 'Pencarian minimal 2 karakter.',
            'birth_date.date_format' => 'Format tanggal lahir harus YYYY-MM-DD.',
        ];
    }
}
