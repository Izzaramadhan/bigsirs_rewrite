<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('lgs_goods_issue_states')) {
            return;
        }

        Schema::create('lgs_goods_issue_states', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->integer('id_lgs_pengeluaran')->primary();
            $table->string('status', 16);
            $table->dateTime('completed_at')->nullable();
            $table->integer('completed_by')->nullable();
            $table->dateTime('cancelled_at')->nullable();
            $table->integer('cancelled_by')->nullable();
            $table->string('cancel_reason', 255)->nullable();
        });
    }

    public function down(): void
    {
        // Pertahankan status transaksi dan jejak perubahan saldo saat rollback aplikasi.
    }
};
