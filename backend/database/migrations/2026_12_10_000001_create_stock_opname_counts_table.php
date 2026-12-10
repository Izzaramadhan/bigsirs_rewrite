<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('lgs_stock_opname_counts')) {
            return;
        }

        Schema::create('lgs_stock_opname_counts', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id();
            $table->integer('id_lgs_log_stok');
            $table->integer('system_quantity');
            $table->unsignedInteger('counted_quantity');
            $table->string('notes', 255);
            $table->unsignedInteger('version')->default(1);
            $table->integer('id_user');
            $table->dateTime('applied_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['id_lgs_log_stok', 'deleted_at', 'applied_at'], 'opname_counts_stock_state');
        });
    }

    public function down(): void
    {
        // Pertahankan riwayat koreksi saldo saat rollback aplikasi.
    }
};
