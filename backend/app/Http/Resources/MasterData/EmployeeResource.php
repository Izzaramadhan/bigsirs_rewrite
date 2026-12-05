<?php

namespace App\Http\Resources\MasterData;

use App\Enums\ActiveFlag;
use App\Models\MasterData\Employee;
use App\Models\MasterData\MasterPersonIndex;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

/** @mixin Employee */
final class EmployeeResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $signatureUrl = $this->resolveSignatureUrl();
        $person = $this->relationLoaded('person') ? $this->person : null;

        return [
            'id' => $this->id,
            'mpi_id' => $this->id_mpi,
            'code' => $this->nip,
            'national_id' => $person?->no_ktp !== null ? (string) $person->no_ktp : null,
            'name' => $person?->nama,
            'birth_place' => $person?->tempat_lahir,
            'birth_date' => $person?->tgl_lahir?->format('Y-m-d'),
            'gender' => $person?->gender,
            'blood_type' => $person?->gol_darah,
            'religion' => $person?->agama,
            'marital_status' => $person?->status_perkawinan,
            'nationality' => $person?->kebangsaan,
            'allergies' => $person instanceof MasterPersonIndex ? ($person->alergi_lainnya ?? $person->alergi_obat) : null,
            'address' => $person?->alamat,
            'postal_code' => $person?->kode_pos,
            'phone' => $person !== null && $person->no_hp !== '' ? $person->no_hp : null,
            'email' => $person?->email,
            'ihs_number' => $person?->ihs_id,
            'education_id' => $person?->id_pendidikan,
            'education' => $person instanceof MasterPersonIndex && $person->relationLoaded('education') && $person->education !== null
                ? [
                    'id' => $person->education->id,
                    'name' => $person->education->pendidikan,
                    'is_active' => $person->education->status === ActiveFlag::Active,
                ]
                : null,
            'occupation_id' => $person?->id_pekerjaan,
            'occupation' => $person instanceof MasterPersonIndex && $person->relationLoaded('occupation') && $person->occupation !== null
                ? [
                    'id' => $person->occupation->id,
                    'name' => $person->occupation->pekerjaan,
                    'is_active' => $person->occupation->status === ActiveFlag::Active,
                ]
                : null,
            'province_id' => $person?->id_provinsi,
            'province' => $person instanceof MasterPersonIndex && $person->relationLoaded('province') && $person->province !== null
                ? ['id' => $person->province->id, 'name' => $person->province->nama]
                : null,
            'regency_id' => $person?->id_kabupaten,
            'regency' => $person instanceof MasterPersonIndex && $person->relationLoaded('regency') && $person->regency !== null
                ? [
                    'id' => $person->regency->id,
                    'name' => $person->regency->nama,
                    'is_active' => $person->regency->status === 1,
                ]
                : null,
            'district_id' => $person?->id_kecamatan,
            'district' => $person instanceof MasterPersonIndex && $person->relationLoaded('district') && $person->district !== null
                ? [
                    'id' => $person->district->id,
                    'name' => $person->district->nama,
                    'is_active' => $person->district->status === 1,
                ]
                : null,
            'village_id' => $person?->id_kelurahan !== null && $person->id_kelurahan !== '' ? (int) $person->id_kelurahan : null,
            'village' => $person instanceof MasterPersonIndex && $person->relationLoaded('village') && $person->village !== null
                ? [
                    'id' => $person->village->id,
                    'name' => $person->village->nama,
                    'is_active' => $person->village->status === 1,
                ]
                : null,
            'position_id' => $this->id_jabatan,
            'profession' => $this->whenLoaded('position', fn (): ?string => $this->position?->jabatan),
            'position' => $this->whenLoaded('position', function (): ?array {
                if ($this->position === null) {
                    return null;
                }

                return [
                    'id' => $this->position->id,
                    'code' => $this->position->kode,
                    'name' => $this->position->jabatan,
                    'is_active' => $this->position->status === ActiveFlag::Active,
                ];
            }),
            'signature_url' => $signatureUrl,
            'has_signature' => $signatureUrl !== null,
            'is_active' => $this->status === ActiveFlag::Active,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }

    private function resolveSignatureUrl(): ?string
    {
        $path = $this->ttd;
        if ($path === null || trim($path) === '') {
            return null;
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://') || str_starts_with($path, 'data:')) {
            return $path;
        }

        return Storage::disk('public')->url($path);
    }
}
