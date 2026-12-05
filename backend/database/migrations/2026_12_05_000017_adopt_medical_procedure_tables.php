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

        // Database yang sudah memuat dump lama memiliki tabel-tabel ini beserta datanya.
        if (! Schema::hasTable('ref_icd_9')) {
            Schema::create('ref_icd_9', function (Blueprint $table) {
                $table->engine = 'InnoDB';
                $table->charset = 'latin1';
                $table->collation = 'latin1_swedish_ci';

                $table->integer('id', true);
                $table->string('kode');
                $table->text('nama');
                $table->integer('status')->default(1);
                $table->timestamp('created_at')->useCurrent();
                $table->dateTime('updated_at');
                $table->dateTime('deleted_at');
                $table->integer('id_user');
                $table->string('kode_inacbg', 100)->nullable();
                $table->text('deskripsi_inacbg')->nullable();
                $table->float('tarif_kelas1', 23)->nullable();
                $table->float('tarif_kelas2', 23)->nullable();
                $table->float('tarif_kelas3', 23)->nullable();
                $table->float('tarif_rawat_jalan', 23)->nullable();
            });
        }

        if (! Schema::hasTable('ref_report_group')) {
            Schema::create('ref_report_group', function (Blueprint $table) {
                $table->engine = 'InnoDB';
                $table->charset = 'utf8mb4';
                $table->collation = 'utf8mb4_general_ci';

                $table->integer('id', true);
                $table->string('nama')->nullable();
                $table->string('deskripsi')->nullable();
                $table->string('tipe')->nullable();
                $table->enum('status', ['0', '1'])->default('1');
                $table->timestamp('created_at')->useCurrent()->useCurrentOnUpdate();
                $table->dateTime('updated_at')->nullable();
                $table->dateTime('deleted_at')->nullable();
                $table->integer('id_user')->nullable();
                $table->string('type', 30)->nullable();
            });
        }

        if (! Schema::hasTable('ref_tarif_tindakan')) {
            Schema::create('ref_tarif_tindakan', function (Blueprint $table) use ($isMysql) {
                $table->engine = 'InnoDB';
                $table->charset = 'latin1';
                $table->collation = 'latin1_swedish_ci';

                $table->integer('id', true);
                $table->integer('id_jenis_tarif')->nullable();
                $table->integer('id_kategori')->nullable();
                $table->string('nama')->nullable();
                $table->string('kode')->nullable();
                $table->integer('harga')->nullable();
                $table->string('satuan')->nullable();
                $table->enum('status', ['0', '1', '2'])->default('1');
                $table->dateTime('created_at')->useCurrent();
                $table->dateTime('updated_at');
                $table->dateTime('deleted_at');
                $table->integer('id_user')->nullable();
                $table->string('icd9_code')->nullable();

                $table->index('id_jenis_tarif', $isMysql ? 'id' : null, 'btree');
                $table->index('id_kategori', $isMysql ? 'id_tindakan' : null, 'btree');
            });
        }

        if (! Schema::hasTable('map_tarif_tindakan_komponen')) {
            Schema::create('map_tarif_tindakan_komponen', function (Blueprint $table) use ($isMysql) {
                $table->engine = 'InnoDB';
                $table->charset = 'utf8mb4';
                $table->collation = 'utf8mb4_general_ci';

                $table->integer('id', true);
                $table->integer('id_tarif_tindakan')->nullable()->index($isMysql ? 'id_tarif_tindakan' : null);
                $table->integer('id_map_jenis_tarif_komponen')->nullable()->index($isMysql ? 'id_map_jenis_tarif_komponen' : null);
                $table->integer('harga')->nullable();
                $table->enum('status', ['0', '1'])->default('1');
                $table->timestamp('created_at')->useCurrent()->useCurrentOnUpdate();
                $table->dateTime('updated_at')->nullable();
                $table->dateTime('deleted_at')->nullable();
                $table->integer('id_user')->nullable();
            });
        }

        if (! Schema::hasTable('map_tarif_tindakan_poliklinik')) {
            Schema::create('map_tarif_tindakan_poliklinik', function (Blueprint $table) use ($isMysql) {
                $table->engine = 'InnoDB';
                $table->charset = 'latin1';
                $table->collation = 'latin1_swedish_ci';

                $table->integer('id', true);
                $table->smallInteger('id_poliklinik')->nullable()->index($isMysql ? 'id_poliklinik' : null);
                $table->smallInteger('id_ref_tarif_tindakan')->nullable()->index($isMysql ? 'id_ref_tarif_tindakan' : null);
                $table->enum('status', ['0', '1'])->default('1');
                $table->timestamp('created_at')->useCurrent();
                $table->dateTime('updated_at')->nullable();
                $table->dateTime('deleted_at')->nullable();
                $table->smallInteger('id_user')->nullable();
            });
        }

        if (! Schema::hasTable('map_tindakan_kelompok_laporan')) {
            Schema::create('map_tindakan_kelompok_laporan', function (Blueprint $table) use ($isMysql) {
                $table->engine = 'InnoDB';
                $table->charset = 'latin1';
                $table->collation = 'latin1_swedish_ci';

                $table->integer('id', true);
                $table->smallInteger('id_kelompok_laporan')->nullable()->index($isMysql ? 'id_kelompok_laporan' : null);
                $table->smallInteger('id_ref_tarif_tindakan')->nullable()->index($isMysql ? 'id_ref_tarif_tindakan' : null);
                $table->enum('status', ['0', '1'])->default('1');
                $table->timestamp('created_at')->useCurrent();
                $table->dateTime('updated_at')->nullable();
                $table->dateTime('deleted_at')->nullable();
                $table->smallInteger('id_user')->nullable();
            });
        }
    }

    public function down(): void
    {
        // Tabel yang diadopsi tetap menyimpan data SIMRS.
    }
};
