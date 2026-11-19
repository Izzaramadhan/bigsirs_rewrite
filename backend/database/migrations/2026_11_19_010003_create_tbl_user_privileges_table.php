<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| Tabel SIMRS: keanggotaan user dalam grup akses.
| Struktur sama persis dengan database/schema/mysql-schema.sql (urutan kolom,
| tipe, default, charset) supaya data SIMRS lama bisa dipindah apa adanya.
| Jangan ubah tanpa mengubah skema acuannya.
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tbl_user_privileges', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'latin1';
            $table->collation = 'latin1_swedish_ci';

            $table->integer('id', true);
            $table->string('nama', 50);
            $table->integer('id_user')->nullable();
            $table->integer('id_user_group')->nullable()->index();
            $table->timestamp('created_at')->useCurrent();
            $table->dateTime('updated_at');
            $table->dateTime('deleted_at');
            $table->integer('status')->default(1);
            $table->smallInteger('is_default')->nullable()->default(1);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tbl_user_privileges');
    }
};
