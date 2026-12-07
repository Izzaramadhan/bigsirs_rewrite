<?php

namespace App\Http\Resources\MasterData;

use App\Models\MasterData\FollowUpHandling;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin FollowUpHandling */
final class FollowUpHandlingResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->nama,
            'inacbg_code' => $this->kode_inacbg,
            'is_active' => $this->isActive(),
            'status' => $this->status,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
