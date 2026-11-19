<?php

use App\Models\Access\GroupMembership;
use App\Models\Access\GroupMenu;
use App\Models\Access\Menu;
use App\Models\Access\UserGroup;
use App\Models\Auth\AccessToken;
use App\Models\User;
use App\Support\Auth\MenuAccess;
use Database\Factories\UserFactory;
use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Tests\Support\Auth;

beforeEach(function () {
    // Endpoint contoh yang dijaga menu Kamar, hanya ada di test ini.
    Route::middleware(['api', 'auth:sanctum', 'menu:masterdata/kamar/'])
        ->get('api/_test/kamar', fn () => response()->json(['ok' => true]));

    Route::middleware(['api', 'auth:sanctum', 'menu:masterdata/kamar/,masterdata/bed/'])
        ->get('api/_test/kamar-atau-bed', fn () => response()->json(['ok' => true]));
});

it('menolak tamu dengan 401', function () {
    $this->getJson('api/_test/kamar')->assertUnauthorized();
});

it('mengizinkan grup aktif yang punya menu itu', function () {
    Auth::signIn(User::factory()->create(), menus: ['masterdata/kamar/']);

    $this->getJson('api/_test/kamar')->assertOk();
});

it('menolak dengan 403 kalau grup aktif tidak punya menu itu', function () {
    Auth::signIn(User::factory()->create(), menus: ['masterdata/bed/']);

    $this->getJson('api/_test/kamar')
        ->assertForbidden()
        ->assertJsonPath('message', 'Grup aktif Anda tidak punya akses ke menu ini.');
});

it('hanya melihat grup aktif, bukan grup lain milik user', function () {
    $user = User::factory()->create();
    Auth::giveGroup($user, menus: [Menu::factory()->create(['link_modul' => 'masterdata/kamar/'])]);
    Auth::signIn($user, menus: ['pendaftaran/']);

    $this->getJson('api/_test/kamar')->assertForbidden();
});

it('mencocokkan link dengan atau tanpa garis miring di akhir', function (string $stored) {
    Auth::signIn(User::factory()->create(), menus: [$stored]);

    $this->getJson('api/_test/kamar')->assertOk();
})->with(['masterdata/kamar/', 'masterdata/kamar']);

it('cukup salah satu menu kalau route menyebut beberapa', function () {
    Auth::signIn(User::factory()->create(), menus: ['masterdata/bed/']);

    $this->getJson('api/_test/kamar-atau-bed')->assertOk();
});

it('menolak menu yang dinonaktifkan', function () {
    Auth::signIn(User::factory()->create(), menus: ['masterdata/kamar/']);
    Menu::query()->where('link_modul', 'masterdata/kamar/')->sole()->forceFill(['status' => 0])->save();

    $this->getJson('api/_test/kamar')->assertForbidden();
});

it('menolak hak menu yang dicabut setelah login', function () {
    $group = Auth::signIn(User::factory()->create(), menus: ['masterdata/kamar/']);
    GroupMenu::query()->where('id_user_group', $group->id)->sole()->delete();

    $this->getJson('api/_test/kamar')->assertForbidden();
});

it('menolak kalau user dikeluarkan dari grup setelah login', function () {
    $user = User::factory()->create();
    Auth::signIn($user, menus: ['masterdata/kamar/']);
    GroupMembership::query()->where('id_user', $user->id)->sole()->delete();

    $this->getJson('api/_test/kamar')->assertForbidden();
});

it('menolak kalau grupnya dinonaktifkan setelah login', function () {
    $group = Auth::signIn(User::factory()->create(), menus: ['masterdata/kamar/']);
    UserGroup::query()->whereKey($group->id)->sole()->forceFill(['status' => 0])->save();

    $this->getJson('api/_test/kamar')->assertForbidden();
});

it('menolak token yang tidak punya grup aktif', function () {
    $user = User::factory()->create();
    Auth::giveGroup($user, default: true, menus: [Menu::factory()->create(['link_modul' => 'masterdata/kamar/'])]);
    $token = $this->postJson(route('v1.auth.login'), [
        'username' => $user->username,
        'password' => UserFactory::PASSWORD,
    ])->json('token');

    AccessToken::query()->sole()->forceFill(['active_group_id' => null])->save();

    $this->withToken($token)->getJson('api/_test/kamar')->assertForbidden();
});

it('bekerja dengan token dari endpoint login', function () {
    $user = User::factory()->create();
    Auth::giveGroup($user, default: true, menus: [Menu::factory()->create(['link_modul' => 'masterdata/kamar/'])]);

    $token = $this->postJson(route('v1.auth.login'), [
        'username' => $user->username,
        'password' => UserFactory::PASSWORD,
    ])->json('token');

    $this->withToken($token)->getJson('api/_test/kamar')->assertOk();
});

it('menyamakan variasi penulisan link', function () {
    expect(MenuAccess::variants(['/masterdata/kamar/', 'masterdata/bed']))
        ->toBe(['masterdata/kamar', 'masterdata/kamar/', 'masterdata/bed', 'masterdata/bed/']);
});

it('setiap endpoint fitur wajib login dan menyebut menunya', function () {
    $unguarded = collect(Route::getRoutes()->getRoutes())
        ->filter(fn (RoutingRoute $route) => Str::startsWith($route->uri(), 'api/v1/')
            && ! Str::startsWith($route->uri(), 'api/v1/auth/'))
        ->reject(function (RoutingRoute $route) {
            $middleware = $route->gatherMiddleware();

            return in_array('auth:sanctum', $middleware, true)
                && collect($middleware)->contains(fn ($m) => is_string($m) && Str::startsWith($m, 'menu:'));
        })
        ->map(fn (RoutingRoute $route) => implode('|', $route->methods()).' '.$route->uri())
        ->values()
        ->all();

    expect($unguarded)->toBe([], 'Endpoint ini belum memakai auth:sanctum + menu:<link_modul> di routes/api.php');
});
