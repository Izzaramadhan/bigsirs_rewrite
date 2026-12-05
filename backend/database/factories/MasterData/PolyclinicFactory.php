<?php

namespace Database\Factories\MasterData;

use App\Enums\ActiveFlag;
use App\Enums\PolyclinicServiceType;
use App\Models\MasterData\Polyclinic;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Polyclinic> */
final class PolyclinicFactory extends Factory
{
    protected $model = Polyclinic::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'kode' => fake()->unique()->numerify('POLI-#####'),
            'nama' => 'Poliklinik '.fake()->randomElement(['Umum', 'Gigi', 'Anak', 'Mata']),
            'jenis' => PolyclinicServiceType::RawatJalan,
            'status' => ActiveFlag::Active,
        ];
    }
}
