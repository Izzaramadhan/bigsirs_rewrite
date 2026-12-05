<?php

namespace App\Http\Requests\MasterData\Guarantor;

use App\Enums\GuarantorType;
use App\Models\MasterData\Guarantor;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class SaveGuarantorRequest extends FormRequest
{
    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        $required = $this->isMethod('patch') ? ['sometimes', 'required'] : ['required'];

        return [
            'name' => ['bail', ...$required, 'string', 'max:50', $this->latin1()],
            'is_government' => [...$required, 'boolean'],
            'inacbg_id' => ['bail', 'nullable', 'string', 'max:10', $this->latin1()],
            'code' => ['bail', 'nullable', 'string', 'max:50', $this->latin1()],
            'type' => ['nullable', Rule::enum(GuarantorType::class)],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama jenis asuransi wajib diisi.',
            'name.max' => 'Nama jenis asuransi maksimal 50 karakter.',
            'is_government.required' => 'Status asuransi pemerintah wajib dipilih.',
            'inacbg_id.max' => 'ID INACBG maksimal 10 karakter.',
            'code.max' => 'Kode jenis asuransi maksimal 50 karakter.',
        ];
    }

    /**
     * @return array{
     *     jenis_asuransi?: string,
     *     pemerintah?: bool,
     *     id_inacbg?: string,
     *     kode?: ?string,
     *     type?: ?string,
     *     status?: int
     * }
     */
    public function toColumns(): array
    {
        $validated = $this->validated();
        $guarantor = $this->route('guarantor');
        $columns = [];

        if (array_key_exists('name', $validated)) {
            $columns['jenis_asuransi'] = trim((string) $validated['name']);
        }

        if (array_key_exists('is_government', $validated)) {
            $columns['pemerintah'] = $this->boolean('is_government');
        }

        if (array_key_exists('inacbg_id', $validated)) {
            $columns['id_inacbg'] = trim((string) ($validated['inacbg_id'] ?? ''));
        } elseif (! $guarantor instanceof Guarantor) {
            $columns['id_inacbg'] = '';
        }

        if (array_key_exists('code', $validated)) {
            $code = trim((string) ($validated['code'] ?? ''));
            $columns['kode'] = $code === '' ? null : $code;
        }

        if (array_key_exists('type', $validated)) {
            $columns['type'] = $validated['type'];
        }

        if ($this->has('is_active')) {
            $columns['status'] = $this->boolean('is_active') ? 1 : 0;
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
