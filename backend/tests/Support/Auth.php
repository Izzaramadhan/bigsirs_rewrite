<?php

namespace Tests\Support;

use App\Models\Access\GroupMembership;
use App\Models\Access\GroupMenu;
use App\Models\Access\Menu;
use App\Models\Access\UserGroup;
use App\Models\User;

/**
 * Penyusun data akses untuk test auth: user, grup, dan menu.
 */
final class Auth
{
    /**
     * Beri user satu grup beserta menu-menunya.
     *
     * @param  array<int, Menu>  $menus
     */
    public static function giveGroup(User $user, ?UserGroup $group = null, bool $default = false, array $menus = []): UserGroup
    {
        $group ??= UserGroup::factory()->create();

        GroupMembership::factory()->create([
            'id_user' => $user->id,
            'id_user_group' => $group->id,
            'is_default' => $default,
        ]);

        foreach ($menus as $menu) {
            GroupMenu::factory()->create(['id_user_group' => $group->id, 'id_modul' => $menu->id]);
        }

        return $group;
    }
}
