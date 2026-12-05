<?php

namespace App\Http\Resources\MasterData;

use App\Models\MasterData\ServiceType;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin ServiceType */
final class ServiceTypeResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $rawCreated = $this->getRawOriginal('created_at');

        return [
            'id' => $this->id,
            'name' => (string) ($this->nama ?? ''),
            'type' => ($this->tipe === null || $this->tipe === '') ? null : $this->tipe,
            'is_active' => $this->isActive(),
            'created_at' => is_string($rawCreated) && str_starts_with($rawCreated, '0000-00-00')
                ? null
                : $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
