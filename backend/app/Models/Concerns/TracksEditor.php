<?php

namespace App\Models\Concerns;

use App\Support\Editor;
use Illuminate\Database\Eloquent\Model;

/**
 * Mengisi kolom pengubah (id_user) dan waktu ubah (updated_at) setiap kali disimpan.
 *
 * Banyak tabel SIMRS punya updated_at NOT NULL tanpa default, jadi kolom itu
 * harus diisi aplikasi, termasuk saat insert. Override editorColumn() atau
 * touchedAtColumn() (kembalikan null) kalau tabelnya berbeda.
 *
 * Di tabel yang kolom id_user-nya berarti hal lain (misalnya tbl_user_privileges,
 * di mana id_user adalah anggota grup), override editorColumn() agar mengembalikan null.
 *
 * @mixin Model
 */
trait TracksEditor
{
    public static function bootTracksEditor(): void
    {
        static::saving(function (Model $model): void {
            /** @var Model&self $model */
            $model->forceFill($model->editorColumns());
        });
    }

    public function editorColumn(): ?string
    {
        return 'id_user';
    }

    public function touchedAtColumn(): ?string
    {
        return 'updated_at';
    }

    /**
     * @return array<string, mixed>
     */
    public function editorColumns(): array
    {
        $columns = [];

        if ($column = $this->editorColumn()) {
            $columns[$column] = Editor::id();
        }

        if ($column = $this->touchedAtColumn()) {
            $columns[$column] = $this->freshTimestampString();
        }

        return $columns;
    }
}
