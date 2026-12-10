<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('lgs_pos_sale_states')) {
            Schema::create('lgs_pos_sale_states', function (Blueprint $table): void {
                $table->engine = 'InnoDB';
                $table->charset = 'utf8mb4';
                $table->collation = 'utf8mb4_unicode_ci';

                $table->integer('id_lgs_pengeluaran')->primary();
                $table->string('status', 16);
                $table->string('payment_method', 16)->nullable();
                $table->string('cancel_reason', 255)->nullable();
                $table->dateTime('completed_at')->nullable();
                $table->dateTime('cancelled_at')->nullable();
            });
        }

        if (! Schema::hasTable('lgs_pos_sale_item_prices')) {
            Schema::create('lgs_pos_sale_item_prices', function (Blueprint $table): void {
                $table->engine = 'InnoDB';

                $table->integer('id_lgs_pengeluaran_detail')->primary();
                $table->decimal('unit_price', 16, 2);
            });
        }
    }

    public function down(): void
    {
        // Metadata dan harga transaksi dipertahankan saat rollback aplikasi.
    }
};
