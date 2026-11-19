<?php

namespace App\Models\Concerns;

use App\Enums\DeletedMarker;
use App\Models\Builders\SimrsBuilder;
use App\Models\Contracts\MarksDeletedRows;
use App\Models\Scopes\NotDeletedScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Builder;
use LogicException;

/**
 * Soft delete versi SIMRS.
 *
 * - Query otomatis hanya mengambil baris aktif (lihat NotDeletedScope).
 * - Saat insert ke tabel bertipe ZeroDate, deleted_at diisi '0000-00-00 00:00:00'
 *   karena kolomnya NOT NULL tanpa default.
 * - delete() mengisi deleted_at; forceDelete() dilarang karena sebagian FK di skema
 *   memakai ON DELETE CASCADE.
 *
 * Model yang memakai trait ini wajib implements MarksDeletedRows.
 * Override deletedMarker() di model kalau tabelnya memakai NULL atau tidak punya penanda.
 *
 * @mixin Model
 */
trait HasDeletedMarker
{
    public static function bootHasDeletedMarker(): void
    {
        static::addGlobalScope(new NotDeletedScope);

        static::creating(function (MarksDeletedRows&Model $model): void {
            $column = $model->getDeletedAtColumn();

            if ($model->deletedMarker() === DeletedMarker::ZeroDate && $model->getAttribute($column) === null) {
                $model->setAttribute($column, DeletedMarker::ZERO);
            }
        });
    }

    /**
     * Builder yang melarang forceDelete() pada query (method bawaan Eloquent tidak bisa ditimpa macro).
     *
     * @param  Builder  $query
     * @return SimrsBuilder<$this>
     */
    public function newEloquentBuilder($query): SimrsBuilder
    {
        return (new SimrsBuilder($query))->setModel($this);
    }

    public function deletedMarker(): DeletedMarker
    {
        return DeletedMarker::ZeroDate;
    }

    public function getDeletedAtColumn(): string
    {
        return 'deleted_at';
    }

    public function isDeleted(): bool
    {
        $value = $this->getRawOriginal($this->getDeletedAtColumn());

        return match ($this->deletedMarker()) {
            DeletedMarker::ZeroDate => $value !== null && ! str_starts_with((string) $value, '0000-00-00'),
            DeletedMarker::Null => $value !== null,
            DeletedMarker::None => false,
        };
    }

    /**
     * Kolom yang diisi saat soft delete.
     *
     * @return array<string, mixed>
     */
    public function softDeleteColumns(): array
    {
        if ($this->deletedMarker() === DeletedMarker::None) {
            throw new LogicException(sprintf('Tabel %s tidak punya penanda hapus; hapus data dilarang.', $this->getTable()));
        }

        return [
            $this->getDeletedAtColumn() => $this->freshTimestampString(),
            ...$this->editorColumns(),
        ];
    }

    /**
     * Kolom pengubah yang ikut diisi saat soft delete. Biasanya disediakan
     * TracksEditor; tabel tanpa kolom pengubah cukup mengembalikan [].
     *
     * @return array<string, mixed>
     */
    abstract public function editorColumns(): array;

    public function forceDelete(): never
    {
        throw new LogicException('Hapus permanen dilarang di database SIMRS. Gunakan delete() (soft delete).');
    }

    protected function performDeleteOnModel(): void
    {
        $columns = $this->softDeleteColumns();

        $this->setKeysForSaveQuery($this->newModelQuery())->toBase()->update($columns);

        $this->forceFill($columns)->syncOriginalAttributes(array_keys($columns));
    }
}
