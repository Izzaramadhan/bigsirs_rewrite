<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Database yang sudah memuat dump lama memiliki tabel ini beserta datanya.
        if (Schema::hasTable('ref_kategori_lab')) {
            return;
        }

        Schema::create('ref_kategori_lab', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_general_ci';

            $table->integer('id', true);
            $table->string('nama')->nullable();
            $table->text('deskripsi')->nullable();
            $table->enum('tipe', ['lab klinik', 'lab gigi'])->nullable();
            $table->enum('status', ['0', '1', '2'])->nullable()->default('1');
            $table->dateTime('created_at')->nullable()->useCurrent();
            $table->dateTime('updated_at')->nullable();
            $table->dateTime('deleted_at')->nullable();
            $table->integer('id_user')->nullable();
            $table->text('loinc_code')->nullable();
            $table->text('loinc_url')->nullable();
            $table->text('snomed_code')->nullable();
            $table->text('snomed_url')->nullable();
        });
    }

    public function down(): void
    {
        // Tabel yang diadopsi tetap menyimpan data SIMRS.
    }
};
