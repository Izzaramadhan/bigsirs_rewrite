<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Actions\Auth\Login;
use App\Actions\Auth\ResolveSession;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Resources\Auth\SessionResource;
use Illuminate\Http\JsonResponse;

final class LoginController
{
    public function __invoke(LoginRequest $request, Login $login, ResolveSession $resolveSession): JsonResponse
    {
        $issued = $login->handle(
            username: $request->string('username')->toString(),
            password: $request->string('password')->toString(),
            groupId: $request->filled('group_id') ? $request->integer('group_id') : null,
            ipAddress: (string) $request->ip(),
            userAgent: $request->userAgent(),
        );

        return SessionResource::make($resolveSession->handle($issued->user, $issued->token))
            ->additional(['token' => $issued->plainTextToken, 'token_type' => 'Bearer'])
            ->response();
    }
}
