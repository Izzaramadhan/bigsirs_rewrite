<?php

namespace App\Models\Access;

use App\Models\Concerns\HasDeletedMarker;
use App\Models\Concerns\TracksEditor;
use App\Models\Contracts\MarksDeletedRows;
use App\Models\User;
use Database\Factories\Access\GroupMembershipFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Keanggotaan user dalam grup akses (tabel tbl_user_privileges).
 *
 * Di tabel ini id_user adalah ANGGOTA grup, bukan pengubah data, jadi
 * TracksEditor hanya mengisi updated_at (NOT NULL tanpa default), tidak id_user.
 * Satu user bisa punya beberapa grup; is_default menandai grup yang dipakai saat login.
 *
 * @property int $id
 * @property string $nama
 * @property int|null $id_user
 * @property int|null $id_user_group
 * @property int $status
 * @property bool $is_default
 * @property-read UserGroup|null $group
 */
#[Table('tbl_user_privileges', timestamps: false)]
#[Fillable(['nama', 'id_user', 'id_user_group', 'status', 'is_default'])]
final class GroupMembership extends Model implements MarksDeletedRows
{
    /** @use HasFactory<GroupMembershipFactory> */
    use HasDeletedMarker, HasFactory, TracksEditor;

    /** id_user di tabel ini adalah anggota grup, jangan ditimpa dengan pengubah. */
    public function editorColumn(): null
    {
        return null;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => 'integer',
            'is_default' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user');
    }

    /**
     * @return BelongsTo<UserGroup, $this>
     */
    public function group(): BelongsTo
    {
        return $this->belongsTo(UserGroup::class, 'id_user_group');
    }

    /**
     * Keanggotaan aktif yang grupnya juga aktif.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function usable(Builder $query): void
    {
        $query->where($this->qualifyColumn('status'), 1)
            ->whereHas('group', fn (Builder $group) => $group->where('status', 1));
    }
}
