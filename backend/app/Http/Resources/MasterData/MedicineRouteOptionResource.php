<?php

namespace App\Http\Resources\MasterData;

use App\Models\MasterData\MedicineRoute;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class MedicineRouteOptionResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        /** @var MedicineRoute $route */
        $route = $this->resource;

        return [
            'id' => $route->id,
            'name' => $route->rute_obat,
            'is_active' => $route->isActive(),
        ];
    }
}
