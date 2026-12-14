<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('lgs_stock_opname_counts')) {
            return;
        }

        if (! Schema::hasColumn('lgs_stock_opname_counts', 'recorder_verified')) {
            Schema::table('lgs_stock_opname_counts', function (Blueprint $table): void {
                $table->boolean('recorder_verified')->default(false);
            });
        }

        // Hanya draf historis version=1 yang belum diterapkan dapat dipastikan dibuat oleh id_user/created_by saat itu.
        DB::table('lgs_stock_opname_counts')
            ->whereNull('applied_at')
            ->where('version', 1)
            ->whereNotNull('created_by')
            ->update(['recorder_verified' => true]);

        // Baris pra-migrasi yang sudah diterapkan atau pernah diedit tanpa penanda provenance tidak dapat dipastikan pencatat aslinya.
        DB::table('lgs_stock_opname_counts')
            ->where('recorder_verified', false)
            ->whereNotNull('created_by')
            ->where(static function ($query): void {
                $query->whereNotNull('applied_at')
                    ->orWhere('version', '>', 1);
            })
            ->update(['created_by' => null]);
    }

    public function down(): void
    {
        // Pertahankan kolom provenance dan pembersihan atribusi pencatat yang tidak terverifikasi.
    }
};
