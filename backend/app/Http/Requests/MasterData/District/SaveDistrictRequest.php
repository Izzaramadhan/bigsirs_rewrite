<?php

namespace App\Http\Requests\MasterData\District;

use App\Models\MasterData\District;
use App\Models\MasterData\Regency;
use App\Rules\SimrsRule;
use Illuminate\Foundation\Http\FormRequest;

final class SaveDistrictRequest extends FormRequest
{
    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        $district = $this->route('district');
        $regencyRules = ['bail', 'required', 'string', 'max:4'];
        if (! $district instanceof District || $this->input('regency_id') !== $district->id_kabupaten) {
            $regencyRules[] = SimrsRule::exists(Regency::class)->where('status', 1);
        }

        return [
            'regency_id' => $regencyRules,
            'name' => ['required', 'string', 'max:255', 'regex:/\A[\x{0000}-\x{FFFF}]*\z/u'],
            'code' => ['nullable', 'string', 'max:50', 'regex:/\A[\x{0000}-\x{FFFF}]*\z/u'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'regency_id.required' => 'Pilih kabupaten/kota.',
            'regency_id.exists' => 'Kabupaten/kota yang dipilih tidak aktif atau tidak ditemukan.',
            'name.required' => 'Nama kecamatan wajib diisi.',
            'name.regex' => 'Nama kecamatan mengandung karakter yang tidak didukung.',
            'code.regex' => 'Kode kecamatan mengandung karakter yang tidak didukung.',
        ];
    }

    /** @return array{id_kabupaten: string, nama: string, kode_kecamatan: string} */
    public function toColumns(): array
    {
        return [
            'id_kabupaten' => (string) $this->validated('regency_id'),
            'nama' => (string) $this->validated('name'),
            'kode_kecamatan' => (string) $this->validated('code'),
        ];
    }
}
