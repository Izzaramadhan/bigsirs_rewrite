<?php

namespace App\Http\Requests\MasterData\Village;

use App\Models\MasterData\District;
use App\Models\MasterData\Village;
use App\Rules\SimrsRule;
use Illuminate\Foundation\Http\FormRequest;

final class SaveVillageRequest extends FormRequest
{
    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        $village = $this->route('village');
        $districtRules = ['bail', 'required', 'string', 'max:7'];
        if (! $village instanceof Village || $this->input('district_id') !== $village->id_kecamatan) {
            $districtRules[] = SimrsRule::exists(District::class)->where('status', 1);
        }

        return [
            'district_id' => $districtRules,
            'name' => ['required', 'string', 'max:255', 'regex:/\A[\x{0000}-\x{FFFF}]*\z/u'],
            'code' => ['nullable', 'string', 'max:50', 'regex:/\A[\x{0000}-\x{FFFF}]*\z/u'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'district_id.required' => 'Pilih kecamatan.',
            'district_id.exists' => 'Kecamatan yang dipilih tidak aktif atau tidak ditemukan.',
            'name.required' => 'Nama kelurahan wajib diisi.',
            'name.regex' => 'Nama kelurahan mengandung karakter yang tidak didukung.',
            'code.regex' => 'Kode kelurahan mengandung karakter yang tidak didukung.',
        ];
    }

    /** @return array{id_kecamatan: string, nama: string, kode_kelurahan: ?string} */
    public function toColumns(): array
    {
        $code = trim((string) $this->validated('code'));

        return [
            'id_kecamatan' => (string) $this->validated('district_id'),
            'nama' => trim((string) $this->validated('name')),
            'kode_kelurahan' => $code === '' ? null : $code,
        ];
    }
}
