<?php

namespace App\Http\Requests\MasterData\Polyclinic;

use App\Enums\ActiveFlag;
use App\Enums\PolyclinicServiceType;
use App\Models\MasterData\Polyclinic;
use App\Models\MasterData\Warehouse;
use App\Rules\SimrsRule;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

abstract class PolyclinicFormRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $code = $this->input('code');

        if (is_string($code)) {
            $this->merge(['code' => mb_strtoupper(trim($code))]);
        }
    }

    protected function currentPolyclinic(): ?Polyclinic
    {
        return null;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        $required = $this->isMethod('patch') ? ['sometimes', 'required'] : ['required'];
        $uniqueCode = SimrsRule::unique(Polyclinic::class, 'kode');
        $polyclinic = $this->currentPolyclinic();

        if ($polyclinic !== null) {
            $uniqueCode->ignore($polyclinic);
        }

        return [
            'code' => ['bail', ...$required, 'string', 'max:11', $this->latin1(), $uniqueCode],
            'name' => ['bail', ...$required, 'string', 'max:50', $this->latin1()],
            'service_type' => [...$required, Rule::enum(PolyclinicServiceType::class)],
            'description' => ['bail', 'nullable', 'string', 'max:100', $this->latin1()],
            'warehouse_id' => ['bail', 'nullable', 'integer', 'min:1', 'max:2147483647', SimrsRule::exists(Warehouse::class)],
            'bpjs_code' => ['bail', 'nullable', 'string', 'max:255', $this->latin1()],
            'quota' => ['nullable', 'integer', 'min:0', 'max:2147483647'],
            'jkn_quota' => ['nullable', 'integer', 'min:0', 'max:2147483647'],
            'is_visible' => ['sometimes', 'boolean'],
            'is_online_visible' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'code.unique' => 'Kode poliklinik sudah digunakan.',
            'warehouse_id.exists' => 'Gudang yang dipilih tidak ditemukan.',
        ];
    }

    /** @return array<string, mixed> */
    public function toColumns(): array
    {
        $data = $this->validated();
        $columns = [];

        foreach ([
            'code' => 'kode',
            'name' => 'nama',
            'service_type' => 'jenis',
            'description' => 'deskripsi',
            'warehouse_id' => 'id_gudang',
            'bpjs_code' => 'kode_bpjs',
            'quota' => 'kuota',
            'jkn_quota' => 'kuota_jkn',
        ] as $field => $column) {
            if (array_key_exists($field, $data)) {
                $columns[$column] = $data[$field];
            }
        }

        if (array_key_exists('warehouse_id', $data)) {
            $columns['status_gudang'] = $data['warehouse_id'] === null ? ActiveFlag::Inactive->value : ActiveFlag::Active->value;
        }

        if (isset($data['is_visible'])) {
            $columns['tampil'] = $data['is_visible'] ? ActiveFlag::Active->value : ActiveFlag::Inactive->value;
            $columns['tampil_antrian'] = (int) (bool) $data['is_visible'];
        }

        if (isset($data['is_online_visible'])) {
            $columns['tampil_online'] = (int) (bool) $data['is_online_visible'];
        }

        if (isset($data['is_active'])) {
            $columns['status'] = $data['is_active'] ? ActiveFlag::Active : ActiveFlag::Inactive;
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
