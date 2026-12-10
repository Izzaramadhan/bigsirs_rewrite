<?php

namespace App\Http\Resources\MasterData;

use App\Models\MasterData\ReferralSource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class ReferralSourceOptionResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        /** @var ReferralSource $source */
        $source = $this->resource;

        return [
            'id' => $source->id,
            'code' => ($source->kode === null || $source->kode === '') ? null : $source->kode,
            'name' => $source->nama,
            'is_inacbg' => (bool) ($source->is_inacbg ?? 0),
            'is_active' => $source->isActive(),
        ];
    }
}
