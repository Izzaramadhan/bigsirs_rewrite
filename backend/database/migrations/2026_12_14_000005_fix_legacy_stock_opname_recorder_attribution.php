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

        // Jangan hapus created_by berbasis perbandingan dengan id_user (berisiko menghapus pembuat 1-user atau meloloskan backfill berantai).
        // Penandaan sumber terverifikasi ditangani secara eksplisit oleh kolom recorder_verified.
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
