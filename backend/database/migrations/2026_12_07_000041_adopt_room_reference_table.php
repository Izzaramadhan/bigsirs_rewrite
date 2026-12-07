<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Database yang sudah memuat dump lama memiliki tabel ini beserta datanya.
        if (Schema::hasTable('ref_kamar')) {
            return;
        }

        $isMysql = Schema::getConnection()->getDriverName() === 'mysql';

        Schema::create('ref_kamar', function (Blueprint $table) use ($isMysql) {
            $table->engine = 'InnoDB';
            $table->charset = 'latin1';
            $table->collation = 'latin1_swedish_ci';

            $table->bigInteger('id', true);
            $table->string('kode', 10)->nullable();
            $table->bigInteger('id_bangsal')->nullable();
            $table->integer('id_kelas')->nullable();
            $table->string('nama', 100)->nullable();
            $table->text('deskripsi')->nullable();
            $table->enum('status', ['0', '1'])->default('1');
            $table->dateTime('created_at')->useCurrent();
            $table->dateTime('updated_at')->nullable()->useCurrentOnUpdate();
            $table->dateTime('deleted_at');
            $table->integer('id_user')->nullable();
            $table->smallInteger('status_update_aplicares')->nullable()->default(0);
            $table->integer('total_bed')->nullable();
            $table->integer('total_bed_terpakai')->nullable();
            $table->integer('total_bed_kosong')->nullable();
            $table->smallInteger('status_update_sirs')->nullable()->default(0);

            $table->index('id_bangsal', $isMysql ? 'id_bangsal' : null, 'btree');
            $table->index('id_kelas', $isMysql ? 'id_kelas' : null, 'btree');
            $table->index('id_user', $isMysql ? 'id_user' : null, 'btree');
        });
    }

    public function down(): void
    {
        // Tabel yang diadopsi tetap menyimpan data SIMRS.
    }
};
