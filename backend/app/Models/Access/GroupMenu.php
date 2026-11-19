<?php

namespace App\Models\Access;

use App\Models\Concerns\HasDeletedMarker;
use App\Models\Concerns\TracksEditor;
use App\Models\Contracts\MarksDeletedRows;
use Database\Factories\Access\GroupMenuFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Menu yang boleh diakses sebuah grup (tabel tbl_user_access_privileges).
 *
 * @property int $id
 * @property int $id_user_group
 * @property int $id_modul
 * @property int $status
 */
#[Table('tbl_user_access_privileges', timestamps: false)]
#[Fillable(['id_user_group', 'id_modul', 'status'])]
final class GroupMenu extends Model implements MarksDeletedRows
{
    /** @use HasFactory<GroupMenuFactory> */
    use HasDeletedMarker, HasFactory, TracksEditor;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'id_user_group' => 'integer',
            'id_modul' => 'integer',
            'status' => 'integer',
        ];
    }
}
