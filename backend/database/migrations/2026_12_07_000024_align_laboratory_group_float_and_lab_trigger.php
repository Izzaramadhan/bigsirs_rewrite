<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::connection()->getDriverName() !== 'mysql') {
            return;
        }

        if (Schema::hasTable('ref_grup_lab')) {
            DB::statement('ALTER TABLE `ref_grup_lab` MODIFY `harga` FLOAT NULL, MODIFY `diskon` FLOAT NULL, MODIFY `harga_jaspel` FLOAT NULL');
        }
    }

    public function down(): void
    {
        // Tipe FLOAT sesuai skema asli SIMRS.
    }
};
