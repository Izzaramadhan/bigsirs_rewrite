<?php

namespace Tests\Support;

use App\Models\Access\GroupMembership;
use App\Models\Access\GroupMenu;
use App\Models\Access\Menu;
use App\Models\Access\UserGroup;
use App\Models\Auth\AccessToken;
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

    /**
     * Login-kan user di test dengan grup aktif yang punya menu-menu ini.
     *
     * Pengganti Sanctum::actingAs() untuk endpoint fitur: token tiruan Sanctum
     * tidak punya grup aktif, jadi middleware menu akan selalu menolaknya.
     *
     * @param  array<int, string>  $menus  link_modul yang boleh dibuka, mis. ['masterdata/kamar/']
     */
    public static function signIn(User $user, array $menus = [], ?UserGroup $group = null): UserGroup
    {
        $group = self::giveGroup(
            $user,
            $group,
            default: true,
            menus: array_map(fn (string $link) => Menu::factory()->create(['link_modul' => $link]), $menus),
        );

        /** @var AccessToken $token */
        $token = $user->createToken('test')->accessToken;
        $token->forceFill(['active_group_id' => $group->id])->save();

        test()->actingAs($user->withAccessToken($token), 'sanctum');

        return $group;
    }
}
