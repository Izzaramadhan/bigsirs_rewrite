<?php

namespace App\Http\Resources\MasterData;

use App\Models\MasterData\Icd9Cm;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Icd9Cm */
final class Icd9CmResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->kode,
            'name' => $this->nama,
            'inacbg_code' => ($this->kode_inacbg === null || $this->kode_inacbg === '') ? null : $this->kode_inacbg,
            'inacbg_name' => ($this->deskripsi_inacbg === null || $this->deskripsi_inacbg === '') ? null : $this->deskripsi_inacbg,
            'class_1_tariff' => $this->tarif_kelas1,
            'class_2_tariff' => $this->tarif_kelas2,
            'class_3_tariff' => $this->tarif_kelas3,
            'outpatient_tariff' => $this->tarif_rawat_jalan,
            'is_active' => $this->status === 1,
            'status' => $this->status,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
