<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('ref_obat_golongan')) {
            Schema::create('ref_obat_golongan', function (Blueprint $table) {
                $table->engine = 'InnoDB';
                $table->charset = 'latin1';
                $table->collation = 'latin1_swedish_ci';

                $table->integer('id', true);
                $table->string('name', 100)->nullable();
                $table->string('description', 255)->nullable();
                $table->smallInteger('status')->nullable()->default(1);
                $table->timestamp('created_at')->nullable()->useCurrent();
                $table->dateTime('updated_at')->nullable();
                $table->dateTime('deleted_at')->nullable();
                $table->smallInteger('user_id')->nullable();
                $table->string('flag', 50)->nullable();
            });
        }

        if (! Schema::hasTable('ref_obat_jalur_masuk')) {
            Schema::create('ref_obat_jalur_masuk', function (Blueprint $table) {
                $table->engine = 'InnoDB';
                $table->charset = 'latin1';
                $table->collation = 'latin1_swedish_ci';

                $table->integer('id', true);
                $table->string('rute_obat', 50)->nullable();
                $table->string('obj_id', 15)->nullable();
                $table->smallInteger('status')->default(1);
                $table->timestamp('create_time')->useCurrent();
                $table->dateTime('update_time')->nullable();
                $table->dateTime('delete_time')->nullable();
                $table->smallInteger('user_id')->nullable();
            });
        }

        if (! Schema::hasTable('ref_generik')) {
            Schema::create('ref_generik', function (Blueprint $table) {
                $table->engine = 'InnoDB';
                $table->charset = 'latin1';
                $table->collation = 'latin1_swedish_ci';

                $table->integer('id', true);
                $table->integer('id_hlp')->nullable();
                $table->text('nama_objek')->nullable();
                $table->string('sediaan', 255)->nullable();
                $table->integer('status')->nullable()->default(1);
                $table->timestamp('created_at')->useCurrent()->useCurrentOnUpdate();
                $table->dateTime('updated_at')->nullable();
                $table->dateTime('deleted_at')->nullable();
                $table->integer('id_user')->nullable();
            });
        }

        if (! Schema::hasTable('ref_obat')) {
            Schema::create('ref_obat', function (Blueprint $table) {
                $table->engine = 'InnoDB';
                $table->charset = 'utf8mb4';
                $table->collation = 'utf8mb4_general_ci';

                $table->integer('id', true);
                $table->integer('id_kategori_obat')->nullable();
                $table->string('kode', 255)->nullable();
                $table->string('nama', 255)->nullable();
                $table->text('deskripsi')->nullable();
                $table->date('expired_date')->nullable();
                $table->integer('id_satuan_obat')->nullable();
                $table->integer('harga_beli')->nullable();
                $table->integer('harga_jual')->nullable();
                $table->integer('stok')->nullable();
                $table->enum('tipe', ['obat', 'bmhp', 'vaksin'])->nullable();
                $table->enum('tipe_gen', ['GENERIK', 'NON GENERIK'])->nullable();
                $table->enum('tipe_for', ['FORNAS', 'NON FORNAS'])->nullable();
                $table->enum('status', ['0', '1'])->default('1');
                $table->timestamp('created_at')->useCurrent();
                $table->dateTime('updated_at')->nullable();
                $table->dateTime('deleted_at')->nullable();
                $table->integer('id_user')->nullable();
                $table->integer('id_obat_jalur_masuk')->nullable();
                $table->string('fungsi', 255)->nullable();
                $table->integer('id_generik')->nullable();
                $table->integer('id_golongan')->nullable();
                $table->string('kode_bpjs', 50)->nullable();
                $table->tinyInteger('is_bpjs')->default(-1);
                $table->string('kode_kfa', 255)->nullable();
            });
        }
    }

    public function down(): void
    {
        // Tabel yang diadopsi tetap menyimpan data SIMRS.
    }
};
