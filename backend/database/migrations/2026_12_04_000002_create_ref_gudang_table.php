<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('ref_gudang')) {
            return;
        }

        Schema::create('ref_gudang', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'latin1';
            $table->collation = 'latin1_swedish_ci';

            $table->integer('id', true);
            $table->text('kode')->nullable();
            $table->string('nama', 50)->nullable();
            $table->string('deskripsi', 50)->nullable();
            $table->integer('type')->nullable();
            $table->enum('status', ['0', '1'])->default('1');
            $table->dateTime('created_at')->useCurrent();
            $table->dateTime('updated_at')->nullable();
            $table->dateTime('deleted_at')->nullable();
            $table->integer('id_user')->nullable();
        });
    }

    public function down(): void
    {
        // Perpindahan sumber DDL ini tidak menghapus tabel SIMRS yang sudah diadopsi.
    }
};
