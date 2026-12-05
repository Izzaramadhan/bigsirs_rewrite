<?php

namespace App\Http\Resources\MasterData;

use App\Enums\ActiveFlag;
use App\Models\MasterData\Doctor;
use App\Models\MasterData\MasterPersonIndex;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

/** @mixin Doctor */
final class DoctorResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $signatureUrl = $this->resolveSignatureUrl();
        $ihsNumber = $this->ihs_id ?: $this->whenLoaded('person', fn () => $this->person?->ihs_id);

        return [
            'id' => $this->id,
            'mpi_id' => $this->id_mpi,
            'employee_id' => $this->id_mpi,
            'name' => $this->whenLoaded('person', fn () => $this->person?->nama),
            'national_id' => $this->whenLoaded('person', fn () => $this->person?->no_ktp !== null ? (string) $this->person->no_ktp : null),
            'specialization_id' => $this->id_spesialisasi,
            'specialization_name' => $this->whenLoaded('specialization', fn () => $this->specialization?->nama_spesialisasi),
            'specialization' => $this->whenLoaded('specialization', function (): ?array {
                if ($this->specialization === null) {
                    return null;
                }

                return [
                    'id' => $this->specialization->id,
                    'code' => $this->specialization->kode,
                    'name' => $this->specialization->nama_spesialisasi,
                    'title' => $this->specialization->title,
                    'is_active' => $this->specialization->status === ActiveFlag::Active,
                ];
            }),
            'str_number' => $this->no_str,
            'sip_number' => $this->sip,
            'sip_valid_until' => $this->masa_berlaku?->format('Y-m-d'),
            'bpjs_dpjp_code' => $this->kode_dpjp,
            'ihs_number' => $ihsNumber,
            'queue_code' => $this->kode_antrian,
            'signature_url' => $signatureUrl,
            'has_signature' => $signatureUrl !== null,
            'is_active' => $this->status === ActiveFlag::Active,
            'person' => $this->whenLoaded('person', fn (): ?array => $this->formatPerson($this->person)),
            'professional' => [
                'specialization_id' => $this->id_spesialisasi,
                'specialization' => $this->whenLoaded('specialization', function (): ?array {
                    if ($this->specialization === null) {
                        return null;
                    }

                    return [
                        'id' => $this->specialization->id,
                        'code' => $this->specialization->kode,
                        'name' => $this->specialization->nama_spesialisasi,
                        'title' => $this->specialization->title,
                        'is_active' => $this->specialization->status === ActiveFlag::Active,
                    ];
                }),
                'str_number' => $this->no_str,
                'sip_number' => $this->sip,
                'sip_valid_until' => $this->masa_berlaku?->format('Y-m-d'),
                'bpjs_dpjp_code' => $this->kode_dpjp,
                'ihs_number' => $ihsNumber,
                'queue_code' => $this->kode_antrian,
                'is_active' => $this->status === ActiveFlag::Active,
            ],
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }

    /** @return array<string, mixed>|null */
    private function formatPerson(?MasterPersonIndex $person): ?array
    {
        if ($person === null) {
            return null;
        }

        $regencyData = $person->relationLoaded('regency') && $person->regency !== null
            ? ['id' => $person->regency->id, 'name' => $person->regency->nama, 'is_active' => $person->regency->status === 1]
            : null;

        return [
            'id' => $person->id,
            'national_id' => $person->no_ktp !== null ? (string) $person->no_ktp : null,
            'name' => $person->nama,
            'birth_place' => $person->tempat_lahir,
            'birth_date' => $person->tgl_lahir?->format('Y-m-d'),
            'gender' => $person->gender,
            'blood_type' => $person->gol_darah,
            'religion' => $person->agama,
            'marital_status' => $person->status_perkawinan,
            'nationality' => $person->kebangsaan,
            'allergies' => $person->alergi_lainnya ?? $person->alergi_obat,
            'address' => $person->alamat,
            'postal_code' => $person->kode_pos,
            'phone' => $person->no_hp === '' ? null : $person->no_hp,
            'email' => $person->email,
            'ihs_number' => $person->ihs_id ?: $this->ihs_id,
            'education_id' => $person->id_pendidikan,
            'education' => $person->relationLoaded('education') && $person->education !== null
                ? [
                    'id' => $person->education->id,
                    'name' => $person->education->pendidikan,
                    'is_active' => $person->education->status === ActiveFlag::Active,
                ]
                : null,
            'occupation_id' => $person->id_pekerjaan,
            'occupation' => $person->relationLoaded('occupation') && $person->occupation !== null
                ? [
                    'id' => $person->occupation->id,
                    'name' => $person->occupation->pekerjaan,
                    'is_active' => $person->occupation->status === ActiveFlag::Active,
                ]
                : null,
            'province_id' => $person->id_provinsi,
            'province' => $person->relationLoaded('province') && $person->province !== null
                ? ['id' => $person->province->id, 'name' => $person->province->nama]
                : null,
            'regency_id' => $person->id_kabupaten,
            'regency' => $regencyData,
            'city' => $regencyData,
            'district_id' => $person->id_kecamatan,
            'district' => $person->relationLoaded('district') && $person->district !== null
                ? ['id' => $person->district->id, 'name' => $person->district->nama, 'is_active' => $person->district->status === 1]
                : null,
            'village_id' => $person->id_kelurahan !== null && $person->id_kelurahan !== '' ? (int) $person->id_kelurahan : null,
            'village' => $person->relationLoaded('village') && $person->village !== null
                ? ['id' => $person->village->id, 'name' => $person->village->nama, 'is_active' => $person->village->status === 1]
                : null,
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
