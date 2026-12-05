<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Database yang sudah memuat dump lama memiliki tabel ini beserta datanya.
        if (Schema::hasTable('ref_jenis_layanan')) {
            return;
        }

        Schema::create('ref_jenis_layanan', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8';
            $table->collation = 'utf8_general_ci';

            $table->integer('id', true);
            $table->string('nama', 45)->nullable();
            $table->timestamp('created_at')->nullable()->default('0000-00-00 00:00:00');
            $table->dateTime('updated_at')->nullable();
            $table->dateTime('deleted_at')->nullable();
            $table->integer('id_user')->nullable();
            $table->enum('status', ['0', '1'])->nullable()->default('1');
            $table->string('tipe', 10)->nullable();
        });
    }

    public function down(): void
    {
        // Tabel yang diadopsi tetap menyimpan data SIMRS.
    }
};
