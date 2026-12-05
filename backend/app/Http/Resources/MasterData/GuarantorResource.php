<?php

namespace App\Http\Resources\MasterData;

use App\Models\MasterData\Guarantor;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Guarantor */
final class GuarantorResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->jenis_asuransi,
            'is_government' => $this->pemerintah,
            'inacbg_id' => $this->id_inacbg === '' ? null : $this->id_inacbg,
            'code' => ($this->kode === null || $this->kode === '') ? null : $this->kode,
            'type' => $this->type?->value,
            'is_active' => $this->status === 1,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
