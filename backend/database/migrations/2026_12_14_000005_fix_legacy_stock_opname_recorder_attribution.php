<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('lgs_stock_opname_counts') || ! Schema::hasColumn('lgs_stock_opname_counts', 'created_by')) {
            return;
        }

        // Bersihkan atribusi historis ambigu yang terisi id_user terakhir oleh migrasi sebelumnya (d332cdd)
        DB::table('lgs_stock_opname_counts')
            ->whereNotNull('created_by')
            ->whereColumn('created_by', 'id_user')
            ->where(static function ($query): void {
                $query->whereNotNull('applied_at')
                    ->orWhere('version', '>', 1);
            })
            ->update(['created_by' => null]);

        DB::table('lgs_stock_opname_counts')
            ->whereNotNull('applied_at')
            ->whereNull('applied_by')
            ->update(['applied_by' => DB::raw('id_user')]);
    }

    public function down(): void
    {
        // Pertahankan pembersihan identitas pencatat historis yang tidak dapat dibuktikan.
    }
};
