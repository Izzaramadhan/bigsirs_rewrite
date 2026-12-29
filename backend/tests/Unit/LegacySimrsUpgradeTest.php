<?php

use App\Enums\ActiveFlag;
use App\Models\Admission\Queue;
use Illuminate\Support\Facades\DB;

it('melengkapi tabel lama dan menormalkan hanya penanda yang tidak valid', function () {
    config(['database.connections.legacy_fixture' => ['driver' => 'sqlite', 'database' => ':memory:']]);

    try {
        DB::usingConnection('legacy_fixture', function () {
            DB::statement('CREATE TABLE ref_item_lab (id INTEGER PRIMARY KEY, lionic_code VARCHAR(10))');
            DB::statement("INSERT INTO ref_item_lab VALUES (1, '00123')");
            DB::statement('CREATE TABLE trx_admisi (id INTEGER PRIMARY KEY)');
            DB::statement('CREATE TABLE trx_rad_detail_pemeriksaan (id INTEGER PRIMARY KEY)');
            DB::statement('CREATE TABLE trx_tindakan_waktu_penatalasana_vk (id INTEGER PRIMARY KEY)');
            DB::statement('INSERT INTO trx_tindakan_waktu_penatalasana_vk VALUES (1)');
            DB::statement('CREATE TABLE ref_pasien (id INTEGER PRIMARY KEY, deleted_at DATETIME NOT NULL)');
            DB::statement("INSERT INTO ref_pasien VALUES (1, '0000-00-00 00:00:00'), (2, '2025-06-01 10:00:00')");
            DB::statement('CREATE TABLE ref_poliklinik (jenis TEXT)');
            DB::statement("INSERT INTO ref_poliklinik VALUES (''), ('igd')");
            foreach (['trx_antrian', 'ref_jenis_diet', 'ref_spesialisasi'] as $table) {
                DB::statement("CREATE TABLE $table (id INTEGER PRIMARY KEY, status TEXT, deleted_at DATETIME)");
                DB::statement("INSERT INTO $table (id, status) VALUES (1, ''), (2, '2'), (3, '1')");
            }

            $columns = require database_path('migrations/2026_12_29_000001_complete_legacy_clinical_columns.php');
            $markers = require database_path('migrations/2026_12_29_000002_normalize_legacy_simrs_markers.php');
            foreach ([$columns, $markers, $columns, $markers] as $migration) {
                $migration->up();
            }

            expect(DB::table('ref_item_lab')->value('lionic_code'))->toBe('00123')
                ->and(DB::table('ref_item_lab')->value('lionic_name'))->toBeNull()
                ->and(DB::table('trx_tindakan_waktu_penatalasana_vk')->value('jml_tdk_malam'))->toBe(0)
                ->and(DB::table('ref_pasien')->orderBy('id')->pluck('deleted_at')->all())->toBe([null, '2025-06-01 10:00:00'])
                ->and(DB::table('ref_poliklinik')->pluck('jenis')->all())->toBe([null, 'igd'])
                ->and(DB::table('ref_jenis_diet')->orderBy('id')->pluck('status')->all())->toBe(['0', '0', '1'])
                ->and(DB::table('ref_spesialisasi')->orderBy('id')->pluck('status')->all())->toBe(['0', '0', '1']);

            $queue = Queue::findOrFail(2);
            expect($queue->status)->toBe(ActiveFlag::Inactive)
                ->and($queue->getAttributes()['status'])->toBe('2')
                ->and(Queue::findOrFail(3)->status)->toBe(ActiveFlag::Active);
        });
    } finally {
        DB::purge('legacy_fixture');
    }
});
