<?php

namespace App\Http\Resources\MasterData;

use App\Models\MasterData\Warehouse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Warehouse */
final class WarehouseResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->kode,
            'name' => $this->nama,
        ];
    }
}
