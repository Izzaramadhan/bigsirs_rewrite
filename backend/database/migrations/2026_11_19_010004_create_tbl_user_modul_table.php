<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| Tabel SIMRS: modul/menu aplikasi.
| Struktur sama persis dengan database/schema/mysql-schema.sql (urutan kolom,
| tipe, default, charset) supaya data SIMRS lama bisa dipindah apa adanya.
| Jangan ubah tanpa mengubah skema acuannya.
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tbl_user_modul', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'latin1';
            $table->collation = 'latin1_swedish_ci';

            $table->integer('id', true);
            $table->string('nama_modul', 255);
            $table->text('link_modul');
            $table->integer('branch');
            $table->integer('branch_child');
            $table->integer('status')->default(1);
            $table->text('icon_modul');
            $table->text('icon_menu');
            $table->smallInteger('order');
            $table->enum('st', ['menu_modul', 'menu_master', 'menu_branch', 'menu_branch_child']);
            $table->timestamp('created_at')->useCurrent();
            $table->dateTime('updated_at');
            $table->dateTime('deleted_at');
            $table->integer('id_user');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tbl_user_modul');
    }
};
