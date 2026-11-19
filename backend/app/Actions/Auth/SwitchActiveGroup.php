<?php

namespace App\Actions\Auth;

use App\Models\Auth\AccessToken;
use App\Models\User;
use Illuminate\Validation\ValidationException;

final class SwitchActiveGroup
{
    public function handle(User $user, AccessToken $token, int $groupId): void
    {
        $isMember = $user->memberships()->usable()->where('id_user_group', $groupId)->exists();

        if (! $isMember) {
            throw ValidationException::withMessages(['group_id' => 'Grup akses ini tidak dimiliki akun Anda.']);
        }

        $token->forceFill(['active_group_id' => $groupId])->save();
    }
}
