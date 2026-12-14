<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('lgs_goods_issue_states')) {
            Schema::table('lgs_goods_issue_states', function (Blueprint $table): void {
                if (! Schema::hasColumn('lgs_goods_issue_states', 'recipient_name')) {
                    $table->string('recipient_name', 150)->nullable();
                }
                if (! Schema::hasColumn('lgs_goods_issue_states', 'recipient_employee_id')) {
                    $table->integer('recipient_employee_id')->nullable();
                }
            });
        }

        if (! Schema::hasTable('lgs_goods_issue_item_prices')) {
            Schema::create('lgs_goods_issue_item_prices', function (Blueprint $table): void {
                $table->engine = 'InnoDB';
                $table->charset = 'utf8mb4';
                $table->collation = 'utf8mb4_unicode_ci';

                $table->integer('id_lgs_pengeluaran_detail')->primary();
                $table->decimal('unit_price', 16, 2);
            });
        }
    }

    public function down(): void
    {
        // Pertahankan data penerima dan harga pengeluaran barang yang sudah tercatat.
    }
};
