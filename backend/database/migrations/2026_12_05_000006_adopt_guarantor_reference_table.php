<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Database yang sudah memuat dump lama memiliki tabel ini beserta datanya.
        if (Schema::hasTable('ref_jenis_asuransi')) {
            return;
        }

        Schema::create('ref_jenis_asuransi', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'latin1';
            $table->collation = 'latin1_swedish_ci';

            $table->integer('id', true);
            $table->string('jenis_asuransi', 50);
            $table->boolean('pemerintah');
            $table->integer('status')->default(1);
            $table->dateTime('created_at')->useCurrent();
            $table->dateTime('updated_at');
            $table->dateTime('deleted_at');
            $table->integer('id_user');
            $table->enum('type', ['UMUM', 'BPJS', 'PRIVATE'])->nullable();
            $table->string('id_inacbg', 10);
            $table->string('kode', 50)->nullable();
        });
    }

    public function down(): void
    {
        // Tabel yang diadopsi tetap menyimpan data SIMRS.
    }
};
