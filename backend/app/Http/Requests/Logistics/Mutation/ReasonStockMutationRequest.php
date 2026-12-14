<?php

namespace App\Http\Requests\Logistics\Mutation;

use Closure;
use Illuminate\Foundation\Http\FormRequest;

final class ReasonStockMutationRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if ($this->exists('reason') && is_string($this->input('reason'))) {
            $this->merge(['reason' => trim($this->input('reason'))]);
        }
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'reason' => ['bail', 'required', 'string', 'max:255', $this->utf8Bmp()],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'reason' => 'alasan',
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'reason.required' => 'Alasan wajib diisi.',
            'reason.max' => 'Alasan maksimal 255 karakter.',
        ];
    }

    private function utf8Bmp(): Closure
    {
        return static function (string $attribute, mixed $value, Closure $fail): void {
            if (is_string($value) && preg_match('/[\x{10000}-\x{10FFFF}]/u', $value) === 1) {
                $fail('Kolom :attribute berisi karakter yang tidak didukung skema SIMRS.');
            }
        };
    }
}
