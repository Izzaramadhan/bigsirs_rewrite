<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $isMysql = Schema::getConnection()->getDriverName() === 'mysql';

        if (! Schema::hasTable('lgs_faktur')) {
            Schema::create('lgs_faktur', function (Blueprint $table) use ($isMysql): void {
                $table->engine = 'InnoDB';
                $table->charset = 'utf8';
                $table->collation = 'utf8_general_ci';

                $table->integer('id', true);
                $table->string('nomor', 50);
                $table->integer('id_supplier');
                $table->date('tanggal');
                $table->double('jumlah')->default(0);
                $table->double('diskon')->default(0);
                $table->double('ppn')->nullable()->default(0);
                $table->double('total')->default(0);
                $table->smallInteger('lunas')->nullable();
                $table->date('jatuh_tempo')->nullable();
                $table->text('keterangan')->nullable();
                $table->timestamp('created_at')->useCurrent();
                $table->dateTime('updated_at')->nullable();
                $table->dateTime('deleted_at')->nullable();
                $table->integer('id_user');
                $table->tinyInteger('status')->default(1);
                $table->date('tanggal_lunas')->nullable();
                $table->double('jumlah_bayar')->nullable();

                $table->unique('nomor', $isMysql ? 'unique_no_faktur' : null);
                $table->index('id_supplier', $isMysql ? 'id_supplier' : null);
            });
        }

        if (! Schema::hasTable('lgs_faktur_detail')) {
            Schema::create('lgs_faktur_detail', function (Blueprint $table) use ($isMysql): void {
                $table->engine = 'InnoDB';
                $table->charset = 'utf8';
                $table->collation = 'utf8_general_ci';

                $table->integer('id', true);
                $table->integer('id_lgs_faktur');
                $table->integer('id_obat');
                $table->integer('qty');
                $table->double('harga_beli');
                $table->text('diskon')->nullable();
                $table->date('ed');
                $table->string('batch', 50);
                $table->timestamp('created_at')->useCurrent();
                $table->dateTime('updated_at')->nullable();
                $table->dateTime('deleted_at')->nullable();
                $table->integer('id_user');
                $table->tinyInteger('status')->default(1);
                $table->integer('qty_send')->nullable();
                $table->smallInteger('repackaged_status')->nullable();

                $table->index('id_lgs_faktur', $isMysql ? 'id_lgs_faktur' : null);
                $table->index('id_obat', $isMysql ? 'id_obat' : null);
            });
        }

        if (! Schema::hasTable('lgs_log_stok')) {
            Schema::create('lgs_log_stok', function (Blueprint $table) use ($isMysql): void {
                $table->engine = 'InnoDB';
                $table->charset = 'utf8';
                $table->collation = 'utf8_general_ci';

                $table->integer('id', true);
                $table->integer('id_lgs_faktur_detail');
                $table->integer('id_gudang');
                $table->integer('qty');
                $table->dateTime('tanggal_transaksi')->comment('diisi sesuai dengan tanggal transaksi. jika itu transaksi penerimaan, maka diisi tanggal penerimaan. jika itu mutasi maka diisi tanggal mutasi, jika peresepan keluar diisi tanggal kpn diresepkan');
                $table->double('harga_jual');
                $table->timestamp('created_at')->useCurrent();
                $table->date('updated_at')->nullable();
                $table->date('deleted_at')->nullable();
                $table->integer('id_user');
                $table->tinyInteger('status')->default(1);

                $table->index('id_lgs_faktur_detail', $isMysql ? 'id_lgs_faktur_detail' : null);
                $table->index('id_gudang', $isMysql ? 'id_gudang' : null);
            });
        }
    }

    public function down(): void
    {
        // Tabel transaksi SIMRS dipertahankan agar data historis tidak hilang.
    }
};
