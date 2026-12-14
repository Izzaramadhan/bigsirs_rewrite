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
        // Biarkan created_by historis lainnya tetap tersimpan di tabel untuk penelusuran; UI/API menampilkan "Tidak diketahui" saat recorder_verified = false.
        DB::table('lgs_stock_opname_counts')
            ->whereNull('applied_at')
            ->where('version', 1)
            ->whereNotNull('created_by')
            ->update(['recorder_verified' => true]);
    }

    public function down(): void
    {
        // Pertahankan kolom provenance dan catatan historis opname.
    }
};
