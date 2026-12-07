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
        if (Schema::hasTable('ref_lantai')) {
            return;
        }

        $isMysql = Schema::getConnection()->getDriverName() === 'mysql';

        Schema::create('ref_lantai', function (Blueprint $table) use ($isMysql) {
            $table->engine = 'InnoDB';
            $table->charset = 'latin1';
            $table->collation = 'latin1_swedish_ci';

            $table->bigInteger('id', true);
            $table->bigInteger('id_gedung')->nullable();
            $table->string('nama', 100)->nullable();
            $table->text('deskripsi')->nullable();
            $table->enum('status', ['1', '0'])->default('1');
            $table->dateTime('created_at')->useCurrent();
            $table->dateTime('updated_at')->default(DeletedMarker::ZERO)->useCurrentOnUpdate();
            $table->dateTime('deleted_at')->default(DeletedMarker::ZERO);
            $table->integer('id_user')->nullable();

            $table->index('id_gedung', $isMysql ? 'id_gedung' : null, 'btree');
            $table->index('id_user', $isMysql ? 'id_user' : null, 'btree');
        });
    }

    public function down(): void
    {
        // Tabel yang diadopsi tetap menyimpan data SIMRS.
    }
};
