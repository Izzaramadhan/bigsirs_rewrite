<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Mengadopsi tabel pelaksana jasa medis (`trx_tindakan_jasa_medis`), catatan waktu VK
 * (`trx_tindakan_waktu_penatalasana_vk`), serta tabel idempotensi transaksi pemeriksaan
 * untuk mencegah penyimpanan ganda saat submit ulang atau klik ganda.
 */
return new class extends Migration
{
    public function up(): void
    {
        $isMysql = DB::connection()->getDriverName() === 'mysql';

        if (! Schema::hasTable('trx_tindakan_jasa_medis')) {
            Schema::create('trx_tindakan_jasa_medis', function (Blueprint $table) use ($isMysql): void {
                $table->engine = 'InnoDB';
                $table->charset = 'latin1';
                $table->collation = 'latin1_swedish_ci';

                $table->integer('id', true);
                $table->integer('id_trx_tindakan');
                $table->integer('id_aktor');
                $table->timestamp('created_at')->useCurrent();
                $table->dateTime('updated_at');
                $table->dateTime('deleted_at');
                $table->integer('id_user');
                $table->integer('status')->default(1);
                $table->string('jenis_waktu', 10)->nullable();

                $table->index('id_trx_tindakan', $isMysql ? 'id_trx_tindakan' : null);
                $table->index('id_aktor', $isMysql ? 'id_aktor' : null);
            });
        }

        if (! Schema::hasTable('trx_tindakan_waktu_penatalasana_vk')) {
            Schema::create('trx_tindakan_waktu_penatalasana_vk', function (Blueprint $table): void {
                $table->engine = 'InnoDB';
                $table->charset = 'latin1';
                $table->collation = 'latin1_swedish_ci';

                $table->integer('id', true);
                $table->integer('id_visit');
                $table->integer('id_trx_tindakan');
                $table->integer('jml');
                $table->time('jam');
                $table->time('response');
                $table->integer('jml_tdk_pagi');
                $table->integer('jml_tdk_malam');
                $table->integer('jml_tdk_siang');
                $table->time('jam_tdk_pagi');
                $table->time('jam_tdk_malam');
                $table->time('jam_tdk_siang');
                $table->string('response_tdk_pagi', 200);
                $table->string('response_tdk_siang', 200);
                $table->string('response_tdk_malam', 200);
                $table->dateTime('updated_at')->nullable();
                $table->dateTime('deleted_at');
                $table->integer('id_user');
                $table->integer('status')->default(1);
            });
        }

        if (! Schema::hasTable('examination_idempotencies')) {
            Schema::create('examination_idempotencies', function (Blueprint $table): void {
                $table->id();
                $table->string('scope', 50);
                $table->integer('id_visit');
                $table->string('idempotency_key', 100);
                $table->json('response_payload');
                $table->integer('id_user')->nullable();
                $table->timestamps();

                $table->unique(['scope', 'id_visit', 'idempotency_key'], 'exam_idempotency_unique');
            });
        }
    }

    public function down(): void
    {
        // Pertahankan tabel transaksi SIMRS eksisting.
    }
};
