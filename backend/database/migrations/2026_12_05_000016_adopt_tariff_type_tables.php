<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Database yang sudah memuat dump lama memiliki tabel-tabel ini beserta datanya.
        if (! Schema::hasTable('ref_jenis_tarif')) {
            Schema::create('ref_jenis_tarif', function (Blueprint $table) {
                $table->engine = 'InnoDB';
                $table->charset = 'latin1';
                $table->collation = 'latin1_swedish_ci';

                $table->integer('id', true);
                $table->string('nama');
                $table->string('deskripsi');
                $table->string('kode', 10)->nullable();
                $table->integer('status')->default(1);
                $table->dateTime('created_at')->useCurrent();
                $table->dateTime('updated_at');
                $table->dateTime('deleted_at');
                $table->integer('id_user');
            });
        }

        if (! Schema::hasTable('map_jenis_tarif_komponen')) {
            Schema::create('map_jenis_tarif_komponen', function (Blueprint $table) {
                $table->engine = 'InnoDB';
                $table->charset = 'utf8mb4';
                $table->collation = 'utf8mb4_general_ci';

                $table->integer('id', true);
                $table->integer('id_jenis_tarif')->nullable()->index('id_jenis_tarif');
                $table->double('persen')->nullable();
                $table->integer('id_komponen')->nullable()->index('id_komponen');
                $table->enum('status', ['0', '1'])->default('1');
                $table->timestamp('created_at')->useCurrent()->useCurrentOnUpdate();
                $table->dateTime('updated_at')->nullable();
                $table->dateTime('deleted_at')->nullable();
                $table->integer('id_user')->nullable();
            });
        }
    }

    public function down(): void
    {
        // Tabel yang diadopsi tetap menyimpan data SIMRS.
    }
};
