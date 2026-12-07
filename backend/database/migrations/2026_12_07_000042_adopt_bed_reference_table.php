<?php

use App\Enums\DeletedMarker;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Database yang sudah memuat dump lama memiliki tabel ini beserta datanya.
        if (Schema::hasTable('ref_bed')) {
            return;
        }

        $isMysql = Schema::getConnection()->getDriverName() === 'mysql';

        Schema::create('ref_bed', function (Blueprint $table) use ($isMysql) {
            $table->engine = 'InnoDB';
            $table->charset = 'latin1';
            $table->collation = 'latin1_swedish_ci';

            $table->bigInteger('id', true);
            $table->integer('id_kamar')->nullable();
            $table->string('nama', 100)->nullable();
            $table->text('deskripsi')->nullable();
            $table->enum('tersedia', ['kosong', 'terpakai'])->nullable()->default('kosong');
            $table->enum('status', ['0', '1'])->default('1');
            $table->dateTime('created_at')->useCurrent();
            $table->dateTime('updated_at')->default(DeletedMarker::ZERO)->useCurrentOnUpdate();
            $table->dateTime('deleted_at')->default(DeletedMarker::ZERO);
            $table->integer('id_user')->nullable();

            $table->index('id_kamar', $isMysql ? 'id_kamar' : null, 'btree');
            $table->index('id_user', $isMysql ? 'id_user' : null, 'btree');
        });
    }

    public function down(): void
    {
        // Tabel yang diadopsi tetap menyimpan data SIMRS.
    }
};
