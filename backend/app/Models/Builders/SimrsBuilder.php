<?php

namespace App\Models\Builders;

use App\Models\Scopes\NotDeletedScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use LogicException;

/**
 * Query builder untuk tabel SIMRS: hapus permanen dilarang.
 *
 * delete() sudah diubah jadi soft delete oleh NotDeletedScope.
 *
 * @template TModel of Model
 *
 * @extends Builder<TModel>
 */
class SimrsBuilder extends Builder
{
    public function forceDelete(): never
    {
        throw new LogicException('Hapus permanen dilarang di database SIMRS. Gunakan delete() (soft delete).');
    }

    /**
     * Sertakan baris yang sudah dihapus.
     *
     * @return $this
     */
    public function withDeleted(): static
    {
        return $this->withoutGlobalScope(NotDeletedScope::class);
    }
}
