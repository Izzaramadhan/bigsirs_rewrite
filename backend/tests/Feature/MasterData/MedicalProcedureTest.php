<?php

use App\Enums\ActiveFlag;
use App\Enums\DeletedMarker;
use App\Enums\PolyclinicServiceType;
use App\Models\MasterData\District;
use App\Models\MasterData\Icd9Cm;
use App\Models\MasterData\MedicalProcedure;
use App\Models\MasterData\MedicalProcedurePolyclinic;
use App\Models\MasterData\MedicalProcedureReportGroup;
use App\Models\MasterData\MedicalProcedureTariffComponent;
use App\Models\MasterData\Polyclinic;
use App\Models\MasterData\ProcedureCategory;
use App\Models\MasterData\ReportGroup;
use App\Models\MasterData\TariffComponent;
use App\Models\MasterData\TariffType;
use App\Models\MasterData\TariffTypeComponent;
use App\Models\User;
use App\Support\Editor;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Support\Auth;

beforeEach(function () {
    $this->staff = User::factory()->create();

    $this->fixtures = Editor::actAs($this->staff->id, function (): array {
        $catKon = ProcedureCategory::create(['kode' => 'KON', 'nama' => 'Konsultasi', 'deskripsi' => 'Konsultasi medis', 'status' => 1]);
        $catGig = ProcedureCategory::create(['kode' => 'GIG', 'nama' => 'Tindakan Gigi', 'deskripsi' => 'Pelayanan gigi', 'status' => 1]);
        $catInactive = ProcedureCategory::create(['kode' => 'OFF', 'nama' => 'Kategori Nonaktif', 'deskripsi' => '-', 'status' => 0]);

        $jmd = TariffComponent::create(['kode' => 'JMD', 'nama' => 'Jasa Medis', 'status' => ActiveFlag::Active]);
        $srp = TariffComponent::create(['kode' => 'SRP', 'nama' => 'Sarana Prasarana', 'status' => ActiveFlag::Active]);
        $bhp = TariffComponent::create(['kode' => 'BHP', 'nama' => 'BHP', 'status' => ActiveFlag::Active]);

        $ttUmum = TariffType::create(['kode' => 'UMU', 'nama' => 'Tarif Umum', 'deskripsi' => 'Umum', 'status' => 1]);
        TariffTypeComponent::create(['id_jenis_tarif' => $ttUmum->id, 'id_komponen' => $jmd->id, 'persen' => 60, 'status' => ActiveFlag::Active]);
        TariffTypeComponent::create(['id_jenis_tarif' => $ttUmum->id, 'id_komponen' => $srp->id, 'persen' => 40, 'status' => ActiveFlag::Active]);

        $ttBpjs = TariffType::create(['kode' => 'JKN', 'nama' => 'Tarif BPJS', 'deskripsi' => 'JKN', 'status' => 1]);
        TariffTypeComponent::create(['id_jenis_tarif' => $ttBpjs->id, 'id_komponen' => $bhp->id, 'persen' => 100, 'status' => ActiveFlag::Active]);

        $ttInactive = TariffType::create(['kode' => 'OFF', 'nama' => 'Tarif Nonaktif', 'deskripsi' => 'Off', 'status' => 0]);
        TariffTypeComponent::create(['id_jenis_tarif' => $ttInactive->id, 'id_komponen' => $jmd->id, 'persen' => 100, 'status' => ActiveFlag::Active]);

        $poliUmum = Polyclinic::create(['kode' => 'UMU', 'nama' => 'Poliklinik Umum', 'jenis' => PolyclinicServiceType::RawatJalan, 'kuota' => 20, 'kuota_jkn' => 10, 'status' => ActiveFlag::Active]);
        $poliGigi = Polyclinic::create(['kode' => 'GIG', 'nama' => 'Poliklinik Gigi', 'jenis' => PolyclinicServiceType::RawatJalan, 'kuota' => 20, 'kuota_jkn' => 10, 'status' => ActiveFlag::Active]);

        $icd1 = Icd9Cm::create(['kode' => '89.52', 'nama' => 'Electrocardiogram', 'status' => 1]);
        $icd2 = Icd9Cm::create(['kode' => '87.49', 'nama' => 'Other chest x-ray', 'status' => 1]);

        $rg1 = ReportGroup::create(['nama' => 'Rawat Jalan', 'deskripsi' => 'RL3.1', 'tipe' => 'RL3.1', 'type' => 'RL3.1', 'status' => ActiveFlag::Active]);
        $rg2 = ReportGroup::create(['nama' => 'Pelayanan Gigi', 'deskripsi' => 'RL3.3', 'tipe' => 'RL3.3', 'type' => 'RL3.3', 'status' => ActiveFlag::Active]);

        return compact('catKon', 'catGig', 'catInactive', 'jmd', 'srp', 'bhp', 'ttUmum', 'ttBpjs', 'ttInactive', 'poliUmum', 'poliGigi', 'icd1', 'icd2', 'rg1', 'rg2');
    });
});

it('mengatur izin CRUD Tindakan, lookup form, dan akses baca lookup untuk modul pemakai', function (string $consumerMenu) {
    $this->getJson(route('v1.master-data.procedures.index'))->assertUnauthorized();
    $this->postJson(route('v1.master-data.procedures.store'), [])->assertUnauthorized();
    $this->getJson(route('v1.master-data.procedures.export'))->assertUnauthorized();
    $this->getJson(route('v1.lookups.procedures'))->assertUnauthorized();
    $this->getJson(route('v1.lookups.icd9-cms'))->assertUnauthorized();
    $this->getJson(route('v1.lookups.report-groups'))->assertUnauthorized();

    Auth::signIn(User::factory()->create(), menus: [District::MENU_LINK]);
    $this->getJson(route('v1.master-data.procedures.index'))->assertForbidden();
    $this->getJson(route('v1.lookups.procedures'))->assertForbidden();
    $this->getJson(route('v1.lookups.icd9-cms'))->assertForbidden();
    $this->getJson(route('v1.lookups.report-groups'))->assertForbidden();

    Auth::signIn($this->staff, menus: [MedicalProcedure::MENU_LINK]);
    $created = $this->postJson(route('v1.master-data.procedures.store'), [
        'code' => 'TND-001',
        'name' => 'Pemeriksaan EKG',
        'procedure_category_id' => $this->fixtures['catKon']->id,
        'icd9_cm_id' => $this->fixtures['icd1']->id,
        'is_visible' => true,
        'polyclinics' => [$this->fixtures['poliUmum']->id],
        'report_groups' => [$this->fixtures['rg1']->id],
        'tariffs' => [[
            'tariff_type_id' => $this->fixtures['ttUmum']->id,
            'components' => [
                ['tariff_component_id' => $this->fixtures['jmd']->id, 'amount' => 60000],
                ['tariff_component_id' => $this->fixtures['srp']->id, 'amount' => 40000],
            ],
        ]],
    ])->assertCreated();

    $procedureId = $created->json('data.id');
    $this->getJson(route('v1.lookups.icd9-cms'))->assertOk()->assertJsonCount(2, 'data');
    $this->getJson(route('v1.lookups.report-groups'))->assertOk()->assertJsonCount(2, 'data');
    $this->getJson(route('v1.lookups.polyclinics'))->assertOk()->assertJsonCount(2, 'data');
    $this->getJson(route('v1.lookups.procedure-categories'))->assertOk()->assertJsonCount(2, 'data');
    $this->getJson(route('v1.lookups.tariff-types'))->assertOk()->assertJsonCount(2, 'data');

    Auth::signIn(User::factory()->create(), menus: [$consumerMenu]);
    $this->getJson(route('v1.lookups.procedures'))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.code', 'TND-001')
        ->assertJsonPath('data.0.tariffs.0.total_amount', 100000);

    $this->getJson(route('v1.master-data.procedures.index'))->assertForbidden();
    $this->getJson(route('v1.master-data.procedures.show', $procedureId))->assertForbidden();
    $this->postJson(route('v1.master-data.procedures.store'), [])->assertForbidden();
    $this->putJson(route('v1.master-data.procedures.update', $procedureId), [])->assertForbidden();
    $this->patchJson(route('v1.master-data.procedures.visibility', $procedureId), ['is_visible' => false])->assertForbidden();
    $this->deleteJson(route('v1.master-data.procedures.destroy', $procedureId))->assertForbidden();
    $this->getJson(route('v1.master-data.procedures.export'))->assertForbidden();
})->with(['masterdata/paket_tindakan/', 'masterdata/tindakan_user/']);

it('membuat, menampilkan, memperbarui penuh dan parsial beserta breakdown tarif, poliklinik, kelompok laporan, serta mengubah status visibilitas', function () {
    Auth::signIn($this->staff, menus: [MedicalProcedure::MENU_LINK]);

    $created = $this->postJson(route('v1.master-data.procedures.store'), [
        'code' => '  TND-EKG-01  ',
        'name' => '  Pemeriksaan EKG 12 Lead  ',
        'procedure_category_id' => $this->fixtures['catKon']->id,
        'icd9_cm_id' => $this->fixtures['icd1']->id,
        'is_visible' => true,
        'polyclinics' => [$this->fixtures['poliUmum']->id, $this->fixtures['poliGigi']->id],
        'report_groups' => [$this->fixtures['rg1']->id],
        'tariffs' => [
            [
                'tariff_type_id' => $this->fixtures['ttUmum']->id,
                'components' => [
                    ['tariff_component_id' => $this->fixtures['jmd']->id, 'amount' => 90000],
                    ['tariff_component_id' => $this->fixtures['srp']->id, 'amount' => 60000],
                ],
            ],
            [
                'tariff_type_id' => $this->fixtures['ttBpjs']->id,
                'components' => [
                    ['tariff_component_id' => $this->fixtures['bhp']->id, 'amount' => 85000],
                ],
            ],
        ],
    ])
        ->assertCreated()
        ->assertJsonPath('data.code', 'TND-EKG-01')
        ->assertJsonPath('data.name', 'Pemeriksaan EKG 12 Lead')
        ->assertJsonPath('data.price', 150000)
        ->assertJsonPath('data.icd9_cm.code', '89.52')
        ->assertJsonPath('data.tariffs.0.total_amount', 150000)
        ->assertJsonPath('data.tariffs.1.total_amount', 85000)
        ->assertJsonCount(2, 'data.polyclinics')
        ->assertJsonCount(1, 'data.report_groups');

    $id = $created->json('data.id');
    $firstCompPivotId = $created->json('data.tariffs.0.components.0.id');
    $secondCompPivotId = $created->json('data.tariffs.0.components.1.id');

    $this->assertDatabaseHas('ref_tarif_tindakan', [
        'id' => $id,
        'id_jenis_tarif' => $this->fixtures['ttUmum']->id,
        'id_kategori' => $this->fixtures['catKon']->id,
        'harga' => 150000,
        'icd9_code' => '89.52',
        'status' => '1',
    ]);

    // Update penuh: hapus tarif BPJS, ubah nominal tarif Umum, ganti poliklinik & bersihkan ICD9
    $this->putJson(route('v1.master-data.procedures.update', $id), [
        'code' => 'TND-EKG-01',
        'name' => 'Pemeriksaan EKG Baru',
        'procedure_category_id' => $this->fixtures['catGig']->id,
        'icd9_cm_id' => null,
        'is_visible' => true,
        'polyclinics' => [$this->fixtures['poliGigi']->id],
        'report_groups' => [$this->fixtures['rg2']->id],
        'tariffs' => [[
            'tariff_type_id' => $this->fixtures['ttUmum']->id,
            'components' => [
                ['id' => $firstCompPivotId, 'tariff_component_id' => $this->fixtures['jmd']->id, 'amount' => 100000],
                ['id' => $secondCompPivotId, 'tariff_component_id' => $this->fixtures['srp']->id, 'amount' => 75000],
            ],
        ]],
    ])
        ->assertOk()
        ->assertJsonPath('data.name', 'Pemeriksaan EKG Baru')
        ->assertJsonPath('data.price', 175000)
        ->assertJsonPath('data.icd9_cm_id', null)
        ->assertJsonPath('data.icd9_cm', null)
        ->assertJsonCount(1, 'data.tariffs')
        ->assertJsonCount(1, 'data.polyclinics')
        ->assertJsonPath('data.polyclinics.0.id', $this->fixtures['poliGigi']->id)
        ->assertJsonPath('data.report_groups.0.id', $this->fixtures['rg2']->id);

    expect(MedicalProcedureTariffComponent::query()->count())->toBe(2)
        ->and(MedicalProcedureTariffComponent::query()->withDeleted()->count())->toBe(3)
        ->and(MedicalProcedurePolyclinic::query()->count())->toBe(1)
        ->and(MedicalProcedureReportGroup::query()->count())->toBe(1);

    // PATCH parsial: hanya ubah nama, relasi tetap utuh
    $this->patchJson(route('v1.master-data.procedures.update', $id), [
        'name' => 'Pemeriksaan EKG Parsial',
    ])
        ->assertOk()
        ->assertJsonPath('data.name', 'Pemeriksaan EKG Parsial')
        ->assertJsonPath('data.price', 175000)
        ->assertJsonCount(1, 'data.tariffs')
        ->assertJsonCount(1, 'data.polyclinics');

    // Toggle visibility
    $this->patchJson(route('v1.master-data.procedures.visibility', $id), [
        'is_visible' => false,
    ])
        ->assertOk()
        ->assertJsonPath('data.is_visible', false);

    $this->assertDatabaseHas('ref_tarif_tindakan', ['id' => $id, 'status' => '0']);
});

it('memvalidasi keunikan kode/nama, relasi tarif, batas karakter, dan mendukung status legacy bernilai 2', function () {
    Auth::signIn($this->staff, menus: [MedicalProcedure::MENU_LINK]);

    $this->postJson(route('v1.master-data.procedures.store'), [
        'code' => 'DUP-01',
        'name' => 'Tindakan Unik',
        'procedure_category_id' => $this->fixtures['catKon']->id,
        'tariffs' => [[
            'tariff_type_id' => $this->fixtures['ttUmum']->id,
            'components' => [
                ['tariff_component_id' => $this->fixtures['jmd']->id, 'amount' => 50000],
                ['tariff_component_id' => $this->fixtures['srp']->id, 'amount' => 25000],
            ],
        ]],
    ])->assertCreated();

    // Duplikat kode & nama (case-insensitive)
    $this->postJson(route('v1.master-data.procedures.store'), [
        'code' => 'dup-01',
        'name' => 'Tindakan Lain',
        'procedure_category_id' => $this->fixtures['catKon']->id,
        'tariffs' => [[
            'tariff_type_id' => $this->fixtures['ttUmum']->id,
            'components' => [['tariff_component_id' => $this->fixtures['jmd']->id, 'amount' => 10000]],
        ]],
    ])->assertUnprocessable()->assertJsonValidationErrors(['code']);

    $this->postJson(route('v1.master-data.procedures.store'), [
        'code' => 'UNIQ-02',
        'name' => 'tindakan unik',
        'procedure_category_id' => $this->fixtures['catKon']->id,
        'tariffs' => [[
            'tariff_type_id' => $this->fixtures['ttUmum']->id,
            'components' => [['tariff_component_id' => $this->fixtures['jmd']->id, 'amount' => 10000]],
        ]],
    ])->assertUnprocessable()->assertJsonValidationErrors(['name']);

    // Komponen bukan bagian jenis tarif
    $this->postJson(route('v1.master-data.procedures.store'), [
        'name' => 'Komponen Salah',
        'procedure_category_id' => $this->fixtures['catKon']->id,
        'tariffs' => [[
            'tariff_type_id' => $this->fixtures['ttUmum']->id,
            'components' => [['tariff_component_id' => $this->fixtures['bhp']->id, 'amount' => 10000]],
        ]],
    ])->assertUnprocessable()->assertJsonValidationErrors(['tariffs.0.components.0.tariff_component_id']);

    // Kategori atau jenis tarif nonaktif ditolak saat create
    $this->postJson(route('v1.master-data.procedures.store'), [
        'name' => 'Kategori Off',
        'procedure_category_id' => $this->fixtures['catInactive']->id,
        'tariffs' => [[
            'tariff_type_id' => $this->fixtures['ttUmum']->id,
            'components' => [['tariff_component_id' => $this->fixtures['jmd']->id, 'amount' => 10000]],
        ]],
    ])->assertUnprocessable()->assertJsonValidationErrors(['procedure_category_id']);

    $this->postJson(route('v1.master-data.procedures.store'), [
        'name' => 'Tarif Off',
        'procedure_category_id' => $this->fixtures['catKon']->id,
        'tariffs' => [[
            'tariff_type_id' => $this->fixtures['ttInactive']->id,
            'components' => [['tariff_component_id' => $this->fixtures['jmd']->id, 'amount' => 10000]],
        ]],
    ])->assertUnprocessable()->assertJsonValidationErrors(['tariffs.0.tariff_type_id']);

    // Legacy status '2' tetap bisa dibaca dan difilter sebagai hidden
    $legacyProc = MedicalProcedure::create([
        'kode' => 'LEG-2',
        'nama' => 'Tindakan Legacy Status 2',
        'id_kategori' => $this->fixtures['catKon']->id,
        'id_jenis_tarif' => $this->fixtures['ttUmum']->id,
        'harga' => 45000,
        'status' => '2',
    ]);

    $this->getJson(route('v1.master-data.procedures.show', $legacyProc))
        ->assertOk()
        ->assertJsonPath('data.is_visible', false)
        ->assertJsonPath('data.tariffs.0.tariff_type_id', $this->fixtures['ttUmum']->id)
        ->assertJsonPath('data.tariffs.0.total_amount', 45000);
});

it('memfilter, mencari, mengurutkan dengan aman, dan menjaga jumlah query index tetap konstan', function () {
    Auth::signIn($this->staff, menus: [MedicalProcedure::MENU_LINK]);

    $createProcedure = function (string $code, string $name, int $categoryId, int $tariffTypeId, int $amount, int $poliId, bool $visible = true): MedicalProcedure {
        $proc = MedicalProcedure::create([
            'kode' => $code,
            'nama' => $name,
            'id_kategori' => $categoryId,
            'id_jenis_tarif' => $tariffTypeId,
            'harga' => $amount,
            'status' => $visible ? '1' : '0',
            'icd9_code' => '89.52',
        ]);
        $ttc = TariffTypeComponent::query()->where('id_jenis_tarif', $tariffTypeId)->firstOrFail();
        MedicalProcedureTariffComponent::create([
            'id_tarif_tindakan' => $proc->id,
            'id_map_jenis_tarif_komponen' => $ttc->id,
            'harga' => $amount,
            'status' => ActiveFlag::Active,
        ]);
        MedicalProcedurePolyclinic::create([
            'id_ref_tarif_tindakan' => $proc->id,
            'id_poliklinik' => $poliId,
            'status' => ActiveFlag::Active,
        ]);

        return $proc;
    };

    $createProcedure('100%_MATCH', 'Konsultasi 100% Khusus', $this->fixtures['catKon']->id, $this->fixtures['ttUmum']->id, 100000, $this->fixtures['poliUmum']->id, true);
    $createProcedure('GIG-01', 'Tambal Gigi BPJS', $this->fixtures['catGig']->id, $this->fixtures['ttBpjs']->id, 120000, $this->fixtures['poliGigi']->id, false);

    // Pencarian literal wildcard '%'
    $this->getJson(route('v1.master-data.procedures.index', ['search' => '100%']))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.code', '100%_MATCH');

    // Filter kombinasi kategori + jenis tarif + visibilitas
    $this->getJson(route('v1.master-data.procedures.index', [
        'category_id' => $this->fixtures['catGig']->id,
        'tariff_type_id' => $this->fixtures['ttBpjs']->id,
        'is_visible' => 'false',
    ]))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.code', 'GIG-01');

    // Lookup options mengecualikan nonaktif kecuali saat diminta via ids
    $hiddenId = MedicalProcedure::query()->where('kode', 'GIG-01')->value('id');
    $this->getJson(route('v1.lookups.procedures', ['is_visible' => 'true']))
        ->assertOk()
        ->assertJsonCount(1, 'data');

    $this->getJson(route('v1.lookups.procedures', ['is_visible' => 'true', 'ids' => (string) $hiddenId]))
        ->assertOk()
        ->assertJsonCount(2, 'data');

    // Uji N+1: query count untuk 2 item vs 12 item harus konstan
    DB::enableQueryLog();
    DB::flushQueryLog();
    $this->getJson(route('v1.master-data.procedures.index', ['per_page' => 20]))->assertOk();
    $smallCount = count(DB::getQueryLog());

    for ($i = 1; $i <= 10; $i++) {
        $createProcedure("BULK-{$i}", "Tindakan Massal {$i}", $this->fixtures['catKon']->id, $this->fixtures['ttUmum']->id, 50000 + $i, $this->fixtures['poliUmum']->id, true);
    }

    DB::flushQueryLog();
    $this->getJson(route('v1.master-data.procedures.index', ['per_page' => 20]))
        ->assertOk()
        ->assertJsonCount(12, 'data');
    $largeCount = count(DB::getQueryLog());
    DB::disableQueryLog();

    expect($largeCount)->toBe($smallCount);
});

it('menghasilkan ekspor XLSX beserta proteksi formula injection dan JSON informatif saat hasil kosong', function () {
    Auth::signIn($this->staff, menus: [MedicalProcedure::MENU_LINK]);

    // Kosong
    $this->getJson(route('v1.master-data.procedures.export'))
        ->assertOk()
        ->assertJsonPath('message', 'Tidak ada data tindakan yang dapat diunduh.')
        ->assertJsonPath('data', []);

    // Tambah tindakan dengan karakter formula di nama & kode
    $this->postJson(route('v1.master-data.procedures.store'), [
        'code' => '=CMD()',
        'name' => '+Formula Test',
        'procedure_category_id' => $this->fixtures['catKon']->id,
        'tariffs' => [[
            'tariff_type_id' => $this->fixtures['ttUmum']->id,
            'components' => [
                ['tariff_component_id' => $this->fixtures['jmd']->id, 'amount' => 125000],
            ],
        ]],
    ])->assertCreated();

    $response = $this->get(route('v1.master-data.procedures.export'))
        ->assertOk();

    $contentType = $response->headers->get('Content-Type');
    expect($contentType)->toContain('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

    $binary = $response->streamedContent();
    $tmp = tempnam(sys_get_temp_dir(), 'test_xlsx_');
    file_put_contents($tmp, $binary);

    $zip = new ZipArchive;
    expect($zip->open($tmp))->toBeTrue();
    $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
    $zip->close();
    @unlink($tmp);

    expect($sheetXml)->not->toBeFalse()
        ->and($sheetXml)->toContain('<v>125000</v>');

    $xml = simplexml_load_string((string) $sheetXml);
    expect($xml)->not->toBeFalse();
    $row2Cells = $xml->sheetData->row[1]->c;
    expect((string) $row2Cells[2]->is->t)->toBe("'=CMD()")
        ->and((string) $row2Cells[4]->is->t)->toBe("'+Formula Test")
        ->and((string) $row2Cells[6]->v)->toBe('125000');
});

it('menghapus tindakan yang tidak dipakai dengan penanda hapus masing-masing tabel dan menolak jika masih direferensikan', function () {
    Auth::signIn($this->staff, menus: [MedicalProcedure::MENU_LINK]);

    $unused = $this->postJson(route('v1.master-data.procedures.store'), [
        'code' => 'DEL-01',
        'name' => 'Tindakan Hapus',
        'procedure_category_id' => $this->fixtures['catKon']->id,
        'polyclinics' => [$this->fixtures['poliUmum']->id],
        'report_groups' => [$this->fixtures['rg1']->id],
        'tariffs' => [[
            'tariff_type_id' => $this->fixtures['ttUmum']->id,
            'components' => [['tariff_component_id' => $this->fixtures['jmd']->id, 'amount' => 30000]],
        ]],
    ])->assertCreated()->json('data.id');

    $this->deleteJson(route('v1.master-data.procedures.destroy', $unused))->assertNoContent();
    $this->getJson(route('v1.master-data.procedures.show', $unused))->assertNotFound();

    $row = DB::table('ref_tarif_tindakan')->where('id', $unused)->first();
    expect($row)->not->toBeNull()
        ->and($row->deleted_at)->not->toBe(DeletedMarker::ZeroDate->value)
        ->and(MedicalProcedureTariffComponent::query()->withDeleted()->where('id_tarif_tindakan', $unused)->whereNotNull('deleted_at')->count())->toBe(1)
        ->and(MedicalProcedurePolyclinic::query()->withDeleted()->where('id_ref_tarif_tindakan', $unused)->whereNotNull('deleted_at')->count())->toBe(1)
        ->and(MedicalProcedureReportGroup::query()->withDeleted()->where('id_ref_tarif_tindakan', $unused)->whereNotNull('deleted_at')->count())->toBe(1);

    // Uji blokir penghapusan bila dipakai map_paket_tindakan / map_ref_tindakan_user
    if (! Schema::hasTable('map_paket_tindakan')) {
        Schema::create('map_paket_tindakan', function (Blueprint $table) {
            $table->integer('id', true);
            $table->integer('id_ref_tarif_tindakan')->nullable();
            $table->dateTime('deleted_at')->nullable();
        });
    }

    $referenced = $this->postJson(route('v1.master-data.procedures.store'), [
        'code' => 'REF-01',
        'name' => 'Tindakan Terpakai Paket',
        'procedure_category_id' => $this->fixtures['catKon']->id,
        'tariffs' => [[
            'tariff_type_id' => $this->fixtures['ttUmum']->id,
            'components' => [['tariff_component_id' => $this->fixtures['jmd']->id, 'amount' => 35000]],
        ]],
    ])->assertCreated()->json('data.id');

    DB::table('map_paket_tindakan')->insert([
        'id_ref_tarif_tindakan' => $referenced,
        'deleted_at' => null,
    ]);

    $this->deleteJson(route('v1.master-data.procedures.destroy', $referenced))
        ->assertUnprocessable();

    $this->getJson(route('v1.master-data.procedures.show', $referenced))->assertOk();
});

it('mengizinkan komponen yang sama pada jenis tarif berbeda namun menolak duplikasi di dalam satu jenis tarif', function () {
    Auth::signIn($this->staff, menus: [MedicalProcedure::MENU_LINK]);

    $ttIgd = Editor::actAs($this->staff->id, function (): TariffType {
        $type = TariffType::create(['kode' => 'IGD', 'nama' => 'Tarif IGD', 'deskripsi' => 'IGD', 'status' => 1]);
        TariffTypeComponent::create([
            'id_jenis_tarif' => $type->id,
            'id_komponen' => $this->fixtures['jmd']->id,
            'persen' => 100,
            'status' => ActiveFlag::Active,
        ]);

        return $type;
    });

    $this->postJson(route('v1.master-data.procedures.store'), [
        'code' => 'DUAL-JMD',
        'name' => 'Tindakan Dua Tarif Sama Komponen',
        'procedure_category_id' => $this->fixtures['catKon']->id,
        'tariffs' => [
            [
                'tariff_type_id' => $this->fixtures['ttUmum']->id,
                'components' => [
                    ['tariff_component_id' => $this->fixtures['jmd']->id, 'amount' => 60000],
                    ['tariff_component_id' => $this->fixtures['srp']->id, 'amount' => 40000],
                ],
            ],
            [
                'tariff_type_id' => $ttIgd->id,
                'components' => [
                    ['tariff_component_id' => $this->fixtures['jmd']->id, 'amount' => 80000],
                ],
            ],
        ],
    ])
        ->assertCreated()
        ->assertJsonCount(2, 'data.tariffs')
        ->assertJsonPath('data.tariffs.0.components.0.tariff_component_id', $this->fixtures['jmd']->id)
        ->assertJsonPath('data.tariffs.1.components.0.tariff_component_id', $this->fixtures['jmd']->id);

    // Duplikasi komponen dalam jenis tarif yang sama tetap ditolak 422
    $this->postJson(route('v1.master-data.procedures.store'), [
        'code' => 'SAME-DUP',
        'name' => 'Tindakan Duplikat Komponen Internal',
        'procedure_category_id' => $this->fixtures['catKon']->id,
        'tariffs' => [[
            'tariff_type_id' => $this->fixtures['ttUmum']->id,
            'components' => [
                ['tariff_component_id' => $this->fixtures['jmd']->id, 'amount' => 60000],
                ['tariff_component_id' => $this->fixtures['jmd']->id, 'amount' => 40000],
            ],
        ]],
    ])->assertUnprocessable()->assertJsonValidationErrors(['tariffs.0.components.1.tariff_component_id']);
});

it('mengisi harga_jaspel trigger billing dari rincian aktif jenis tarif berlaku setelah penggantian tarif pada MySQL', function () {
    if (DB::getDriverName() !== 'mysql' || ! Schema::hasTable('trx_billing_detail')) {
        expect(true)->toBeTrue();

        return;
    }

    Auth::signIn($this->staff, menus: [MedicalProcedure::MENU_LINK]);

    $setup = Editor::actAs($this->staff->id, function (): array {
        $jaspel = TariffComponent::create(['kode' => 'jaspel', 'nama' => 'Jasa Pelayanan', 'status' => ActiveFlag::Active]);

        $ttLama = TariffType::create(['kode' => 'TL1', 'nama' => 'Tarif Lama', 'deskripsi' => '-', 'status' => 1]);
        TariffTypeComponent::create(['id_jenis_tarif' => $ttLama->id, 'id_komponen' => $jaspel->id, 'persen' => 100, 'status' => ActiveFlag::Active]);

        $ttBaru = TariffType::create(['kode' => 'TB1', 'nama' => 'Tarif Baru', 'deskripsi' => '-', 'status' => 1]);
        TariffTypeComponent::create(['id_jenis_tarif' => $ttBaru->id, 'id_komponen' => $jaspel->id, 'persen' => 100, 'status' => ActiveFlag::Active]);

        $ttLain = TariffType::create(['kode' => 'TL2', 'nama' => 'Tarif Sekunder', 'deskripsi' => '-', 'status' => 1]);
        TariffTypeComponent::create(['id_jenis_tarif' => $ttLain->id, 'id_komponen' => $jaspel->id, 'persen' => 100, 'status' => ActiveFlag::Active]);

        return compact('jaspel', 'ttLama', 'ttBaru', 'ttLain');
    });

    $created = $this->postJson(route('v1.master-data.procedures.store'), [
        'code' => 'TRG-01',
        'name' => 'Tindakan Uji Trigger Billing',
        'procedure_category_id' => $this->fixtures['catKon']->id,
        'tariffs' => [[
            'tariff_type_id' => $setup['ttLama']->id,
            'components' => [['tariff_component_id' => $setup['jaspel']->id, 'amount' => 40000]],
        ]],
    ])->assertCreated();

    $procedureId = $created->json('data.id');

    $firstDetailId = DB::table('trx_billing_detail')->insertGetId([
        'jenis' => 'TDK',
        'ref_id' => $procedureId,
        'sub_total' => 40000,
    ]);
    expect((int) DB::table('trx_billing_detail')->where('id', $firstDetailId)->value('harga_jaspel'))->toBe(40000);

    // Ganti tarif lama Rp40.000 menjadi tarif berlaku baru Rp90.000 (+ tarif sekunder Rp55.000)
    $this->putJson(route('v1.master-data.procedures.update', $procedureId), [
        'code' => 'TRG-01',
        'name' => 'Tindakan Uji Trigger Billing',
        'procedure_category_id' => $this->fixtures['catKon']->id,
        'tariffs' => [
            [
                'tariff_type_id' => $setup['ttBaru']->id,
                'components' => [['tariff_component_id' => $setup['jaspel']->id, 'amount' => 90000]],
            ],
            [
                'tariff_type_id' => $setup['ttLain']->id,
                'components' => [['tariff_component_id' => $setup['jaspel']->id, 'amount' => 55000]],
            ],
        ],
    ])->assertOk();

    $secondDetailId = DB::table('trx_billing_detail')->insertGetId([
        'jenis' => 'TDK',
        'ref_id' => $procedureId,
        'sub_total' => 90000,
    ]);
    expect((int) DB::table('trx_billing_detail')->where('id', $secondDetailId)->value('harga_jaspel'))->toBe(90000);
});

it('tetap menyimpan seluruh komponen tarif dan menyinkronkan harga utama ketika mengganti komponen lama sambil menambahkan komponen sebelumnya kembali', function () {
    Auth::signIn($this->staff, menus: [MedicalProcedure::MENU_LINK]);

    $created = $this->postJson(route('v1.master-data.procedures.store'), [
        'code' => 'SWAP-01',
        'name' => 'Tindakan Tukar Komponen',
        'procedure_category_id' => $this->fixtures['catKon']->id,
        'tariffs' => [[
            'tariff_type_id' => $this->fixtures['ttUmum']->id,
            'components' => [
                ['tariff_component_id' => $this->fixtures['jmd']->id, 'amount' => 10000],
            ],
        ]],
    ])->assertCreated();

    $procedureId = $created->json('data.id');
    $pivotAId = $created->json('data.tariffs.0.components.0.id');
    expect($pivotAId)->not->toBeNull();

    $updated = $this->putJson(route('v1.master-data.procedures.update', $procedureId), [
        'code' => 'SWAP-01',
        'name' => 'Tindakan Tukar Komponen',
        'procedure_category_id' => $this->fixtures['catKon']->id,
        'tariffs' => [[
            'tariff_type_id' => $this->fixtures['ttUmum']->id,
            'components' => [
                ['id' => $pivotAId, 'tariff_component_id' => $this->fixtures['srp']->id, 'amount' => 20000],
                ['tariff_component_id' => $this->fixtures['jmd']->id, 'amount' => 10000],
            ],
        ]],
    ])->assertOk();

    $tariff = $updated->json('data.tariffs.0');
    expect($updated->json('data.price'))->toBe(30000)
        ->and($tariff['total_amount'])->toBe(30000)
        ->and($tariff['components'])->toHaveCount(2);

    $savedAmounts = collect($tariff['components'])
        ->mapWithKeys(fn (array $c): array => [$c['tariff_component_id'] => $c['amount']])
        ->all();

    expect($savedAmounts)->toBe([
        $this->fixtures['srp']->id => 20000,
        $this->fixtures['jmd']->id => 10000,
    ]);

    $pivotSum = (int) MedicalProcedureTariffComponent::query()
        ->where('id_tarif_tindakan', $procedureId)
        ->sum('harga');
    $procedureHarga = (int) DB::table('ref_tarif_tindakan')
        ->where('id', $procedureId)
        ->value('harga');

    expect($pivotSum)->toBe(30000)
        ->and($procedureHarga)->toBe($pivotSum);
});
