<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Mengadopsi ref_jabatan dan ref_pegawai dari skema SIMRS ke migration Laravel.
 */
return new class extends Migration
{
    public function up(): void
    {
        $isMysql = DB::connection()->getDriverName() === 'mysql';

        if (! Schema::hasTable('ref_jabatan')) {
            Schema::create('ref_jabatan', function (Blueprint $table) {
                $table->engine = 'InnoDB';
                $table->charset = 'latin1';
                $table->collation = 'latin1_swedish_ci';

                $table->integer('id', true);
                $table->string('jabatan', 50);
                $table->string('deskripsi', 50)->nullable();
                $table->enum('status', ['0', '1'])->default('1');
                $table->timestamp('created_at')->useCurrent();
                $table->dateTime('updated_at')->nullable();
                $table->dateTime('deleted_at')->nullable();
                $table->integer('id_user');
                $table->string('kode', 20)->nullable();
            });
        }

        if (! Schema::hasTable('ref_pegawai')) {
            Schema::create('ref_pegawai', function (Blueprint $table) use ($isMysql) {
                $table->engine = 'InnoDB';
                $table->charset = 'latin1';
                $table->collation = 'latin1_swedish_ci';

                $table->integer('id', true);
                $table->integer('id_mpi')->nullable();
                $nip = $table->string('nip', 30)->nullable();
                if ($isMysql) {
                    $nip->charset('koi8r')->collation('koi8r_general_ci');
                }
                $table->integer('id_jabatan')->nullable();
                $table->enum('status', ['0', '1'])->default('1');
                $table->dateTime('created_at')->useCurrent();
                $table->dateTime('updated_at')->useCurrent()->useCurrentOnUpdate();
                $table->dateTime('deleted_at')->useCurrent();
                $table->integer('id_user')->nullable();
                $table->text('ttd')->nullable();

                $table->index('id_jabatan', $isMysql ? 'id_jabatan' : null, 'btree');
                $table->index('id_mpi', $isMysql ? 'id_mpi' : null, 'btree');
                $table->index('id_user', $isMysql ? 'id_user' : null, 'btree');

                $table->foreign('id_mpi', 'ref_pegawai_ibfk_1')->references('id')->on('master_person_index')
                    ->cascadeOnDelete()->cascadeOnUpdate();
                $table->foreign('id_jabatan', 'ref_pegawai_ibfk_2')->references('id')->on('ref_jabatan')
                    ->cascadeOnDelete()->cascadeOnUpdate();
            });
        }

        if (! $isMysql) {
            return;
        }

        $foreignKeys = collect(Schema::getForeignKeys('ref_pegawai'));
        if (! $foreignKeys->contains('name', 'ref_pegawai_ibfk_1') || ! $foreignKeys->contains('name', 'ref_pegawai_ibfk_2')) {
            Schema::table('ref_pegawai', function (Blueprint $table) use ($foreignKeys) {
                if (! $foreignKeys->contains('name', 'ref_pegawai_ibfk_1')) {
                    $table->foreign('id_mpi', 'ref_pegawai_ibfk_1')->references('id')->on('master_person_index')
                        ->cascadeOnDelete()->cascadeOnUpdate();
                }
                if (! $foreignKeys->contains('name', 'ref_pegawai_ibfk_2')) {
                    $table->foreign('id_jabatan', 'ref_pegawai_ibfk_2')->references('id')->on('ref_jabatan')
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
