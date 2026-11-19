<?php

namespace App\Actions\Auth;

use App\Models\Auth\AccessToken;
use App\Models\User;

/**
 * Hasil login: token mentah (hanya ditampilkan sekali) beserta datanya.
 */
final readonly class IssuedToken
{
    public function __construct(
        public string $plainTextToken,
        public AccessToken $token,
        public User $user,
    ) {}
}
