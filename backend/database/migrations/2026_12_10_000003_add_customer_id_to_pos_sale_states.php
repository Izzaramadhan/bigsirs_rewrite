<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('lgs_pos_sale_states', 'customer_id')) {
            Schema::table('lgs_pos_sale_states', function (Blueprint $table): void {
                $table->integer('customer_id')->nullable();
            });
        }
    }

    public function down(): void
    {
        // Pertahankan referensi pembeli pada transaksi yang sudah dicatat.
    }
};
