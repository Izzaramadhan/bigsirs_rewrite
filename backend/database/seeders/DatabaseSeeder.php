<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Backup menyediakan data SIMRS. Lingkungan lokal juga dapat memakai akun demo.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isLocal()) {
            $this->call(DevelopmentSeeder::class);
        }
    }
}
