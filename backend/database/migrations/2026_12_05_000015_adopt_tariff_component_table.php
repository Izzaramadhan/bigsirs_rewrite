<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Database yang sudah memuat dump lama memiliki tabel ini beserta datanya.
        if (Schema::hasTable('ref_komponen')) {
            return;
        }

        Schema::create('ref_komponen', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_general_ci';

            $table->integer('id', true);
            $table->string('kode', 50)->nullable();
            $table->string('nama')->nullable();
            $table->string('deskripsi')->nullable();
            $table->enum('status', ['0', '1'])->default('1');
            $table->timestamp('created_at')->useCurrent()->useCurrentOnUpdate();
            $table->dateTime('updated_at')->nullable();
            $table->dateTime('deleted_at')->nullable();
            $table->integer('id_user')->nullable();
        });
    }

    public function down(): void
    {
        // Tabel yang diadopsi tetap menyimpan data SIMRS.
    }
};
