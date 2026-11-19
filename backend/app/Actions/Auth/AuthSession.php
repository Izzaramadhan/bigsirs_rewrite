<?php

namespace App\Actions\Auth;

use App\Models\Access\GroupMembership;
use App\Models\Access\Menu;
use App\Models\Auth\AccessToken;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

final readonly class AuthSession
{
    /**
     * @param  Collection<int, GroupMembership>  $memberships
     * @param  Collection<int, Menu>  $menus
     */
    public function __construct(
        public User $user,
        public AccessToken $token,
        public GroupMembership $activeMembership,
        public Collection $memberships,
        public Collection $menus,
    ) {}
}
