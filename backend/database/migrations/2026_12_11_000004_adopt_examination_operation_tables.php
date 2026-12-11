<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $isMysql = DB::connection()->getDriverName() === 'mysql';

        if (! Schema::hasTable('trx_jadwal_operasi')) {
            Schema::create('trx_jadwal_operasi', function (Blueprint $table) use ($isMysql) {
                if ($isMysql) {
                    $table->engine = 'InnoDB';
                    $table->charset = 'latin1';
                    $table->collation = 'latin1_swedish_ci';
                }
                $table->integer('id', true);
                $table->integer('id_visit')->nullable()->index();
                $table->integer('id_bed')->nullable()->index();
                $table->integer('id_spesialisasi')->nullable()->index();
                $table->dateTime('waktu')->nullable();
                $table->integer('terlaksana')->nullable()->default(0);
                $table->string('kode_booking', 50)->nullable();
                $table->text('jenis_tindakan')->nullable();
                $table->integer('status')->nullable()->default(1);
                $table->integer('id_user')->nullable();
                $table->timestamp('created_at')->nullable()->useCurrent();
                $table->dateTime('updated_at')->nullable();
                $table->dateTime('deleted_at')->nullable();
                $table->integer('id_poliklinik')->nullable()->index();
            });
        }

        if (! Schema::hasTable('ibs_laporan_operasi')) {
            Schema::create('ibs_laporan_operasi', function (Blueprint $table) use ($isMysql) {
                if ($isMysql) {
                    $table->engine = 'InnoDB';
                    $table->charset = 'latin1';
                    $table->collation = 'latin1_swedish_ci';
                }
                $table->integer('id', true);
                $table->integer('id_visit')->nullable()->index();
                $table->integer('id_ahli_bedah')->nullable()->index();
                $table->integer('id_asisten')->nullable()->index();
                $table->integer('id_ahli_anestesi')->nullable()->index();
                $table->integer('id_perawat_anestesi')->nullable()->index();
                $table->integer('id_perawat')->nullable()->index();
                $table->string('jenis_anestesi', 100)->nullable();
                $table->text('diagnosa_preoperasi')->nullable();
                $table->text('diagnosa_pascaoperasi')->nullable();
                $table->text('komplikasi_operasi')->nullable();
                $table->string('jumlah_pendarahan', 50)->nullable();
                $table->enum('macam_pembedahan', ['khusus', 'besar', 'sedang', 'kecil', 'elective', 'emergency'])->nullable();
                $table->string('macam_operasi', 255)->nullable();
                $table->string('jaringan_yang_dieksisi_diinsisi', 255)->nullable();
                $table->enum('dikirim_untuk_pemeriksaan_ppa', ['ya', 'tidak'])->nullable();
                $table->date('tanggal_operasi')->nullable();
                $table->double('lama_operasi')->nullable();
                $table->time('jam_mulai_operasi')->nullable();
                $table->time('jam_selesai_operasi')->nullable();
                $table->text('laporan_operasi')->nullable();
                $table->integer('id_dpjp')->nullable()->index();
                $table->integer('status')->nullable()->default(1);
                $table->integer('id_user')->nullable();
                $table->timestamp('created_at')->useCurrent();
                $table->dateTime('updated_at')->nullable();
                $table->dateTime('deleted_at')->nullable();
            });
        }
    }

    public function down(): void
    {
        // Pertahankan tabel operasional SIMRS asli.
    }
};
