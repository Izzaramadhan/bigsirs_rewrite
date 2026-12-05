<?php

namespace App\Http\Resources\MasterData;

use App\Models\MasterData\ProcedureCategory;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin ProcedureCategory */
final class ProcedureCategoryResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => ($this->kode === null || $this->kode === '') ? null : $this->kode,
            'name' => $this->nama,
            'description' => $this->deskripsi === '' ? null : $this->deskripsi,
            'is_active' => $this->status === 1,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
