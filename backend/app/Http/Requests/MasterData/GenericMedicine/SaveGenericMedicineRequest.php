<?php

namespace App\Http\Requests\MasterData\GenericMedicine;

use Closure;
use Illuminate\Foundation\Http\FormRequest;

final class SaveGenericMedicineRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $merge = [];

        if ($this->exists('name') && is_string($this->input('name'))) {
            $trimmed = trim(preg_replace('/\s+/', ' ', $this->input('name')) ?? '');
            $merge['name'] = $trimmed === '' ? null : $trimmed;
        }

        if ($this->exists('dosage_form') && is_string($this->input('dosage_form'))) {
            $trimmed = trim($this->input('dosage_form'));
            $merge['dosage_form'] = $trimmed === '' ? null : $trimmed;
        }

        if ($merge !== []) {
            $this->merge($merge);
        }
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'name' => ['bail', 'required', 'string', 'max:255', $this->latin1()],
            'dosage_form' => ['bail', 'nullable', 'string', 'max:255', $this->latin1()],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama generik wajib diisi.',
            'name.max' => 'Nama generik maksimal 255 karakter.',
            'dosage_form.max' => 'Bentuk sediaan maksimal 255 karakter.',
        ];
    }

    /** @return array<string, mixed> */
    public function toColumns(): array
    {
        $validated = $this->validated();
        $columns = [
            'nama_objek' => (string) $validated['name'],
        ];

        if (array_key_exists('dosage_form', $validated)) {
            $columns['sediaan'] = $validated['dosage_form'];
        }

        return $columns;
    }

    private function latin1(): Closure
    {
        return static function (string $attribute, mixed $value, Closure $fail): void {
            if (! is_string($value)) {
                return;
            }

            $encoded = mb_convert_encoding($value, 'Windows-1252', 'UTF-8');

            if (mb_convert_encoding($encoded, 'UTF-8', 'Windows-1252') !== $value) {
                $fail('Kolom :attribute berisi karakter yang tidak didukung skema SIMRS.');
            }
        };
    }
}
