<?php

namespace App\Http\Resources\MasterData;

use App\Models\MasterData\Icd10Code;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Icd10Code */
final class Icd10CodeResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'code_root' => ($this->code_root === null || $this->code_root === '') ? null : $this->code_root,
            'name' => $this->nama,
            'english_name' => ($this->nama_en === null || $this->nama_en === '') ? null : $this->nama_en,
            'description' => ($this->deskripsi === null || $this->deskripsi === '') ? null : $this->deskripsi,
            'is_medical_history' => $this->isMedicalHistory(),
            'inacbg_code' => ($this->kode_inacbg === null || $this->kode_inacbg === '') ? null : $this->kode_inacbg,
            'inacbg_name' => ($this->deskripsi_inacbg === null || $this->deskripsi_inacbg === '') ? null : $this->deskripsi_inacbg,
            'class_1_tariff' => $this->tarif_kelas1,
            'class_2_tariff' => $this->tarif_kelas2,
            'class_3_tariff' => $this->tarif_kelas3,
            'outpatient_tariff' => $this->tarif_rawat_jalan,
            'is_active' => $this->isActive(),
            'status' => $this->status->value,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
