<?php

namespace App\Http\Resources\MasterData;

use App\Enums\ActiveFlag;
use App\Models\MasterData\ReportGroup;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class ReportGroupOptionResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        /** @var ReportGroup $group */
        $group = $this->resource;

        return [
            'id' => $group->id,
            'name' => (string) ($group->nama ?? ''),
            'description' => ($group->deskripsi === null || $group->deskripsi === '') ? null : $group->deskripsi,
            'type' => $group->type ?? $group->tipe,
            'is_active' => $group->status === ActiveFlag::Active,
        ];
    }
}
