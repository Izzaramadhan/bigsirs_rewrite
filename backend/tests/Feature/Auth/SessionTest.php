<?php

use App\Enums\ActiveFlag;
use App\Models\Access\GroupMembership;
use App\Models\Access\Menu;
use App\Models\Access\UserGroup;
use App\Models\Auth\AccessToken;
use App\Models\User;
use Database\Factories\UserFactory;
use Tests\Support\Auth;

/**
 * Login lewat endpoint dan kembalikan token mentahnya.
 */
function tokenFor(User $user, ?int $groupId = null): string
{
    return test()->postJson(route('v1.auth.login'), array_filter([
        'username' => $user->username,
        'password' => UserFactory::PASSWORD,
        'group_id' => $groupId,
    ]))->assertOk()->json('token');
}

it('menolak akses tanpa token', function () {
    $this->getJson(route('v1.auth.me'))->assertUnauthorized();
});

it('menampilkan user, grup, dan menu grup aktif yang urut', function () {
    $user = User::factory()->create();
    $second = Menu::factory()->create(['nama_modul' => 'Pendaftaran', 'order' => 2]);
    $first = Menu::factory()->create(['nama_modul' => 'Dashboard', 'order' => 1]);
    $inactive = Menu::factory()->inactive()->create(['order' => 3]);
    $deleted = Menu::factory()->create(['order' => 4]);
    $deleted->delete();
    $group = Auth::giveGroup($user, default: true, menus: [$second, $first, $inactive, $deleted]);
    Auth::giveGroup($user, menus: [Menu::factory()->create(['nama_modul' => 'Menu grup lain'])]);

    $this->withToken(tokenFor($user))
        ->getJson(route('v1.auth.me'))
        ->assertOk()
        ->assertJsonPath('data.user.id', $user->id)
        ->assertJsonPath('data.active_group.id', $group->id)
        ->assertJsonCount(2, 'data.groups')
        ->assertJsonPath('data.menus.*.name', ['Dashboard', 'Pendaftaran']);
});

it('pindah grup aktif dan menunya ikut berganti', function () {
    $user = User::factory()->create();
    Auth::giveGroup($user, default: true, menus: [Menu::factory()->create(['nama_modul' => 'Farmasi'])]);
    $other = Auth::giveGroup($user, menus: [Menu::factory()->create(['nama_modul' => 'Kasir'])]);
    $token = tokenFor($user);

    $this->withToken($token)
        ->putJson(route('v1.auth.active-group'), ['group_id' => $other->id])
        ->assertOk()
        ->assertJsonPath('data.active_group.id', $other->id)
        ->assertJsonPath('data.menus.*.name', ['Kasir']);

    expect(AccessToken::sole()->active_group_id)->toBe($other->id);
});

it('menolak pindah ke grup yang bukan milik user', function () {
    $user = User::factory()->create();
    Auth::giveGroup($user);
    $token = tokenFor($user);

    $this->withToken($token)
        ->putJson(route('v1.auth.active-group'), ['group_id' => UserGroup::factory()->create()->id])
        ->assertJsonValidationErrors(['group_id']);
});

it('menolak sesi yang grupnya dicabut setelah login', function () {
    $user = User::factory()->create();
    Auth::giveGroup($user);
    $token = tokenFor($user);

    GroupMembership::query()->where('id_user', $user->id)->delete();

    $this->withToken($token)
        ->getJson(route('v1.auth.me'))
        ->assertForbidden()
        ->assertJsonPath('message', 'Grup akses sesi ini sudah tidak berlaku. Silakan login ulang.');
});

it('menolak token milik user yang dinonaktifkan setelah login', function () {
    $user = User::factory()->create();
    Auth::giveGroup($user);
    $token = tokenFor($user);

    $user->update(['status' => ActiveFlag::Inactive]);

    $this->withToken($token)->getJson(route('v1.auth.me'))->assertUnauthorized();
});

it('menolak token yang sudah kedaluwarsa', function () {
    $user = User::factory()->create();
    Auth::giveGroup($user);
    $token = tokenFor($user);

    $this->travel(config('sanctum.expiration') + 1)->minutes();

    $this->withToken($token)->getJson(route('v1.auth.me'))->assertUnauthorized();
});

it('logout mencabut token', function () {
    $user = User::factory()->create();
    Auth::giveGroup($user);
    $token = tokenFor($user);

    $this->withToken($token)->postJson(route('v1.auth.logout'))->assertNoContent();

    expect(AccessToken::count())->toBe(0);
    $this->app['auth']->forgetGuards();
    $this->withToken($token)->getJson(route('v1.auth.me'))->assertUnauthorized();
});
