<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| Tabel SIMRS: menu yang boleh diakses sebuah grup.
| Struktur sama persis dengan database/schema/mysql-schema.sql (urutan kolom,
| tipe, default, charset) supaya data SIMRS lama bisa dipindah apa adanya.
| Jangan ubah tanpa mengubah skema acuannya.
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tbl_user_access_privileges', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'latin1';
            $table->collation = 'latin1_swedish_ci';

            $table->integer('id', true);
            $table->integer('id_user_group')->index();
            $table->integer('id_modul')->index();
            $table->timestamp('created_at')->useCurrent();
            $table->dateTime('updated_at');
            $table->dateTime('deleted_at');
            $table->integer('id_user');
            $table->integer('status')->default(1);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tbl_user_access_privileges');
    }
};
