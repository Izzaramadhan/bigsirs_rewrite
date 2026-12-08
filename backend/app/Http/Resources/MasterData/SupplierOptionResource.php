<?php

namespace App\Http\Resources\MasterData;

use App\Models\MasterData\Supplier;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class SupplierOptionResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        /** @var Supplier $supplier */
        $supplier = $this->resource;

        return [
            'id' => $supplier->id,
            'name' => $supplier->nama,
            'phone' => ($supplier->telp === null || $supplier->telp === '') ? null : $supplier->telp,
            'address' => ($supplier->alamat === null || $supplier->alamat === '') ? null : $supplier->alamat,
            'is_active' => $supplier->isActive(),
        ];
    }
}
