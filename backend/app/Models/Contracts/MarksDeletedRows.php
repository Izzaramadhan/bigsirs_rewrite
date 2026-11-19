<?php

namespace App\Models\Contracts;

use App\Enums\DeletedMarker;

/**
 * Model SIMRS yang memakai soft delete berpenanda (lihat trait HasDeletedMarker).
 */
interface MarksDeletedRows
{
    public function deletedMarker(): DeletedMarker;

    public function getDeletedAtColumn(): string;

    /**
     * @return array<string, mixed>
     */
    public function softDeleteColumns(): array;
}
