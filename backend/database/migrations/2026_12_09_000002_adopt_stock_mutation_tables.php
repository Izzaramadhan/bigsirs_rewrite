<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $isMysql = Schema::getConnection()->getDriverName() === 'mysql';

        if (! Schema::hasTable('lgs_mutasi')) {
            Schema::create('lgs_mutasi', function (Blueprint $table) use ($isMysql): void {
                $table->engine = 'InnoDB';
                $table->charset = 'utf8';
                $table->collation = 'utf8_general_ci';

                $table->integer('id', true);
                $table->integer('id_gudang_asal');
                $table->integer('id_gudang_tujuan');
                $table->string('note', 255);
                $table->date('tanggal');
                $table->timestamp('created_at')->useCurrent();
                $table->date('updated_at')->nullable();
                $table->date('deleted_at')->nullable();
                $table->integer('id_user');
                $table->tinyInteger('status')->default(1);

                $table->index('id_gudang_asal', $isMysql ? 'id_gudang_asal' : null);
                $table->index('id_gudang_tujuan', $isMysql ? 'id_gudang_tujuan' : null);
            });
        }

        if (! Schema::hasTable('lgs_mutasi_detail')) {
            Schema::create('lgs_mutasi_detail', function (Blueprint $table) use ($isMysql): void {
                $table->engine = 'InnoDB';
                $table->charset = 'utf8';
                $table->collation = 'utf8_general_ci';

                $table->integer('id', true);
                $table->integer('id_mutasi');
                $table->integer('id_lgs_faktur_detail');
                $table->integer('qty');
                $table->timestamp('created_at')->useCurrent();
                $table->dateTime('updated_at')->nullable();
                $table->dateTime('deleted_at')->nullable();
                $table->integer('id_user');
                $table->tinyInteger('status')->default(1);

                $table->index('id_mutasi', $isMysql ? 'id_mutasi' : null);
                $table->index('id_lgs_faktur_detail', $isMysql ? 'id_lgs_faktur_detail' : null);
            });
        }
    }

    public function down(): void
    {
        // Tabel transaksi SIMRS dipertahankan agar data historis tidak hilang.
    }
};
