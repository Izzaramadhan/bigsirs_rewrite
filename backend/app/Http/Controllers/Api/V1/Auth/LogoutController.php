<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Models\Auth\AccessToken;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

final class LogoutController
{
    public function __invoke(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();
        /** @var AccessToken $token */
        $token = $user->currentAccessToken();

        // Token Sanctum ada di tabel milik aplikasi ini, jadi boleh dihapus permanen.
        $token->delete();

        return response()->noContent();
    }
}
