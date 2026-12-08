<?php

namespace App\Http\Resources\MasterData;

use App\Models\MasterData\Education;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class EducationOptionResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        /** @var Education $education */
        $education = $this->resource;

        return [
            'id' => $education->id,
            'name' => $education->pendidikan,
        ];
    }
}
