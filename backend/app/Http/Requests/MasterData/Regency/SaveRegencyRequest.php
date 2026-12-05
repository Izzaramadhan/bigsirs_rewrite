<?php

namespace App\Http\Requests\MasterData\Regency;

use App\Models\MasterData\Province;
use App\Models\MasterData\Regency;
use App\Rules\SimrsRule;
use Illuminate\Foundation\Http\FormRequest;

final class SaveRegencyRequest extends FormRequest
{
    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        $regency = $this->route('regency');
        $provinceRules = ['bail', 'required', 'string', 'max:2'];
        if (! $regency instanceof Regency || $this->input('province_id') !== $regency->id_provinsi) {
            $provinceRules[] = SimrsRule::exists(Province::class)->where('status', 1);
        }

        return [
            'province_id' => $provinceRules,
            'name' => ['required', 'string', 'max:255', 'regex:/\A[\x{0000}-\x{FFFF}]*\z/u'],
            'code' => ['nullable', 'string', 'max:50', 'regex:/\A[\x{0000}-\x{FFFF}]*\z/u'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'province_id.required' => 'Pilih provinsi.',
            'province_id.exists' => 'Provinsi yang dipilih tidak aktif atau tidak ditemukan.',
            'name.required' => 'Nama kabupaten/kota wajib diisi.',
            'name.regex' => 'Nama kabupaten/kota mengandung karakter yang tidak didukung.',
            'code.regex' => 'Kode kabupaten/kota mengandung karakter yang tidak didukung.',
        ];
    }

    /** @return array{id_provinsi: string, nama: string, kode_kabupaten: string} */
    public function toColumns(): array
    {
        return [
            'id_provinsi' => (string) $this->validated('province_id'),
            'nama' => (string) $this->validated('name'),
            'kode_kabupaten' => (string) $this->validated('code'),
        ];
    }
}
