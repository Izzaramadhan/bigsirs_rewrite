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

        Schema::table('lgs_stock_opname_counts', function (Blueprint $table): void {
            if (! Schema::hasColumn('lgs_stock_opname_counts', 'created_by')) {
                $table->integer('created_by')->nullable();
            }
            if (! Schema::hasColumn('lgs_stock_opname_counts', 'applied_by')) {
                $table->integer('applied_by')->nullable();
            }
        });

        DB::table('lgs_stock_opname_counts')
            ->whereNull('applied_at')
            ->where('version', 1)
            ->whereNull('created_by')
            ->update(['created_by' => DB::raw('id_user')]);

        DB::table('lgs_stock_opname_counts')
            ->whereNotNull('applied_at')
            ->whereNull('applied_by')
            ->update(['applied_by' => DB::raw('id_user')]);
    }

    public function down(): void
    {
        // Pertahankan riwayat pencatat dan penerap stok opname.
    }
};
