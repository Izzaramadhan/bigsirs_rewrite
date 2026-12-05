<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $isMysql = DB::connection()->getDriverName() === 'mysql';

        // Database yang sudah memuat dump lama memiliki tabel-tabel ini beserta datanya.
        if (! Schema::hasTable('ref_paket_tindakan')) {
            Schema::create('ref_paket_tindakan', function (Blueprint $table) {
                $table->engine = 'InnoDB';
                $table->charset = 'latin1';
                $table->collation = 'latin1_swedish_ci';

                $table->smallInteger('id', true);
                $table->string('nama')->nullable();
                $table->enum('status', ['1', '0'])->default('1');
                $table->timestamp('created_at')->useCurrent()->useCurrentOnUpdate();
                $table->dateTime('updated_at')->nullable();
                $table->dateTime('deleted_at')->nullable();
                $table->integer('id_user')->nullable();
            });
        }

        if (! Schema::hasTable('map_paket_tindakan')) {
            Schema::create('map_paket_tindakan', function (Blueprint $table) use ($isMysql) {
                $table->engine = 'InnoDB';
                $table->charset = 'latin1';
                $table->collation = 'latin1_swedish_ci';

                $table->smallInteger('id', true);
                $table->smallInteger('id_ref_paket_tindakan')->nullable()->index($isMysql ? 'id_ref_paket_tindakan' : null);
                $table->smallInteger('id_ref_tarif_tindakan')->nullable()->index($isMysql ? 'id_ref_tarif_tindakan' : null);
                $table->enum('status', ['0', '1'])->default('1');
                $table->timestamp('created_at')->useCurrent();
                $table->dateTime('updated_at')->nullable();
                $table->dateTime('deleted_at')->nullable();
                $table->smallInteger('id_user')->nullable();
            });
        }
    }

    public function down(): void
    {
        // Tabel yang diadopsi tetap menyimpan data SIMRS.
    }
};
