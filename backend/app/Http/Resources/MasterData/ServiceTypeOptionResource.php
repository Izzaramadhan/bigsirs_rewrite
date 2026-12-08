<?php

namespace App\Http\Resources\MasterData;

use App\Models\MasterData\ServiceType;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class ServiceTypeOptionResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        /** @var ServiceType $serviceType */
        $serviceType = $this->resource;

        return [
            'id' => $serviceType->id,
            'name' => (string) ($serviceType->nama ?? ''),
            'type' => ($serviceType->tipe === null || $serviceType->tipe === '') ? null : $serviceType->tipe,
        ];
    }
}
