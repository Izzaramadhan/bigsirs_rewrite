<?php

namespace App\Http\Resources\MasterData;

use App\Models\MasterData\Icd9Cm;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class Icd9CmOptionResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        /** @var Icd9Cm $icd9 */
        $icd9 = $this->resource;

        return [
            'id' => $icd9->id,
            'code' => $icd9->kode,
            'name' => $icd9->nama,
            'inacbg_code' => ($icd9->kode_inacbg === null || $icd9->kode_inacbg === '') ? null : $icd9->kode_inacbg,
            'is_active' => $icd9->status === 1,
        ];
    }
}
