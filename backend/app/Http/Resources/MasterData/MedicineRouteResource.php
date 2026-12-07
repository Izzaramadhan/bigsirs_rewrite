<?php

namespace App\Http\Resources\MasterData;

use App\Models\MasterData\MedicineRoute;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin MedicineRoute */
final class MedicineRouteResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->rute_obat,
            'object_code' => ($this->obj_id === null || $this->obj_id === '') ? null : $this->obj_id,
            'is_active' => $this->isActive(),
            'status' => $this->status,
            'created_at' => $this->create_time,
            'updated_at' => $this->update_time,
        ];
    }
}
