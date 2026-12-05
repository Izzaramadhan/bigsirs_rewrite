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

        if (! Schema::hasTable('master_person_index')) {
            Schema::create('master_person_index', function (Blueprint $table) use ($isMysql) {
                $table->engine = 'InnoDB';
                $table->charset = 'latin1';
                $table->collation = 'latin1_swedish_ci';

                $table->integer('id', true);
                $table->bigInteger('no_ktp')->nullable();
                $table->string('nama', 50)->nullable();
                $table->string('nama_ibu', 50)->nullable();
                $table->string('nama_pasangan', 50)->nullable();
                $table->enum('gender', ['L', 'P'])->nullable();
                $table->date('tgl_lahir')->nullable();
                $table->string('tempat_lahir', 50)->nullable();
                $table->string('alamat', 255)->nullable();
                $table->char('id_provinsi', 2)->nullable();
                $table->char('id_kabupaten', 4)->nullable();
                $table->char('id_kecamatan', 7)->nullable();
                $table->char('id_kelurahan', 10)->nullable();
                $table->string('no_hp', 50);
                $table->string('email', 50)->nullable();
                $table->enum('agama', ['Islam', 'Kristen', 'Katolik', 'Hindu', 'Budha', 'Khong Hucu'])->nullable();
                $table->enum('kebangsaan', ['WNI', 'WNA'])->nullable();
                $table->enum('gol_darah', ['A', 'B', 'O', 'AB', '-'])->nullable();
                $table->enum('status_perkawinan', ['Belum Kawin', 'Kawin', 'Cerai Hidup', 'Cerai Mati', 'Duda', 'Janda'])->nullable();
                $table->integer('id_pendidikan')->nullable();
                $table->integer('id_pekerjaan')->nullable();
                $table->enum('jenis_person', ['pasien', 'dokter', 'karyawan'])->nullable();
                $table->enum('status', ['0', '1'])->nullable()->default('1');
                $table->dateTime('created_at')->nullable()->useCurrent();
                $table->dateTime('updated_at')->nullable();
                $table->dateTime('deleted_at')->nullable();
                $table->integer('id_user')->nullable();
                $table->string('kode_pos', 50)->nullable();
                $table->string('foto', 255)->nullable();
                $table->string('photo_path', 255)->nullable();
                $table->string('alergi_obat', 255)->nullable();
                $table->string('alergi_obat_reaksi', 255)->nullable();
                $table->string('alergi_makanan', 255)->nullable();
                $table->string('alergi_makanan_reaksi', 255)->nullable();
                $table->string('alergi_minuman', 255)->nullable();
                $table->string('alergi_minuman_reaksi', 255)->nullable();
                $table->string('alergi_lainnya', 255)->nullable();
                $table->string('alergi_lainnya_reaksi', 255)->nullable();
                $table->string('ihs_id', 255)->nullable();
                $table->integer('parent_id')->nullable();
                $table->string('nama_keluarga_dekat', 255)->nullable();
                $table->string('hubungan_keluarga_dekat', 255)->nullable();
                $table->string('nohp_keluarga_dekat', 15)->nullable();
                $table->text('alamat_keluarga_dekat')->nullable();
                $table->string('hak_kelas', 50)->nullable();

                $table->index('id_kabupaten', $isMysql ? 'id_kabupaten' : null, 'btree');
                $table->index('id_kecamatan', $isMysql ? 'id_kecamatan' : null, 'btree');
                $table->index('id_kelurahan', $isMysql ? 'id_kelurahan' : null, 'btree');
                $table->index('id_pekerjaan', $isMysql ? 'id_pekerjaan' : null, 'btree');
                $table->index('id_pendidikan', $isMysql ? 'id_pendidikan' : null, 'btree');
                $table->index('id_provinsi', $isMysql ? 'id_provinsi' : null, 'btree');
                $table->index('id_user', $isMysql ? 'id_user' : null, 'btree');
            });
        }

        if (! Schema::hasTable('ref_spesialisasi')) {
            Schema::create('ref_spesialisasi', function (Blueprint $table) use ($isMysql) {
                $table->engine = 'InnoDB';
                $table->charset = 'latin1';
                $table->collation = 'latin1_swedish_ci';

                $table->integer('id', true);
                $table->string('kode', 20)->nullable();
                $table->string('parent_id', 20)->nullable();
                $table->string('nama_spesialisasi', 50)->nullable();
                $table->string('title', 20)->nullable();
                $table->enum('status', ['0', '1'])->default('1');
                $table->dateTime('created_at')->useCurrent();
                $table->dateTime('updated_at')->default('0000-00-00 00:00:00')->useCurrentOnUpdate();
                $table->dateTime('deleted_at');
                $table->integer('id_user');
                $table->string('kode_bpjs', 10)->nullable();
                $table->string('kode_poli_bpjs', 10)->nullable();

                $table->index('id_user', $isMysql ? 'id_user' : null, 'btree');
            });
        }

        if (! Schema::hasTable('ref_dokter')) {
            Schema::create('ref_dokter', function (Blueprint $table) use ($isMysql) {
                $table->engine = 'InnoDB';
                $table->charset = 'latin1';
                $table->collation = 'latin1_swedish_ci';

                $table->integer('id', true);
                $table->integer('id_mpi')->nullable();
                $table->integer('id_spesialisasi')->nullable();
                $table->string('no_str', 25)->nullable();
                $table->string('sip', 255)->nullable();
                $table->date('masa_berlaku')->nullable();
                $table->enum('status', ['0', '1'])->default('1');
                $table->dateTime('created_at')->useCurrent();
                $table->dateTime('updated_at')->default('0000-00-00 00:00:00')->useCurrentOnUpdate();
                $table->dateTime('deleted_at');
                $table->integer('id_user')->nullable();
                $table->string('kode_dpjp', 255)->nullable();
                $table->text('ttd')->nullable();
                $table->string('ihs_id', 255)->nullable();
                $table->string('kode_antrian', 10)->nullable();

                $table->index('id_mpi', $isMysql ? 'id_mpi' : null, 'btree');
                $table->index('id_spesialisasi', $isMysql ? 'id_spesialisasi' : null, 'btree');
                $table->index('id_user', $isMysql ? 'id_user' : null, 'btree');

                $table->foreign('id_mpi', 'ref_dokter_ibfk_2')->references('id')->on('master_person_index')
                    ->cascadeOnDelete()->cascadeOnUpdate();
                $table->foreign('id_spesialisasi', 'ref_dokter_ibfk_3')->references('id')->on('ref_spesialisasi')
                    ->cascadeOnDelete()->cascadeOnUpdate();
            });
        }

        if (! $isMysql) {
            return;
        }

        $foreignKeys = collect(Schema::getForeignKeys('ref_dokter'));
        if (! $foreignKeys->contains('name', 'ref_dokter_ibfk_2') || ! $foreignKeys->contains('name', 'ref_dokter_ibfk_3')) {
            Schema::table('ref_dokter', function (Blueprint $table) use ($foreignKeys) {
                if (! $foreignKeys->contains('name', 'ref_dokter_ibfk_2')) {
                    $table->foreign('id_mpi', 'ref_dokter_ibfk_2')->references('id')->on('master_person_index')
                        ->cascadeOnDelete()->cascadeOnUpdate();
                }
                if (! $foreignKeys->contains('name', 'ref_dokter_ibfk_3')) {
                    $table->foreign('id_spesialisasi', 'ref_dokter_ibfk_3')->references('id')->on('ref_spesialisasi')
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
