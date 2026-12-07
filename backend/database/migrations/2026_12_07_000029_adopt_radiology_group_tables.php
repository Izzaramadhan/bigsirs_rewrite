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
        if (! Schema::hasTable('ref_grup_rad')) {
            Schema::create('ref_grup_rad', function (Blueprint $table) {
                $table->engine = 'InnoDB';
                $table->charset = 'latin1';
                $table->collation = 'latin1_swedish_ci';

                $table->integer('id', true);
                $table->integer('id_kategori_rad')->nullable();
                $table->integer('id_tipe_rad')->nullable();
                $table->string('nama')->nullable();
                $table->integer('harga')->nullable();
                $table->integer('harga_interpretasi')->nullable();
                $table->string('deskripsi')->nullable();
                $table->integer('status')->default(1);
                $table->dateTime('created_at')->useCurrent();
                $table->dateTime('updated_at')->nullable();
                $table->dateTime('deleted_at')->nullable();
                $table->integer('id_user')->default(1);
                $table->integer('id_ref_jenis_kegiatan')->nullable();
                $table->text('loinc_code')->nullable();
                $table->text('loinc_url')->nullable();

                $table->foreign('id_ref_jenis_kegiatan', 'ref_grup_rad_ibfk_1')
                    ->references('id')
                    ->on('ref_jenis_kegiatan')
                    ->nullOnDelete()
                    ->cascadeOnUpdate();
            });
        } elseif (
            DB::connection()->getDriverName() === 'mysql'
            && Schema::hasTable('ref_jenis_kegiatan')
            && ! collect(Schema::getForeignKeys('ref_grup_rad'))->contains('name', 'ref_grup_rad_ibfk_1')
        ) {
            Schema::table('ref_grup_rad', function (Blueprint $table) {
                $table->foreign('id_ref_jenis_kegiatan', 'ref_grup_rad_ibfk_1')
                    ->references('id')
                    ->on('ref_jenis_kegiatan')
                    ->nullOnDelete()
                    ->cascadeOnUpdate();
            });
        }

        if (! Schema::hasTable('map_grup_kelompok_rad')) {
            Schema::create('map_grup_kelompok_rad', function (Blueprint $table) {
                $table->engine = 'InnoDB';
                $table->charset = 'latin1';
                $table->collation = 'latin1_swedish_ci';

                $isMysql = DB::connection()->getDriverName() === 'mysql';

                $table->integer('id', true);
                $table->integer('id_grup_rad')->nullable()->index($isMysql ? 'id_grup_rad' : null);
                $table->integer('id_kelompok_rad')->nullable()->index($isMysql ? 'id_kelompok_rad' : null);
                $table->integer('status')->default(1);
                $table->dateTime('created_at')->useCurrent();
                $table->dateTime('updated_at')->default(DeletedMarker::ZERO)->useCurrentOnUpdate();
                $table->dateTime('deleted_at');
                $table->integer('id_user');
            });
        }
    }

    public function down(): void
    {
        // Tabel yang diadopsi tetap menyimpan data SIMRS.
    }
};
