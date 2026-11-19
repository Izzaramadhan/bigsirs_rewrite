<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Actions\Auth\ResolveSession;
use App\Actions\Auth\SwitchActiveGroup;
use App\Http\Requests\Auth\SwitchActiveGroupRequest;
use App\Http\Resources\Auth\SessionResource;
use App\Models\Auth\AccessToken;
use App\Models\User;

final class ActiveGroupController
{
    public function __invoke(SwitchActiveGroupRequest $request, SwitchActiveGroup $switchGroup, ResolveSession $resolveSession): SessionResource
    {
        /** @var User $user */
        $user = $request->user();
        /** @var AccessToken $token */
        $token = $user->currentAccessToken();

        $switchGroup->handle($user, $token, $request->integer('group_id'));

        return SessionResource::make($resolveSession->handle($user, $token));
    }
}
