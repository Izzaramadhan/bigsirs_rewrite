<?php

use App\Models\Examination\PrescriptionCompound;
use App\Models\Examination\PrescriptionOrder;
use App\Models\Examination\PrescriptionOrderItem;
use Illuminate\Support\Facades\DB;

it('melengkapi skema resep lama tanpa mengganti kolom atau data yang sudah ada', function () {
    config(['database.connections.legacy_rx' => ['driver' => 'sqlite', 'database' => ':memory:']]);

    try {
        DB::usingConnection('legacy_rx', function () {
            DB::statement('CREATE TABLE trx_resep (id INTEGER PRIMARY KEY, naratif TEXT)');
            DB::statement('CREATE TABLE trx_resep_detail (id INTEGER PRIMARY KEY, id_resep INTEGER, jenis TEXT)');
            DB::statement('CREATE TABLE trx_racikan (id INTEGER PRIMARY KEY)');
            DB::table('trx_resep')->insert(['id' => 1, 'naratif' => 'Catatan lama']);
            DB::table('trx_resep_detail')->insert(['id' => 1, 'id_resep' => 1, 'jenis' => 'satuan']);

            $migration = require database_path('migrations/2026_12_29_000005_complete_legacy_prescription_columns.php');
            $migration->up();
            $migration->up();

            expect(DB::table('trx_resep')->value('naratif'))->toBe('Catatan lama')
                ->and(DB::table('trx_resep_detail')->value('jenis'))->toBe('satuan');

            $schema = DB::connection()->getSchemaBuilder();
            expect($schema->getColumnListing((new PrescriptionOrder)->getTable()))
                ->toContain('naratif', 'detail_rujukan', 'dibawa_pulang', 'penyerahan_obat')
                ->and($schema->getColumnListing((new PrescriptionOrderItem)->getTable()))
                ->toContain('id_satuan', 'jenis', 'aturan_pakai', 'send_bpjs', 'obat_kronis')
                ->and($schema->getColumnListing((new PrescriptionCompound)->getTable()))
                ->toContain('aturan_pakai', 'dibawa_pulang');
        });
    } finally {
        DB::purge('legacy_rx');
    }
});
