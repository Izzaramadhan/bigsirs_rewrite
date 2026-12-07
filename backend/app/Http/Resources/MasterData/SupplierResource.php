<?php

namespace App\Http\Resources\MasterData;

use App\Models\MasterData\Supplier;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Supplier */
final class SupplierResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->nama,
            'phone' => ($this->telp === null || $this->telp === '') ? null : $this->telp,
            'address' => ($this->alamat === null || $this->alamat === '') ? null : $this->alamat,
            'is_active' => $this->isActive(),
            'status' => $this->status,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
