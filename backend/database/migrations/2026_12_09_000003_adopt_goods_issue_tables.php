<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $isMysql = Schema::getConnection()->getDriverName() === 'mysql';

        if (! Schema::hasTable('lgs_pengeluaran')) {
            Schema::create('lgs_pengeluaran', function (Blueprint $table) use ($isMysql): void {
                $table->engine = 'InnoDB';
                $table->charset = 'latin1';
                $table->collation = 'latin1_swedish_ci';

                $table->integer('id', true);
                $table->date('tanggal');
                $table->integer('id_pegawai');
                $table->string('keperluan', 255)->nullable();
                $table->timestamp('created_at')->nullable()->useCurrent();
                $table->dateTime('updated_at')->nullable();
                $table->dateTime('deleted_at')->nullable();
                $table->integer('status')->default(1);
                $table->integer('id_user');
                $table->text('pembeli')->nullable();
                $table->enum('flag', ['apotek_bebas', 'pengeluaran'])->nullable();

                $table->index('id_pegawai', $isMysql ? 'id_pegawai' : null);
            });
        }

        if (! Schema::hasTable('lgs_pengeluaran_detail')) {
            Schema::create('lgs_pengeluaran_detail', function (Blueprint $table) use ($isMysql): void {
                $table->engine = 'InnoDB';
                $table->charset = 'latin1';
                $table->collation = 'latin1_swedish_ci';

                $table->integer('id', true);
                $table->integer('id_lgs_pengeluaran');
                $table->integer('id_lgs_log_stok');
                $table->timestamp('created_at')->nullable()->useCurrent();
                $table->dateTime('updated_at')->nullable();
                $table->dateTime('deleted_at')->nullable();
                $table->integer('id_user');
                $table->integer('status')->default(1);
                $table->float('jumlah')->nullable();

                $table->index('id_lgs_pengeluaran', $isMysql ? 'id_lgs_pengeluaran' : null);
                $table->index('id_lgs_log_stok', $isMysql ? 'id_lgs_log_stok' : null);
            });
        }
    }

    public function down(): void
    {
        // Tabel transaksi SIMRS dipertahankan agar data historis tidak hilang.
    }
};
