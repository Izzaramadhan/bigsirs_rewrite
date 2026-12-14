<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('lgs_pos_sale_states')) {
            return;
        }

        Schema::table('lgs_pos_sale_states', function (Blueprint $table): void {
            if (! Schema::hasColumn('lgs_pos_sale_states', 'paid_amount')) {
                $table->decimal('paid_amount', 16, 2)->nullable();
            }
            if (! Schema::hasColumn('lgs_pos_sale_states', 'change_amount')) {
                $table->decimal('change_amount', 16, 2)->nullable();
            }
        });
    }

    public function down(): void
    {
        // Pertahankan nominal pembayaran transaksi penjualan bebas yang sudah tercatat.
    }
};
