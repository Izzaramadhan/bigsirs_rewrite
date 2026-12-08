<?php

namespace App\Http\Resources\MasterData;

use App\Models\MasterData\Occupation;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class OccupationOptionResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        /** @var Occupation $occupation */
        $occupation = $this->resource;

        return [
            'id' => $occupation->id,
            'name' => $occupation->pekerjaan,
        ];
    }
}
