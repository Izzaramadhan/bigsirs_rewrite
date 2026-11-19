<?php

namespace Database\Factories\Access;

use App\Models\Access\Menu;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Menu>
 */
class MenuFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nama_modul' => fake()->words(2, true),
            'link_modul' => fake()->slug(2),
            'branch' => 0,
            'branch_child' => 0,
            'status' => 1,
            'icon_modul' => 'fa fa-folder',
            'icon_menu' => 'fa fa-circle',
            'order' => fake()->numberBetween(1, 50),
            'st' => 'menu_modul',
        ];
    }

    public function inactive(): static
    {
        return $this->state(['status' => 0]);
    }
}
