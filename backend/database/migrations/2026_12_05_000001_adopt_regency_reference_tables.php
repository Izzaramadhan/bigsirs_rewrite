<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('ref_provinsi')) {
            Schema::create('ref_provinsi', function (Blueprint $table) {
                $table->engine = 'InnoDB';
                $table->charset = 'utf8';
                $table->collation = 'utf8_unicode_ci';

                $table->char('id', 2)->primary();
                $table->string('nama');
                $table->string('kode_provinsi', 50);
                $table->timestamp('created_at')->useCurrent()->useCurrentOnUpdate();
                $table->dateTime('updated_at');
                $table->dateTime('deleted_at');
                $table->integer('status')->default(1);
                $table->integer('id_user');
            });
        }

        if (! Schema::hasTable('ref_kabupaten')) {
            Schema::create('ref_kabupaten', function (Blueprint $table) {
                $table->engine = 'InnoDB';
                $table->charset = 'utf8';
                $table->collation = 'utf8_unicode_ci';

                $table->char('id', 4)->primary();
                $table->char('id_provinsi', 2)->index('regencies_province_id_index');
                $table->string('nama');
                $table->string('kode_kabupaten', 50);
                $table->timestamp('created_at')->useCurrent()->useCurrentOnUpdate();
                $table->dateTime('updated_at');
                $table->dateTime('deleted_at');
                $table->integer('id_user');
                $table->integer('status')->default(1);
            });
        }
    }

    public function down(): void
    {
        // Tabel yang diadopsi tetap menyimpan data SIMRS.
    }
};
