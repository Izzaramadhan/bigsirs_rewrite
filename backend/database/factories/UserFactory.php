<?php

namespace Database\Factories;

use App\Enums\ActiveFlag;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * Password contoh untuk test. Hash md5 mengikuti format tbl_user.password.
     */
    public const PASSWORD = 'rahasia123';

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'id_pegawai' => null,
            'nama' => fake()->name(),
            'username' => fake()->unique()->userName(),
            'password' => hash('md5', self::PASSWORD),
            'status' => ActiveFlag::Active,
        ];
    }

    public function inactive(): static
    {
        return $this->state(['status' => ActiveFlag::Inactive]);
    }

    public function withSha1Password(string $plain = self::PASSWORD): static
    {
        return $this->state(['password' => hash('sha1', $plain)]);
    }
}
