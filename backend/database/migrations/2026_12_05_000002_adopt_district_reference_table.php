<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('ref_kecamatan')) {
            Schema::create('ref_kecamatan', function (Blueprint $table) {
                $table->engine = 'InnoDB';
                $table->charset = 'utf8';
                $table->collation = 'utf8_unicode_ci';

                $table->char('id', 7)->primary();
                $table->char('id_kabupaten', 4)->index('districts_id_index');
                $table->string('nama');
                $table->string('kode_kecamatan', 50);
                $table->timestamp('created_at')->useCurrent()->useCurrentOnUpdate();
                $table->dateTime('updated_at');
                $table->dateTime('deleted_at');
                $table->integer('id_user');
                $table->integer('status')->nullable()->default(1);

                $table->foreign('id_kabupaten', 'ref_kecamatan_ibfk_1')->references('id')->on('ref_kabupaten')
                    ->cascadeOnDelete()->cascadeOnUpdate();
            });
        }

        if (DB::connection()->getDriverName() !== 'mysql') {
            return;
        }

        if (! collect(Schema::getForeignKeys('ref_kecamatan'))->contains('name', 'ref_kecamatan_ibfk_1')) {
            Schema::table('ref_kecamatan', function (Blueprint $table) {
                $table->foreign('id_kabupaten', 'ref_kecamatan_ibfk_1')->references('id')->on('ref_kabupaten')
                    ->cascadeOnDelete()->cascadeOnUpdate();
            });
        }

        $database = DB::connection()->getDatabaseName();
        if (Schema::hasTable('ref_kelurahan') && ! collect(Schema::getViews($database))->contains('name', 'ref_wilayah')) {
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
        // Tabel yang diadopsi dan objek dependensinya tetap menyimpan data SIMRS.
    }
};
