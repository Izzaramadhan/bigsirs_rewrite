<?php

namespace App\Http\Resources\MasterData;

use App\Models\MasterData\Guarantor;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class GuarantorOptionResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        /** @var Guarantor $guarantor */
        $guarantor = $this->resource;

        return [
            'id' => $guarantor->id,
            'name' => $guarantor->jenis_asuransi,
            'code' => ($guarantor->kode === null || $guarantor->kode === '') ? null : $guarantor->kode,
            'is_government' => $guarantor->pemerintah,
            'inacbg_id' => $guarantor->id_inacbg === '' ? null : $guarantor->id_inacbg,
            'type' => $guarantor->type?->value,
        ];
    }
}
