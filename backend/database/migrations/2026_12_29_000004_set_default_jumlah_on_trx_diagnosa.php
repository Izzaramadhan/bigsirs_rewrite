<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('trx_diagnosa')) {
            return;
        }

        $column = collect(Schema::getColumns('trx_diagnosa'))->firstWhere('name', 'jumlah');

        if ($column === null) {
            Schema::table('trx_diagnosa', function (Blueprint $table): void {
                $table->integer('jumlah')->default(1);
            });

            return;
        }

        if ($column['default'] !== null) {
            return;
        }

        if (DB::getDriverName() === 'sqlite') {
            Schema::table('trx_diagnosa', function (Blueprint $table) use ($column): void {
                $table->integer('jumlah')->nullable($column['nullable'])->default(1)->change();
            });

            return;
        }

        // ALTER COLUMN mempertahankan tipe, atribut unsigned dan nullability dari SIMRS lama.
        $table = DB::connection()->getQueryGrammar()->wrapTable('trx_diagnosa');
        DB::statement("ALTER TABLE {$table} ALTER COLUMN jumlah SET DEFAULT 1");
    }

    public function down(): void
    {
        // Kolom dan default dapat berasal dari instalasi SIMRS sebelum migrasi.
    }
};
