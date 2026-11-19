<?php

namespace App\Http\Resources\Auth;

use App\Models\Access\Menu;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Menu
 */
final class MenuResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->nama_modul,
            'link' => $this->link_modul,
            'type' => $this->st,
            'branch' => $this->branch,
            'branch_child' => $this->branch_child,
            'order' => $this->order,
            'module_icon' => $this->icon_modul,
            'menu_icon' => $this->icon_menu,
        ];
    }
}
