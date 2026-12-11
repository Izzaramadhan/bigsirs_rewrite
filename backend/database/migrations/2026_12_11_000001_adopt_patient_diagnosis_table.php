<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Mengadopsi tabel transaksi diagnosis pasien SIMRS (`trx_diagnosa`) sesuai DDL eksisting
 * agar riwayat kunjungan dan modul diagnosis menggunakan struktur tabel asli SIMRS.
 */
return new class extends Migration
{
    public function up(): void
    {
        $isMysql = DB::connection()->getDriverName() === 'mysql';

        if (! Schema::hasTable('trx_diagnosa')) {
            Schema::create('trx_diagnosa', function (Blueprint $table) use ($isMysql): void {
                $table->engine = 'InnoDB';
                $table->charset = 'latin1';
                $table->collation = 'latin1_swedish_ci';

                $table->integer('id', true);
                $table->integer('id_visit');
                $table->integer('id_diagnosa');
                $table->integer('id_odontogram')->nullable();
                $table->enum('kasus', ['Kasus Baru', 'Kasus Lama']);
                $table->enum('group', ['umum', 'gigi', 'ranap']);
                $table->enum('kategori', ['Primer', 'Sekunder']);
                $table->text('catatan');
                $table->integer('status')->default(1);
                $table->text('keterangan')->nullable();
                if ($isMysql) {
                    $table->timestamp('created_at')->useCurrent()->useCurrentOnUpdate();
                } else {
                    $table->timestamp('created_at')->useCurrent();
                }
                $table->dateTime('updated_at');
                $table->dateTime('deleted_at');
                $table->integer('id_user')->nullable();
                $table->timestamp('create_time_stamp')->useCurrent();
                $table->integer('status_send_inacbg')->nullable();
                $table->enum('jenis_diagnosis', ['awal', 'kerja', 'akhir'])->nullable();
                $table->enum('kodefikasi', ['icd_10', 'icd_9'])->nullable()->default('icd_10');
                $table->string('ihs_id', 255)->nullable();
                $table->string('fhir_id', 255)->nullable();
                $table->enum('status_cetak', ['ya', 'tidak'])->default('tidak');

                $table->index('id_visit', $isMysql ? 'id_visit' : null, 'btree');
                $table->index('id_diagnosa', $isMysql ? 'id_diagnosa' : null, 'btree');
                $table->index('id_odontogram', $isMysql ? 'id_odontogram' : null);
            });
        }
    }

    public function down(): void
    {
        // Pertahankan tabel SIMRS eksisting agar data historis tidak terhapus saat rollback parsial.
    }
};
