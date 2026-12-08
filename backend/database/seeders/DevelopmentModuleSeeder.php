<?php

namespace Database\Seeders;

use App\Support\Editor;
use Illuminate\Database\Seeder;
use LogicException;

abstract class DevelopmentModuleSeeder extends Seeder
{
    final public function run(): void
    {
        if (! app()->isLocal()) {
            throw new LogicException('Data demo hanya dapat disiapkan di lingkungan lokal.');
        }

        Editor::id();
        $this->seed();
    }

    abstract protected function seed(): void;
}
