<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Database yang sudah memuat dump lama memiliki tabel ini beserta datanya.
        if (Schema::hasTable('ref_poliklinik')) {
            return;
        }

        Schema::create('ref_poliklinik', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'latin1';
            $table->collation = 'latin1_swedish_ci';

            $table->integer('id', true);
            $table->string('kode', 11)->nullable();
            $table->string('parent_id', 11)->nullable();
            $table->integer('id_gudang')->nullable();
            $table->string('nama', 50);
            $table->enum('jenis', ['rawat-jalan', 'rawat-inap', 'igd', 'layanan-penunjang', 'farmasi', 'billing', 'operasi', 'icu', 'ponek'])
                ->nullable()->default('rawat-jalan');
            $table->string('deskripsi', 100)->nullable();
            $table->enum('tampil', ['0', '1'])->default('1');
            $table->enum('status_gudang', ['0', '1'])->nullable()->default('0');
            $table->enum('status', ['0', '1'])->default('1');
            $table->dateTime('created_at')->useCurrent();
            $table->dateTime('updated_at')->nullable();
            $table->dateTime('deleted_at')->nullable();
            $table->integer('id_user')->nullable();
            $table->string('kode_bpjs', 255)->nullable();
            $table->string('fhir_resource_id', 255)->nullable();
            $table->integer('kuota')->nullable()->default(0);
            $table->integer('kuota_jkn')->nullable()->default(0);
            $table->string('ihs_id_location', 255)->nullable();
            $table->string('ihs_id_organization', 255)->nullable();
            $table->integer('tampil_online')->nullable()->default(0);
            $table->integer('tampil_antrian')->nullable()->default(0);
            $table->string('kode_antrian', 1)->nullable();
            $table->text('suara_antrian')->nullable();
            $table->index('id_user', 'id_user', 'btree');
        });
    }

    public function down(): void
    {
        // Perpindahan sumber DDL ini tidak menghapus tabel SIMRS yang sudah diadopsi.
    }
};
