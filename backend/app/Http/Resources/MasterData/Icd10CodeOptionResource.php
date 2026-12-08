<?php

namespace App\Http\Resources\MasterData;

use App\Models\MasterData\Icd10Code;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class Icd10CodeOptionResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        /** @var Icd10Code $icd10 */
        $icd10 = $this->resource;

        return [
            'id' => $icd10->id,
            'code' => $icd10->code,
            'name' => $icd10->nama,
            'english_name' => ($icd10->nama_en === null || $icd10->nama_en === '') ? null : $icd10->nama_en,
            'inacbg_code' => ($icd10->kode_inacbg === null || $icd10->kode_inacbg === '') ? null : $icd10->kode_inacbg,
            'is_medical_history' => $icd10->isMedicalHistory(),
            'is_active' => $icd10->isActive(),
        ];
    }
}
