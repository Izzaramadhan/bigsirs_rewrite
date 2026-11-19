<?php

namespace App\Models\Auth;

use Illuminate\Database\Eloquent\Attributes\Table;
use Laravel\Sanctum\PersonalAccessToken;

/**
 * Token login Sanctum, ditambah grup akses yang sedang aktif di sesi ini.
 *
 * @property int|null $active_group_id
 */
#[Table('personal_access_tokens')]
final class AccessToken extends PersonalAccessToken
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            ...parent::casts(),
            'active_group_id' => 'integer',
        ];
    }
}
