<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Database yang sudah memuat dump lama memiliki tabel ini beserta datanya.
        if (Schema::hasTable('ref_diagnosa')) {
            return;
        }

        $isMysql = Schema::getConnection()->getDriverName() === 'mysql';

        Schema::create('ref_diagnosa', function (Blueprint $table) use ($isMysql) {
            $table->engine = 'InnoDB';
            $table->charset = 'latin1';
            $table->collation = 'latin1_swedish_ci';

            $table->integer('id', true);
            $table->string('code', 11)->nullable();
            $table->string('code_root', 11)->nullable();
            $table->string('nama', 50)->nullable();
            $table->string('nama_en', 50)->nullable();
            $table->string('deskripsi', 100)->nullable();
            $table->enum('riwayat_penyakit', ['0', '1'])->nullable()->default('0');
            $table->enum('status', ['0', '1'])->default('1');
            $table->dateTime('created_at')->useCurrent();
            $table->dateTime('updated_at')->useCurrent()->useCurrentOnUpdate();
            $table->dateTime('deleted_at')->useCurrent();
            $table->integer('id_user')->nullable();
            $table->string('ihs_id', 255)->nullable();
            $table->string('kode_inacbg', 100)->nullable();
            $table->text('deskripsi_inacbg')->nullable();
            $table->float('tarif_kelas1', 23)->nullable();
            $table->float('tarif_kelas2', 23)->nullable();
            $table->float('tarif_kelas3', 23)->nullable();
            $table->float('tarif_rawat_jalan', 23)->nullable();

            $table->index('code', $isMysql ? 'id_test' : null, 'btree');
            $table->index('id_user', $isMysql ? 'id_user' : null, 'btree');
        });
    }

    public function down(): void
    {
        // Tabel yang diadopsi tetap menyimpan data SIMRS.
    }
};
