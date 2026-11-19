<?php

namespace Database\Factories\Access;

use App\Models\Access\GroupMembership;
use App\Models\Access\UserGroup;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GroupMembership>
 */
class GroupMembershipFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nama' => fake()->word(),
            'id_user' => User::factory(),
            'id_user_group' => UserGroup::factory(),
            'status' => 1,
            'is_default' => false,
        ];
    }

    public function default(): static
    {
        return $this->state(['is_default' => true]);
    }

    public function inactive(): static
    {
        return $this->state(['status' => 0]);
    }
}
