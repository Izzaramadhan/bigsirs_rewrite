<?php

namespace App\Http\Resources\Auth;

use App\Actions\Auth\AuthSession;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Data sesi login: user, grup aktif, semua grup, dan menu grup aktif.
 *
 * @property-read AuthSession $resource
 */
final class SessionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $session = $this->resource;

        return [
            'user' => UserResource::make($session->user),
            'active_group' => GroupResource::make($session->activeMembership),
            'groups' => GroupResource::collection($session->memberships),
            'menus' => MenuResource::collection($session->menus),
            'expires_at' => $session->token->expires_at?->toIso8601String(),
        ];
    }
}
