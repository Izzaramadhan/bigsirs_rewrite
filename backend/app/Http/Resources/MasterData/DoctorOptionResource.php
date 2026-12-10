<?php

namespace App\Http\Resources\MasterData;

use App\Enums\ActiveFlag;
use App\Models\MasterData\Doctor;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class DoctorOptionResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        /** @var Doctor $doctor */
        $doctor = $this->resource;

        $name = $doctor->person?->nama;
        $specializationName = $doctor->specialization?->nama_spesialisasi;

        return [
            'id' => $doctor->id,
            'name' => $name,
            'label' => ($name !== null && $specializationName !== null && $specializationName !== '')
                ? "{$name} — {$specializationName}"
                : $name,
            'specialization_id' => $doctor->id_spesialisasi,
            'specialization_name' => $doctor->specialization?->nama_spesialisasi,
            'specialization' => $doctor->specialization === null ? null : [
                'id' => $doctor->specialization->id,
                'code' => $doctor->specialization->kode,
                'name' => $doctor->specialization->nama_spesialisasi,
                'title' => $doctor->specialization->title,
            ],
            'str_number' => $doctor->no_str,
            'sip_number' => $doctor->sip,
            'bpjs_dpjp_code' => $doctor->kode_dpjp,
            'is_active' => $doctor->status === ActiveFlag::Active,
        ];
    }
}
