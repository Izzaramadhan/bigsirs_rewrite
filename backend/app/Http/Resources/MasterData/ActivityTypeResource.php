<?php

namespace App\Http\Resources\MasterData;

use App\Models\MasterData\ActivityType;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin ActivityType */
final class ActivityTypeResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'parent_id' => $this->parent_id,
            'parent' => $this->whenLoaded('parent', fn (): ?array => $this->parent !== null ? [
                'id' => $this->parent->id,
                'name' => $this->parent->nama,
            ] : null),
            'name' => $this->nama,
            'type' => ($this->tipe === null || $this->tipe === '') ? null : $this->tipe,
            'is_active' => $this->isActive(),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
