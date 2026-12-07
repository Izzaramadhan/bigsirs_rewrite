<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('ref_paket_obat')) {
            Schema::create('ref_paket_obat', function (Blueprint $table) {
                $table->engine = 'InnoDB';
                $table->charset = 'utf8';
                $table->collation = 'utf8_general_ci';

                $table->bigInteger('id', true);
                $table->text('nama')->nullable();
                $table->integer('harga')->nullable();
                $table->integer('jumlah')->nullable();
                $table->string('deskripsi', 45)->nullable();
                $table->enum('status', ['0', '1'])->nullable()->default('1');
                $table->double('created_at')->nullable();
                $table->dateTime('updated_at')->nullable();
                $table->text('deleted_at')->nullable();
                $table->text('id_user')->nullable();
            });
        }

        if (! Schema::hasTable('map_paket_obat')) {
            Schema::create('map_paket_obat', function (Blueprint $table) {
                $table->engine = 'InnoDB';
                $table->charset = 'utf8';
                $table->collation = 'utf8_general_ci';

                $table->integer('id', true);
                $table->integer('id_ref_paket_obat')->nullable();
                $table->integer('id_ref_obat')->nullable();
                $table->integer('jumlah')->nullable();
                $table->integer('sub_total')->nullable();
                $table->enum('status', ['0', '1'])->nullable()->default('1');
                $table->text('created_at')->nullable();
                $table->text('updated_at')->nullable();
                $table->text('deleted_at')->nullable();
                $table->integer('id_user')->nullable();

                $table->index('id_ref_paket_obat', 'id_ref_paket_obat');
                $table->index('id_ref_obat', 'id_ref_obat');
            });
        }
    }

    public function down(): void
    {
        // Tabel yang diadopsi tetap menyimpan data SIMRS.
    }
};
