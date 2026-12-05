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

        if (! Schema::hasTable('trx_jadwal_dokter')) {
            Schema::create('trx_jadwal_dokter', function (Blueprint $table) use ($isMysql) {
                $table->engine = 'InnoDB';
                $table->charset = 'latin1';
                $table->collation = 'latin1_swedish_ci';

                $table->integer('id', true);
                $table->integer('id_dokter')->nullable();
                $table->enum('hari_praktik', ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu']);
                $table->time('jam_mulai')->nullable();
                $table->time('jam_selesai')->nullable();
                $table->integer('id_poliklinik')->nullable();
                $table->enum('status', ['0', '1'])->default('1');
                $table->dateTime('created_at')->useCurrent();
                $table->dateTime('updated_at')->useCurrent()->useCurrentOnUpdate();
                $table->dateTime('deleted_at')->useCurrent();
                $table->integer('id_user')->nullable();
                $table->smallInteger('index_hari')->nullable();
                $table->integer('kuota_online')->nullable()->default(0);
                $table->integer('libur')->nullable()->default(0);

                $table->index('id_dokter', $isMysql ? 'id_dokter' : null, 'btree');
                $table->index('id_poliklinik', $isMysql ? 'id_poliklinik' : null, 'btree');
                $table->index('id_user', $isMysql ? 'id_user' : null, 'btree');

                $table->foreign('id_poliklinik', 'trx_jadwal_dokter_ibfk_1')
                    ->references('id')->on('ref_poliklinik')
                    ->cascadeOnDelete()->cascadeOnUpdate();
                $table->foreign('id_dokter', 'trx_jadwal_dokter_ibfk_2')
                    ->references('id')->on('ref_dokter')
                    ->cascadeOnDelete()->cascadeOnUpdate();
            });
        }

        if (! $isMysql) {
            return;
        }

        $foreignKeys = collect(Schema::getForeignKeys('trx_jadwal_dokter'));
        if (! $foreignKeys->contains('name', 'trx_jadwal_dokter_ibfk_1') || ! $foreignKeys->contains('name', 'trx_jadwal_dokter_ibfk_2')) {
            Schema::table('trx_jadwal_dokter', function (Blueprint $table) use ($foreignKeys) {
                if (! $foreignKeys->contains('name', 'trx_jadwal_dokter_ibfk_1')) {
                    $table->foreign('id_poliklinik', 'trx_jadwal_dokter_ibfk_1')
                        ->references('id')->on('ref_poliklinik')
                        ->cascadeOnDelete()->cascadeOnUpdate();
                }
                if (! $foreignKeys->contains('name', 'trx_jadwal_dokter_ibfk_2')) {
                    $table->foreign('id_dokter', 'trx_jadwal_dokter_ibfk_2')
                        ->references('id')->on('ref_dokter')
                        ->cascadeOnDelete()->cascadeOnUpdate();
                }
            });
        }
    }

    public function down(): void
    {
        // Tabel yang diadopsi tetap menyimpan data SIMRS.
    }
};
