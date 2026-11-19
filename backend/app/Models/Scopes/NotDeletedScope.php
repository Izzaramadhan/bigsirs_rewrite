<?php

namespace App\Models\Scopes;

use App\Enums\DeletedMarker;
use App\Models\Contracts\MarksDeletedRows;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;
use Illuminate\Database\Query\Builder as QueryBuilder;

/**
 * Menyaring baris yang sudah dihapus dan mengubah delete() di query builder jadi soft delete.
 *
 * @template TModel of Model
 *
 * @implements Scope<TModel>
 */
final class NotDeletedScope implements Scope
{
    /**
     * @param  Builder<covariant TModel>  $builder
     * @param  TModel  $model
     */
    public function apply(Builder $builder, Model $model): void
    {
        if ($model instanceof MarksDeletedRows) {
            self::constrain($builder->getQuery(), $model->qualifyColumn($model->getDeletedAtColumn()), $model->deletedMarker());
        }
    }

    /**
     * Tambahkan syarat "belum dihapus" ke query apa pun (juga dipakai rule validasi).
     */
    public static function constrain(QueryBuilder $query, string $column, DeletedMarker $marker): void
    {
        match ($marker) {
            DeletedMarker::ZeroDate => $query->where(
                fn (QueryBuilder $query) => $query->where($column, DeletedMarker::ZERO)->orWhereNull($column),
            ),
            DeletedMarker::Null => $query->whereNull($column),
            DeletedMarker::None => null,
        };
    }

    /**
     * @param  Builder<*>  $builder
     */
    public function extend(Builder $builder): void
    {
        $builder->onDelete(function (Builder $builder): int {
            $model = $builder->getModel();

            return $model instanceof MarksDeletedRows
                ? $builder->update($model->softDeleteColumns())
                : $builder->toBase()->delete();
        });
    }
}
