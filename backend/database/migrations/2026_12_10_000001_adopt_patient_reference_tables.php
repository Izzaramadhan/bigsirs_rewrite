<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Mengadopsi ref_pasien dan ref_pasien_dokumen dari skema SIMRS ke migration Laravel.
 */
return new class extends Migration
{
    public function up(): void
    {
        $isMysql = DB::connection()->getDriverName() === 'mysql';

        if (! Schema::hasTable('ref_pasien')) {
            Schema::create('ref_pasien', function (Blueprint $table) use ($isMysql) {
                $table->engine = 'InnoDB';
                $table->charset = 'latin1';
                $table->collation = 'latin1_swedish_ci';

                $table->integer('id', true);
                $table->integer('id_mpi')->nullable();
                $table->integer('id_penanggung_jawab')->nullable();
                $table->integer('id_jenis_asuransi')->nullable();
                $table->string('no_bpjs', 50)->nullable();
                $table->string('no_rm', 50)->nullable();
                $table->enum('alergi', ['tidak', 'ada', 'unknow'])->nullable()->default('tidak');
                $table->text('ket_alergi')->nullable();
                $table->enum('status', ['1', '0'])->default('1');
                $table->integer('log_id_mpi')->nullable();
                $table->enum('type', ['pasien_rs', 'pasien_luar'])->nullable()->default('pasien_rs');
                $table->enum('flag_print', ['0', '1'])->nullable()->default('0');
                $table->dateTime('created_at')->useCurrent();
                $table->dateTime('updated_at')->nullable();
                $table->dateTime('deleted_at')->nullable();
                $table->integer('id_user')->nullable();
                $table->string('fhir_resource_id', 30)->nullable();
                $table->enum('fast_track', ['tidak', 'ya'])->nullable()->default('tidak');
                $table->text('ket_fast_track')->nullable();

                $table->index('id_mpi', $isMysql ? 'id_mpi' : null, 'btree');
                $table->index('id_user', $isMysql ? 'id_user' : null, 'btree');
                $table->index('log_id_mpi', $isMysql ? 'log_id_mpi' : null);
                $table->index('id_penanggung_jawab', $isMysql ? 'id_penanggung_jawab' : null);

                $table->foreign('id_mpi', 'ref_pasien_ibfk_1')
                    ->references('id')
                    ->on('master_person_index')
                    ->cascadeOnDelete()
                    ->cascadeOnUpdate();
            });
        }

        if ($isMysql) {
            $foreignKeys = collect(Schema::getForeignKeys('ref_pasien'));
            if (! $foreignKeys->contains('name', 'ref_pasien_ibfk_1')) {
                Schema::table('ref_pasien', function (Blueprint $table) {
                    $table->foreign('id_mpi', 'ref_pasien_ibfk_1')
                        ->references('id')
                        ->on('master_person_index')
                        ->cascadeOnDelete()
                        ->cascadeOnUpdate();
                });
            }
        }

        if (! Schema::hasTable('ref_pasien_dokumen')) {
            Schema::create('ref_pasien_dokumen', function (Blueprint $table) {
                $table->engine = 'InnoDB';
                $table->charset = 'latin1';
                $table->collation = 'latin1_swedish_ci';

                $table->integer('id', true);
                $table->string('judul', 50);
                $table->string('nama_file', 50);
                $table->string('deskripsi', 255);
                $table->string('url', 255);
                $table->integer('id_pasien');
                $table->boolean('status')->default(true);
                $table->dateTime('created_at')->useCurrent();
                $table->dateTime('updated_at')->nullable();
                $table->dateTime('deleted_at')->nullable();
                $table->integer('id_user');
            });
        }
    }

    public function down(): void
    {
        // Tabel yang diadopsi tetap menyimpan data SIMRS.
    }
};
