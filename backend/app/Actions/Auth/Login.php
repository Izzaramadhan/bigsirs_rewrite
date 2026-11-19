<?php

namespace App\Actions\Auth;

use App\Enums\LoginFailureReason;
use App\Models\Access\GroupMembership;
use App\Models\Auth\AccessToken;
use App\Models\Auth\LoginAttempt;
use App\Models\User;
use App\Support\Auth\PasswordVerifier;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/**
 * Login dengan username + password tbl_user, lalu terbitkan token Sanctum.
 *
 * Sesi selalu terikat ke satu grup akses: grup yang diminta, grup default
 * (is_default), atau grup pertama yang dimiliki user.
 */
final class Login
{
    public function __construct(private readonly PasswordVerifier $passwords) {}

    public function handle(string $username, string $password, ?int $groupId, string $ipAddress, ?string $userAgent): IssuedToken
    {
        $attempt = fn (?User $user, ?LoginFailureReason $reason) => LoginAttempt::create([
            'user_id' => $user?->id,
            'username' => mb_substr($username, 0, 40),
            'ip_address' => $ipAddress,
            'user_agent' => $userAgent === null ? null : mb_substr($userAgent, 0, 255),
            'succeeded' => $reason === null,
            'failure_reason' => $reason,
        ]);

        $user = $this->findUser($username, $password);

        if ($user === null || ! $user->isActive()) {
            $attempt($user, $user === null ? LoginFailureReason::InvalidCredentials : LoginFailureReason::Inactive);

            // Pesan sengaja sama untuk semua kasus supaya tidak membocorkan username yang valid.
            throw ValidationException::withMessages(['username' => 'Username atau password salah.']);
        }

        $memberships = $user->memberships()->usable()->with('group:id,nama')->orderBy('id')->get();

        if ($memberships->isEmpty()) {
            $attempt($user, LoginFailureReason::NoGroup);

            throw ValidationException::withMessages(['username' => 'Akun ini belum punya grup akses. Hubungi admin.']);
        }

        $membership = $this->chooseMembership($memberships, $groupId);

        if ($membership === null) {
            $attempt($user, LoginFailureReason::InvalidGroup);

            throw ValidationException::withMessages(['group_id' => 'Grup akses ini tidak dimiliki akun Anda.']);
        }

        $minutes = (int) config('sanctum.expiration');
        $newToken = $user->createToken('api', ['*'], $minutes > 0 ? now()->addMinutes($minutes) : null);

        /** @var AccessToken $token */
        $token = $newToken->accessToken;
        $token->forceFill(['active_group_id' => $membership->id_user_group])->save();

        $attempt($user, null);

        return new IssuedToken($newToken->plainTextToken, $token, $user);
    }

    /**
     * Username tidak unik di tbl_user, jadi semua kandidat dicocokkan passwordnya.
     */
    private function findUser(string $username, string $password): ?User
    {
        return User::query()
            ->where('username', $username)
            ->orderByDesc('status')
            ->orderBy('id')
            ->limit(10)
            ->get()
            ->first(fn (User $user) => $this->passwords->check($password, $user->password));
    }

    /**
     * @param  Collection<int, GroupMembership>  $memberships
     */
    private function chooseMembership(Collection $memberships, ?int $groupId): ?GroupMembership
    {
        if ($groupId !== null) {
            return $memberships->firstWhere('id_user_group', $groupId);
        }

        return $memberships->firstWhere('is_default', true) ?? $memberships->first();
    }
}
