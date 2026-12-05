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

        // Database yang sudah memuat dump lama memiliki tabel ini beserta datanya.
        if (! Schema::hasTable('map_ref_tindakan_user')) {
            Schema::create('map_ref_tindakan_user', function (Blueprint $table) use ($isMysql) {
                $table->engine = 'InnoDB';
                $table->charset = 'latin1';
                $table->collation = 'latin1_swedish_ci';

                $table->integer('id', true);
                $table->integer('id_ref_tindakan')->index($isMysql ? 'id_ref_tindakan' : null);
                $table->integer('id_aktor')->index($isMysql ? 'id_aktor' : null);
                $table->timestamp('created_at')->useCurrent();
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
