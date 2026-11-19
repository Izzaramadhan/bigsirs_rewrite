<?php

use App\Enums\LoginFailureReason;
use App\Models\Access\UserGroup;
use App\Models\Auth\AccessToken;
use App\Models\Auth\LoginAttempt;
use App\Models\User;
use Database\Factories\UserFactory;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Tests\Support\Auth;

function login(array $payload): TestResponse
{
    return test()->postJson(route('v1.auth.login'), $payload);
}

it('login dengan password md5 dan mengembalikan token serta sesi grup default', function () {
    $user = User::factory()->create(['username' => 'perawat01']);
    Auth::giveGroup($user);
    $default = Auth::giveGroup($user, default: true);

    $response = login(['username' => 'perawat01', 'password' => UserFactory::PASSWORD]);

    $response->assertOk()
        ->assertJsonPath('token_type', 'Bearer')
        ->assertJsonPath('data.user.id', $user->id)
        ->assertJsonPath('data.user.username', 'perawat01')
        ->assertJsonPath('data.active_group.id', $default->id)
        ->assertJsonCount(2, 'data.groups')
        ->assertJsonMissingPath('data.user.password');

    expect($response->json('token'))->toBeString()->not->toBeEmpty();
    expect(AccessToken::sole()->active_group_id)->toBe($default->id);
    expect(LoginAttempt::sole())
        ->succeeded->toBeTrue()
        ->user_id->toBe($user->id);
});

it('login dengan password sha1', function () {
    $user = User::factory()->withSha1Password()->create(['username' => 'kasir01']);
    Auth::giveGroup($user);

    login(['username' => 'kasir01', 'password' => UserFactory::PASSWORD])->assertOk();
});

it('memakai grup pertama kalau tidak ada grup default', function () {
    $user = User::factory()->create(['username' => 'farmasi01']);
    $first = Auth::giveGroup($user);
    Auth::giveGroup($user);

    login(['username' => 'farmasi01', 'password' => UserFactory::PASSWORD])
        ->assertJsonPath('data.active_group.id', $first->id);
});

it('memberi token yang kedaluwarsa sesuai konfigurasi', function () {
    config(['sanctum.expiration' => 480]);
    $user = User::factory()->create(['username' => 'dokter01']);
    Auth::giveGroup($user);

    login(['username' => 'dokter01', 'password' => UserFactory::PASSWORD])->assertOk();

    expect(AccessToken::sole()->expires_at->diffInMinutes(now(), absolute: true))->toEqualWithDelta(480, 1);
});

it('menolak password salah dengan pesan umum dan mencatatnya', function () {
    $user = User::factory()->create(['username' => 'admin01']);
    Auth::giveGroup($user);

    login(['username' => 'admin01', 'password' => 'salah'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['username' => 'Username atau password salah.']);

    expect(AccessToken::count())->toBe(0);
    expect(LoginAttempt::sole())
        ->succeeded->toBeFalse()
        ->failure_reason->toBe(LoginFailureReason::InvalidCredentials);
});

it('menolak username yang tidak ada dengan pesan yang sama', function () {
    login(['username' => 'tidakada', 'password' => 'apapun'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['username' => 'Username atau password salah.']);
});

it('menolak user nonaktif dengan pesan yang sama', function () {
    $user = User::factory()->inactive()->create(['username' => 'nonaktif']);
    Auth::giveGroup($user);

    login(['username' => 'nonaktif', 'password' => UserFactory::PASSWORD])
        ->assertJsonValidationErrors(['username' => 'Username atau password salah.']);

    expect(LoginAttempt::sole()->failure_reason)->toBe(LoginFailureReason::Inactive);
});

it('menolak user yang sudah dihapus', function () {
    $user = User::factory()->create(['username' => 'terhapus']);
    Auth::giveGroup($user);
    $user->delete();

    login(['username' => 'terhapus', 'password' => UserFactory::PASSWORD])
        ->assertJsonValidationErrors(['username' => 'Username atau password salah.']);
});

it('memilih user yang passwordnya cocok kalau username ganda', function () {
    User::factory()->create(['username' => 'ganda', 'password' => hash('md5', 'lain')]);
    $user = User::factory()->create(['username' => 'ganda']);
    Auth::giveGroup($user);

    login(['username' => 'ganda', 'password' => UserFactory::PASSWORD])
        ->assertJsonPath('data.user.id', $user->id);
});

it('menolak user tanpa grup akses yang aktif', function () {
    $user = User::factory()->create(['username' => 'tanpagrup']);
    Auth::giveGroup($user, UserGroup::factory()->inactive()->create());

    login(['username' => 'tanpagrup', 'password' => UserFactory::PASSWORD])
        ->assertJsonValidationErrors(['username' => 'Akun ini belum punya grup akses. Hubungi admin.']);

    expect(LoginAttempt::sole()->failure_reason)->toBe(LoginFailureReason::NoGroup);
});

it('login ke grup yang dipilih', function () {
    $user = User::factory()->create(['username' => 'multigrup']);
    Auth::giveGroup($user, default: true);
    $chosen = Auth::giveGroup($user);

    login(['username' => 'multigrup', 'password' => UserFactory::PASSWORD, 'group_id' => $chosen->id])
        ->assertJsonPath('data.active_group.id', $chosen->id);
});

it('menolak grup yang bukan milik user', function () {
    $user = User::factory()->create(['username' => 'bukanmilik']);
    Auth::giveGroup($user);
    $other = UserGroup::factory()->create();

    login(['username' => 'bukanmilik', 'password' => UserFactory::PASSWORD, 'group_id' => $other->id])
        ->assertJsonValidationErrors(['group_id']);

    expect(AccessToken::count())->toBe(0);
});

it('memvalidasi input wajib', function () {
    login([])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['username', 'password']);
});

it('membatasi percobaan login per username', function () {
    foreach (range(1, 5) as $ignored) {
        login(['username' => 'diserang', 'password' => 'salah'])->assertUnprocessable();
    }

    login(['username' => 'diserang', 'password' => 'salah'])->assertTooManyRequests();
});

it('tidak menulis apa pun ke tbl_user saat login', function () {
    $user = User::factory()->create(['username' => 'readonly']);
    Auth::giveGroup($user);
    $before = DB::table('tbl_user')->where('id', $user->id)->first();

    login(['username' => 'readonly', 'password' => UserFactory::PASSWORD])->assertOk();

    expect(DB::table('tbl_user')->where('id', $user->id)->first())->toEqual($before);
});
