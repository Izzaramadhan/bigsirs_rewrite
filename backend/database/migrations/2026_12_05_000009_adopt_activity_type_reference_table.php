<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Database yang sudah memuat dump lama memiliki tabel ini beserta datanya.
        if (Schema::hasTable('ref_jenis_kegiatan')) {
            return;
        }

        Schema::create('ref_jenis_kegiatan', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'latin1';
            $table->collation = 'latin1_swedish_ci';

            $table->integer('id', true);
            $table->integer('id_user')->nullable();
            $table->integer('parent_id')->nullable();
            $table->string('nama', 100);
            $table->boolean('status')->default(true);
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->nullable()->useCurrentOnUpdate();
            $table->timestamp('deleted_at')->nullable();
            $table->string('tipe', 255)->nullable();

            $isMysql = DB::connection()->getDriverName() === 'mysql';
            $table->index('parent_id', $isMysql ? 'parent_id' : null, 'btree');
            $table->foreign('parent_id', 'ref_jenis_kegiatan_ibfk_1')
                ->references('id')
                ->on('ref_jenis_kegiatan')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
        });
    }

    public function down(): void
    {
        // Tabel yang diadopsi tetap menyimpan data SIMRS.
    }
};
