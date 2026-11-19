<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Actions\Auth\ResolveSession;
use App\Http\Resources\Auth\SessionResource;
use App\Models\Auth\AccessToken;
use App\Models\User;
use Illuminate\Http\Request;

final class MeController
{
    public function __invoke(Request $request, ResolveSession $resolveSession): SessionResource
    {
        /** @var User $user */
        $user = $request->user();
        /** @var AccessToken $token */
        $token = $user->currentAccessToken();

        return SessionResource::make($resolveSession->handle($user, $token));
    }
}
