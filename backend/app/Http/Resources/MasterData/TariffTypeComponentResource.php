<?php

namespace App\Http\Resources\MasterData;

use App\Enums\ActiveFlag;
use App\Models\MasterData\TariffTypeComponent;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin TariffTypeComponent */
final class TariffTypeComponentResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'tariff_component_id' => $this->id_komponen,
            'percentage' => (float) ($this->persen ?? 0),
            'component' => $this->whenLoaded('component', function (): ?array {
                if ($this->component === null) {
                    return null;
                }

                return [
                    'id' => $this->component->id,
                    'code' => ($this->component->kode === null || $this->component->kode === '') ? null : $this->component->kode,
                    'name' => $this->component->nama,
                    'is_active' => $this->component->status === ActiveFlag::Active,
                ];
            }),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
