<?php

namespace App\Http\Resources\Auth;

use App\Models\Access\GroupMembership;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Grup akses dilihat dari keanggotaan user (tbl_user_privileges + tbl_user_group).
 *
 * @mixin GroupMembership
 */
final class GroupResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id_user_group,
            'name' => $this->group?->nama,
            'is_default' => $this->is_default,
        ];
    }
}
