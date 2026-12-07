<?php

namespace App\Http\Resources\MasterData;

use App\Models\MasterData\MedicationSigna;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin MedicationSigna */
final class MedicationSignaResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->nama,
            'is_active' => $this->isActive(),
            'status' => $this->status,
            'created_at' => $this->created_at,
            'updated_at' => ($this->updated_at === null || $this->updated_at === '') ? null : $this->updated_at,
        ];
    }
}
