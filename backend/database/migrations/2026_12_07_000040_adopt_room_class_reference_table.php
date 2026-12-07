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
        if (Schema::hasTable('ref_kelas')) {
            return;
        }

        $isMysql = Schema::getConnection()->getDriverName() === 'mysql';

        Schema::create('ref_kelas', function (Blueprint $table) use ($isMysql) {
            $table->engine = 'InnoDB';
            $table->charset = 'latin1';
            $table->collation = 'latin1_swedish_ci';

            $table->integer('id', true);
            $table->string('nama', 50)->nullable();
            $table->string('deskripsi', 50)->nullable();
            $table->decimal('harga', 10, 0)->nullable();
            $table->enum('status', ['0', '1'])->default('1');
            $table->dateTime('created_at')->useCurrent();
            $table->dateTime('updated_at')->default(DeletedMarker::ZERO)->useCurrentOnUpdate();
            $table->dateTime('deleted_at');
            $table->integer('id_user')->nullable();
            $table->string('kode_aplicares', 5)->nullable();
            $table->string('kode', 10)->nullable();
            $table->string('kode_sirs', 100)->nullable();

            $table->index('id_user', $isMysql ? 'id_user' : null, 'btree');
        });
    }

    public function down(): void
    {
        // Tabel yang diadopsi tetap menyimpan data SIMRS.
    }
};
