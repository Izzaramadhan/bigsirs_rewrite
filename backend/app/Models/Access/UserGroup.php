<?php

namespace App\Models\Access;

use App\Models\Concerns\HasDeletedMarker;
use App\Models\Concerns\TracksEditor;
use App\Models\Contracts\MarksDeletedRows;
use Database\Factories\Access\UserGroupFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Grup akses (tabel tbl_user_group), setara "role".
 *
 * @property int $id
 * @property string $nama
 * @property string $deskripsi
 * @property int $status
 */
#[Table('tbl_user_group', timestamps: false)]
#[Fillable(['nama', 'deskripsi', 'status'])]
final class UserGroup extends Model implements MarksDeletedRows
{
    /** @use HasFactory<UserGroupFactory> */
    use HasDeletedMarker, HasFactory, TracksEditor;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => 'integer',
        ];
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where($this->qualifyColumn('status'), 1);
    }
}
