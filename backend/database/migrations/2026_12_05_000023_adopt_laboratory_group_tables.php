<?php

use App\Enums\DeletedMarker;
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
        if (! Schema::hasTable('ref_grup_lab')) {
            Schema::create('ref_grup_lab', function (Blueprint $table) {
                $table->engine = 'InnoDB';
                $table->charset = 'utf8mb4';
                $table->collation = 'utf8mb4_general_ci';

                $table->integer('id', true);
                $table->string('nama', 50)->nullable();
                $table->integer('id_kategori_lab')->nullable();
                $table->text('deskripsi')->nullable();
                $table->float('harga', 23)->nullable();
                $table->float('diskon', 23)->nullable();
                $table->enum('status', ['0', '1', '2'])->nullable()->default('1');
                $table->dateTime('created_at')->nullable()->useCurrent();
                $table->dateTime('updated_at')->nullable();
                $table->dateTime('deleted_at')->nullable();
                $table->integer('id_user')->nullable();
                $table->float('harga_jaspel', 23)->nullable();
                $table->text('loinc_code')->nullable();
                $table->text('loinc_url')->nullable();
                $table->text('snomed_code')->nullable();
                $table->text('snomed_url')->nullable();
            });
        }

        if (! Schema::hasTable('map_grup_item_lab')) {
            Schema::create('map_grup_item_lab', function (Blueprint $table) use ($isMysql) {
                $table->engine = 'InnoDB';
                $table->charset = 'utf8mb4';
                $table->collation = 'utf8mb4_general_ci';

                $table->integer('id', true);
                $table->integer('id_grup')->nullable()->index($isMysql ? 'id_grup' : null);
                $table->integer('id_item')->nullable()->index($isMysql ? 'id_item' : null);
                $table->enum('status', ['0', '1'])->default('1');
                $table->timestamp('created_at')->useCurrent()->useCurrentOnUpdate();
                $table->timestamp('deleted_at')->default(DeletedMarker::ZERO);
            });
        }
    }

    public function down(): void
    {
        // Tabel yang diadopsi tetap menyimpan data SIMRS.
    }
};
