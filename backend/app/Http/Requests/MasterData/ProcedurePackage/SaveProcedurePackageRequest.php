<?php

namespace App\Http\Requests\MasterData\ProcedurePackage;

use App\Enums\ActiveFlag;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

final class SaveProcedurePackageRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $merge = [];

        if ($this->exists('name') && is_string($this->input('name'))) {
            $trimmed = trim($this->input('name'));
            $merge['name'] = $trimmed === '' ? null : $trimmed;
        }

        if ($this->has('is_active')) {
            $bool = match ($this->input('is_active')) {
                true, 1, '1', 'true' => true,
                false, 0, '0', 'false' => false,
                default => null,
            };

            if ($bool !== null) {
                $merge['is_active'] = $bool;
            }
        }

        if ($merge !== []) {
            $this->merge($merge);
        }
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        $required = $this->isMethod('patch') ? ['sometimes', 'required'] : ['required'];

        return [
            'name' => ['bail', ...$required, 'string', 'max:255', $this->latin1()],
            'is_active' => ['sometimes', 'boolean'],
            'items' => ['bail', ...$required, 'array', 'min:1'],
            'items.*.id' => ['nullable', 'integer', 'min:1'],
            'items.*.medical_procedure_id' => ['required', 'integer', 'min:1', 'max:32767', 'distinct'],
            'items.*.medical_procedure_tariff_id' => ['nullable', 'integer', 'min:1'],
            'items.*.quantity' => ['sometimes', 'integer', 'min:1'],
            'items.*.unit_amount' => ['sometimes', 'integer', 'min:0'],
            'items.*.sort_order' => ['sometimes', 'integer', 'min:0'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama paket wajib diisi.',
            'name.max' => 'Nama paket maksimal 255 karakter.',
            'is_active.boolean' => 'Status paket harus bernilai boolean.',
            'items.required' => 'Paket harus memiliki minimal satu tindakan.',
            'items.min' => 'Paket harus memiliki minimal satu tindakan.',
            'items.*.medical_procedure_id.required' => 'Tindakan wajib dipilih.',
            'items.*.medical_procedure_id.integer' => 'Tindakan tidak valid.',
            'items.*.medical_procedure_id.max' => 'ID tindakan melebihi kapasitas tipe data SIMRS.',
            'items.*.medical_procedure_id.distinct' => 'Tindakan yang sama tidak boleh dipilih lebih dari sekali dalam satu paket.',
        ];
    }

    /** @return array<string, mixed> */
    public function toColumns(): array
    {
        $validated = $this->validated();
        $columns = [];

        if (array_key_exists('name', $validated)) {
            $columns['nama'] = (string) $validated['name'];
        }

        if (array_key_exists('is_active', $validated)) {
            $columns['status'] = $this->boolean('is_active') ? ActiveFlag::Active : ActiveFlag::Inactive;
        }

        return $columns;
    }

    /** @return array<int, array{id: int|null, medical_procedure_id: int}>|null */
    public function itemInputs(): ?array
    {
        $validated = $this->validated();
        if (! array_key_exists('items', $validated) || ! is_array($validated['items'])) {
            return null;
        }

        $items = [];
        foreach ($validated['items'] as $item) {
            $items[] = [
                'id' => isset($item['id']) ? (int) $item['id'] : null,
                'medical_procedure_id' => (int) $item['medical_procedure_id'],
            ];
        }

        return $items;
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
