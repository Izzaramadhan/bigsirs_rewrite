<?php

namespace App\Models;

use App\Enums\ActiveFlag;
use App\Models\Access\GroupMembership;
use App\Models\Concerns\HasDeletedMarker;
use App\Models\Concerns\TracksEditor;
use App\Models\Contracts\MarksDeletedRows;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;

/**
 * User aplikasi (tabel tbl_user).
 *
 * Catatan skema: username tidak unik di database, password bukan bcrypt
 * (lihat PasswordVerifier), dan deleted_at '0000-00-00 00:00:00' berarti aktif.
 *
 * @property int $id
 * @property int|null $id_pegawai
 * @property string $nama
 * @property string $username
 * @property string $password
 * @property ActiveFlag $status
 */
#[Table('tbl_user', timestamps: false)]
#[Fillable(['id_pegawai', 'nama', 'username', 'password', 'status'])]
#[Hidden(['password'])]
final class User extends Authenticatable implements MarksDeletedRows
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasDeletedMarker, HasFactory, TracksEditor;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ActiveFlag::class,
        ];
    }

    /**
     * Keanggotaan grup akses (tbl_user_privileges).
     *
     * @return HasMany<GroupMembership, $this>
     */
    public function memberships(): HasMany
    {
        return $this->hasMany(GroupMembership::class, 'id_user');
    }

    public function isActive(): bool
    {
        return $this->status === ActiveFlag::Active && ! $this->isDeleted();
    }

    /**
     * Tabel tbl_user tidak punya kolom remember_token; API ini memakai token Sanctum.
     */
    public function getRememberTokenName(): string
    {
        return '';
    }
}
