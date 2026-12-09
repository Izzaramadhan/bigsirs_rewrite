<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('lgs_mutasi_detail_lots')) {
            Schema::create('lgs_mutasi_detail_lots', function (Blueprint $table): void {
                $table->engine = 'InnoDB';
                $table->charset = 'utf8';
                $table->collation = 'utf8_general_ci';

                $table->bigIncrements('id');
                $table->integer('id_mutasi_detail');
                $table->integer('id_lgs_log_stok_asal');
                $table->double('harga_satuan');
                $table->timestamp('created_at')->useCurrent();

                $table->unique('id_mutasi_detail', 'lgs_mutasi_detail_lots_detail_unique');
                $table->index('id_lgs_log_stok_asal', 'lgs_mutasi_detail_lots_stock_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('lgs_mutasi_detail_lots');
    }
};
