<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| Tabel SIMRS: akun login.
| Struktur sama persis dengan database/schema/mysql-schema.sql (urutan kolom,
| tipe, default, charset) supaya data SIMRS lama bisa dipindah apa adanya.
| Jangan ubah tanpa mengubah skema acuannya.
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tbl_user', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'latin1';
            $table->collation = 'latin1_swedish_ci';

            $table->integer('id', true);
            $table->integer('id_pegawai')->nullable()->index();
            $table->string('nama', 100);
            $table->string('username', 40);
            $table->string('password', 50);
            $table->enum('login', ['0', '1'])->nullable()->default('0');
            $table->enum('status', ['0', '1'])->default('1');
            $table->dateTime('created_at')->useCurrent();
            $table->dateTime('updated_at');
            $table->dateTime('deleted_at');
            $table->integer('id_user');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tbl_user');
    }
};
