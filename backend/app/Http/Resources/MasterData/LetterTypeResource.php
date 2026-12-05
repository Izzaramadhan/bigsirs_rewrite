<?php

namespace App\Http\Resources\MasterData;

use App\Models\MasterData\LetterType;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin LetterType
 *
 * @property LetterType $resource
 */
final class LetterTypeResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $legacyResource = $this->resource->getAttribute('resource');

        return [
            'id' => $this->id,
            'name' => $this->nama,
            'description' => ($this->deskripsi === null || $this->deskripsi === '') ? null : $this->deskripsi,
            'legacy_resource' => is_string($legacyResource) && $legacyResource !== '' ? $legacyResource : null,
            'is_active' => $this->isActive(),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
