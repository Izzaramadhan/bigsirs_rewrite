<?php

namespace Database\Factories\Access;

use App\Models\Access\GroupMenu;
use App\Models\Access\Menu;
use App\Models\Access\UserGroup;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GroupMenu>
 */
class GroupMenuFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'id_user_group' => UserGroup::factory(),
            'id_modul' => Menu::factory(),
            'status' => 1,
        ];
    }
}
