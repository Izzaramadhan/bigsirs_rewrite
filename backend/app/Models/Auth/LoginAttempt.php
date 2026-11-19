<?php

namespace App\Models\Auth;

use App\Enums\LoginFailureReason;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Catatan setiap percobaan login, berhasil maupun gagal.
 *
 * @property int $id
 * @property int|null $user_id
 * @property string $username
 * @property string $ip_address
 * @property string|null $user_agent
 * @property bool $succeeded
 * @property LoginFailureReason|null $failure_reason
 */
#[Fillable(['user_id', 'username', 'ip_address', 'user_agent', 'succeeded', 'failure_reason'])]
final class LoginAttempt extends Model
{
    public const UPDATED_AT = null;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'succeeded' => 'boolean',
            'failure_reason' => LoginFailureReason::class,
        ];
    }
}
