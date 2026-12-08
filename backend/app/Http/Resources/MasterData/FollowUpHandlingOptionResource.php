<?php

namespace App\Http\Resources\MasterData;

use App\Models\MasterData\FollowUpHandling;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class FollowUpHandlingOptionResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        /** @var FollowUpHandling $handling */
        $handling = $this->resource;

        return [
            'id' => $handling->id,
            'name' => $handling->nama,
            'inacbg_code' => $handling->kode_inacbg,
            'is_active' => $handling->isActive(),
        ];
    }
}
