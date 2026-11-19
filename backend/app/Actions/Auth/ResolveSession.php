<?php

namespace App\Actions\Auth;

use App\Models\Access\Menu;
use App\Models\Auth\AccessToken;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;

/**
 * Menyusun data sesi user yang sedang login: grup aktif, semua grup, dan menu.
 *
 * Grup dicek ulang setiap kali, karena admin bisa mencabut keanggotaan
 * atau menonaktifkan grup setelah token diterbitkan.
 */
final class ResolveSession
{
    public function handle(User $user, AccessToken $token): AuthSession
    {
        $memberships = $user->memberships()->usable()->with('group:id,nama')->orderBy('id')->get();
        $active = $memberships->firstWhere('id_user_group', $token->active_group_id);

        if ($active === null) {
            throw new AuthorizationException('Grup akses sesi ini sudah tidak berlaku. Silakan login ulang.');
        }

        $menus = Menu::query()->visibleTo($active->id_user_group)->get();

        return new AuthSession($user, $token, $active, $memberships, $menus);
    }
}
