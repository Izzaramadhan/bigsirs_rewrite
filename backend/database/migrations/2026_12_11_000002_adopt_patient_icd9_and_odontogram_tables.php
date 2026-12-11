<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Mengadopsi tabel prosedur ICD-9 (`trx_icd_9`) dan odontogram (`trx_odontogram`)
 * sesuai DDL SIMRS eksisting untuk mendukung pencatatan diagnosis & prosedur klinis.
 */
return new class extends Migration
{
    public function up(): void
    {
        $isMysql = DB::connection()->getDriverName() === 'mysql';

        if (! Schema::hasTable('trx_icd_9')) {
            Schema::create('trx_icd_9', function (Blueprint $table) use ($isMysql): void {
                $table->engine = 'InnoDB';
                $table->charset = 'latin1';
                $table->collation = 'latin1_swedish_ci';

                $table->integer('id', true);
                $table->integer('id_visit');
                $table->integer('id_odontogram');
                $table->integer('id_icd_9');
                $table->enum('group', ['umum', 'gigi']);
                $table->integer('status')->default(1);
                $table->timestamp('created_at')->useCurrent();
                $table->dateTime('updated_at');
                $table->dateTime('deleted_at');
                $table->integer('id_user')->nullable();

                $table->index('id_visit', $isMysql ? 'id_visit' : null, 'btree');
                $table->index('id_icd_9', $isMysql ? 'id_icd_9' : null, 'btree');
                $table->index('id_odontogram', $isMysql ? 'id_odontogram' : null, 'btree');
            });
        }

        if (! Schema::hasTable('trx_odontogram')) {
            Schema::create('trx_odontogram', function (Blueprint $table) use ($isMysql): void {
                $table->engine = 'InnoDB';
                $table->charset = 'latin1';
                $table->collation = 'latin1_swedish_ci';

                $table->integer('id', true);
                $table->integer('id_visit');
                $table->string('no_gigi', 2)->nullable();
                $table->integer('id_status_gigi')->nullable();
                $table->enum('akar_gigi', ['Ya', 'Tidak']);
                $table->text('keterangan');
                $table->enum('sondasi', ['Negatif', 'Positif']);
                $table->text('ket_sondasi');
                $table->enum('perkusi', ['Negatif', 'Positif']);
                $table->text('ket_perkusi');
                $table->enum('palpasi', ['Negatif', 'Positif']);
                $table->text('ket_palpasi');
                $table->enum('vitalitas', ['Negatif', 'Positif']);
                $table->text('ket_vitalitas');
                $table->string('kategori_gigi', 20);
                $table->text('pemeriksaan_subjektif');
                $table->text('pemeriksaan_objektif');
                $table->text('asesmen');
                $table->text('rencana_perawatan');
                $table->dateTime('updated_at');
                $table->timestamp('created_at')->useCurrent();
                $table->dateTime('deleted_at');
                $table->integer('status')->default(1);
                $table->integer('id_user')->nullable();
                $table->text('masalah_medis');

                $table->index('id_visit', $isMysql ? 'id_visit' : null, 'btree');
                $table->index('id_status_gigi', $isMysql ? 'id_status_gigi' : null, 'btree');
            });
        }
    }

    public function down(): void
    {
        // Pertahankan tabel SIMRS eksisting.
    }
};
