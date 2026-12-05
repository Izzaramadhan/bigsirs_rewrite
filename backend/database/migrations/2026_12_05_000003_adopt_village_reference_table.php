<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('ref_kelurahan')) {
            Schema::create('ref_kelurahan', function (Blueprint $table) {
                $table->engine = 'InnoDB';
                $table->charset = 'utf8';
                $table->collation = 'utf8_unicode_ci';

                $table->integer('id', true);
                $table->string('kode_kelurahan', 50)->nullable();
                $table->char('id_kecamatan', 7)->nullable();
                $table->string('nama')->nullable();
                $table->integer('status')->default(1);
                $table->dateTime('created_at')->nullable()->useCurrent();
                $table->dateTime('updated_at')->nullable();
                $table->dateTime('deleted_at');
                $table->integer('id_user')->nullable();

                $isMysql = DB::connection()->getDriverName() === 'mysql';

                $table->index('id_user', $isMysql ? 'id_user' : null, 'btree');
                $table->index('id_kecamatan', 'villages_district_id_index', 'btree');
            });
        }

        if (DB::connection()->getDriverName() !== 'mysql') {
            return;
        }

        $database = DB::connection()->getDatabaseName();
        if (Schema::hasTable('ref_kecamatan')
            && Schema::hasTable('ref_kabupaten')
            && Schema::hasTable('ref_provinsi')
            && ! collect(Schema::getViews($database))->contains('name', 'ref_wilayah')) {
            DB::statement(<<<'SQL'
                CREATE VIEW ref_wilayah AS
                SELECT CONCAT_WS(' ', a.nama, b.nama) AS kelurahan_kecamatan,
                       a.nama AS kelurahan, b.nama AS kecamatan, c.nama AS kabupaten, d.nama AS provinsi,
                       a.id AS id_kelurahan, b.id AS id_kecamatan, c.id AS id_kabupaten, d.id AS id_provinsi
                FROM ref_kelurahan AS a
                JOIN ref_kecamatan AS b ON b.id = a.id_kecamatan
                JOIN ref_kabupaten AS c ON c.id = b.id_kabupaten
                JOIN ref_provinsi AS d ON d.id = c.id_provinsi
                WHERE a.status = '1'
                SQL);
        }
    }

    public function down(): void
    {
        // Tabel yang diadopsi dan view dependensinya tetap menyimpan data SIMRS.
    }
};
