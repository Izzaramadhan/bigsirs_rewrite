<?php

namespace Database\Factories\Access;

use App\Models\Access\UserGroup;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<UserGroup>
 */
class UserGroupFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nama' => 'Grup '.fake()->unique()->numberBetween(1, 9999),
            'deskripsi' => fake()->sentence(),
            'status' => 1,
        ];
    }

    public function inactive(): static
    {
        return $this->state(['status' => 0]);
    }
}
