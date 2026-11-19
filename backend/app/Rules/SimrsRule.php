<?php

namespace App\Rules;

use App\Models\Contracts\MarksDeletedRows;
use App\Models\Scopes\NotDeletedScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Builder;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;
use Illuminate\Validation\Rules\Unique;

/**
 * Rule exists/unique untuk tabel SIMRS yang mengabaikan baris terhapus.
 *
 * Pengganti foreign key dan unique constraint yang tidak ada di skema. Cara tabel
 * menandai baris terhapus (tanggal nol, NULL, atau tanpa penanda) dibaca dari
 * model, jadi aturannya selalu sama dengan query model itu sendiri.
 *
 *     'ward_id' => ['required', 'integer', SimrsRule::exists(Ward::class)],
 *     'code'    => ['required', 'string', 'max:10', SimrsRule::unique(Room::class, 'kode')->ignore($this->route('room'))],
 *
 * Hasilnya rule bawaan Laravel, jadi syarat tambahan tetap bisa dirangkai:
 *
 *     SimrsRule::exists(Ward::class)->where('status', '1')   // bangsal harus aktif juga
 */
final class SimrsRule
{
    /**
     * Nilai harus ada di tabel model dan barisnya belum dihapus.
     *
     * @param  class-string<Model>  $model
     * @param  string|null  $column  kolom di tabel model; bawaannya primary key
     */
    public static function exists(string $model, ?string $column = null): Exists
    {
        $instance = new $model;

        return Rule::exists(self::table($instance), $column ?? $instance->getKeyName())
            ->where(fn (Builder $query) => self::notDeleted($query, $instance));
    }

    /**
     * Nilai belum dipakai baris lain yang belum dihapus.
     * Untuk update, rangkai ->ignore($model) supaya baris itu sendiri tidak dihitung.
     *
     * @param  class-string<Model>  $model
     * @param  string  $column  kolom di tabel model, mis. 'kode'
     */
    public static function unique(string $model, string $column): Unique
    {
        $instance = new $model;

        return Rule::unique(self::table($instance), $column)
            ->where(fn (Builder $query) => self::notDeleted($query, $instance));
    }

    /**
     * Nama tabel (dengan koneksinya kalau model memakai koneksi lain) langsung dari model,
     * tidak bergantung pada tebakan Laravel dari nama class.
     */
    private static function table(Model $model): string
    {
        $connection = $model->getConnectionName();

        return $connection === null ? $model->getTable() : $connection.'.'.$model->getTable();
    }

    private static function notDeleted(Builder $query, Model $model): void
    {
        if ($model instanceof MarksDeletedRows) {
            NotDeletedScope::constrain($query, $model->getDeletedAtColumn(), $model->deletedMarker());
        }
    }
}
