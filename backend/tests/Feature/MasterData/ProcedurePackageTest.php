<?php

use App\Enums\ActiveFlag;
use App\Models\MasterData\District;
use App\Models\MasterData\MedicalProcedure;
use App\Models\MasterData\MedicalProcedureTariffComponent;
use App\Models\MasterData\ProcedureCategory;
use App\Models\MasterData\ProcedurePackage;
use App\Models\MasterData\ProcedurePackageItem;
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
        $cat = ProcedureCategory::create(['kode' => 'KGA', 'nama' => 'Tindakan Poliklinik', 'deskripsi' => '-', 'status' => 1]);
        $comp = TariffComponent::create(['kode' => 'JMD', 'nama' => 'Jasa Medis', 'status' => ActiveFlag::Active]);
        $tt = TariffType::create(['kode' => 'UMU', 'nama' => 'Tarif Umum', 'deskripsi' => '-', 'status' => 1]);
        $ttc = TariffTypeComponent::create(['id_jenis_tarif' => $tt->id, 'id_komponen' => $comp->id, 'persen' => 100, 'status' => ActiveFlag::Active]);

        $makeProc = static function (string $code, string $name, int $price, string $status = '1') use ($cat, $tt, $ttc): MedicalProcedure {
            $proc = MedicalProcedure::create([
                'kode' => $code,
                'nama' => $name,
                'id_kategori' => $cat->id,
                'id_jenis_tarif' => $tt->id,
                'harga' => $price,
                'status' => $status,
            ]);
            MedicalProcedureTariffComponent::create([
                'id_tarif_tindakan' => $proc->id,
                'id_map_jenis_tarif_komponen' => $ttc->id,
                'harga' => $price,
                'status' => ActiveFlag::Active,
            ]);

            return $proc;
        };

        $proc1 = $makeProc('TND-01', 'Konsultasi Dokter', 150000);
        $proc2 = $makeProc('TND-02', 'Tindakan Scaling', 200000);
        $proc3 = $makeProc('TND-03', 'Pemeriksaan EKG', 75000);
        $procHidden = $makeProc('TND-OFF', 'Tindakan Nonaktif', 50000, '0');

        return compact('proc1', 'proc2', 'proc3', 'procHidden');
    });
});

it('mengatur izin CRUD Paket Tindakan serta akses lookup tindakan bagi pemilik modul', function () {
    $this->getJson(route('v1.master-data.procedure-packages.index'))->assertUnauthorized();
    $this->postJson(route('v1.master-data.procedure-packages.store'), [])->assertUnauthorized();
    $this->getJson(route('v1.lookups.procedure-packages'))->assertUnauthorized();

    Auth::signIn(User::factory()->create(), menus: [District::MENU_LINK]);
    $this->getJson(route('v1.master-data.procedure-packages.index'))->assertForbidden();
    $this->getJson(route('v1.lookups.procedure-packages'))->assertForbidden();

    // Pemilik menu Paket Tindakan bisa CRUD paket sekaligus membaca /lookups/procedures, /lookups/tariff-types, /lookups/procedure-categories tanpa izin CRUD Tindakan
    Auth::signIn($this->staff, menus: [ProcedurePackage::MENU_LINK]);
    $this->getJson(route('v1.lookups.procedures'))->assertOk()->assertJsonCount(3, 'data');
    $this->getJson(route('v1.lookups.procedure-categories'))->assertOk();
    $this->getJson(route('v1.lookups.tariff-types'))->assertOk();
    $this->getJson(route('v1.master-data.procedures.index'))->assertForbidden();

    $created = $this->postJson(route('v1.master-data.procedure-packages.store'), [
        'name' => 'Paket MCU',
        'items' => [
            ['medical_procedure_id' => $this->fixtures['proc1']->id],
        ],
    ])->assertCreated();

    $packageId = $created->json('data.id');
    $this->getJson(route('v1.lookups.procedure-packages'))->assertOk()->assertJsonCount(1, 'data');

    // Pemilik menu Tindakan saja tidak bisa CRUD Paket Tindakan
    Auth::signIn(User::factory()->create(), menus: [MedicalProcedure::MENU_LINK]);
    $this->getJson(route('v1.master-data.procedure-packages.index'))->assertForbidden();
    $this->getJson(route('v1.master-data.procedure-packages.show', $packageId))->assertForbidden();
    $this->postJson(route('v1.master-data.procedure-packages.store'), [])->assertForbidden();
    $this->putJson(route('v1.master-data.procedure-packages.update', $packageId), [])->assertForbidden();
    $this->patchJson(route('v1.master-data.procedure-packages.status', $packageId), ['is_active' => false])->assertForbidden();
    $this->deleteJson(route('v1.master-data.procedure-packages.destroy', $packageId))->assertForbidden();
});

it('menambah, membaca rincian lengkap, memperbarui item, mempertahankan data saat PATCH parsial, dan mengubah status paket', function () {
    Auth::signIn($this->staff, menus: [ProcedurePackage::MENU_LINK]);

    $created = $this->postJson(route('v1.master-data.procedure-packages.store'), [
        'name' => '  Paket Dasar  ',
        'items' => [
            ['medical_procedure_id' => $this->fixtures['proc1']->id, 'quantity' => 1, 'unit_amount' => 150000],
            ['medical_procedure_id' => $this->fixtures['proc2']->id, 'quantity' => 1, 'unit_amount' => 200000],
        ],
    ])
        ->assertCreated()
        ->assertJsonPath('data.name', 'Paket Dasar')
        ->assertJsonPath('data.total_amount', 350000)
        ->assertJsonPath('data.items_count', 2)
        ->assertJsonPath('data.items.0.procedure.code', 'TND-01')
        ->assertJsonPath('data.items.0.procedure.tariffs.0.total_amount', 150000);

    $id = $created->json('data.id');
    $keptPivotId = $created->json('data.items.0.id');

    $this->putJson(route('v1.master-data.procedure-packages.update', $id), [
        'name' => 'Paket Lanjutan',
        'items' => [
            ['id' => $keptPivotId, 'medical_procedure_id' => $this->fixtures['proc1']->id],
            ['medical_procedure_id' => $this->fixtures['proc3']->id],
        ],
    ])
        ->assertOk()
        ->assertJsonPath('data.name', 'Paket Lanjutan')
        ->assertJsonPath('data.total_amount', 225000)
        ->assertJsonCount(2, 'data.items');

    expect(ProcedurePackageItem::query()->count())->toBe(2)
        ->and(ProcedurePackageItem::query()->withDeleted()->count())->toBe(3);

    // Tukar item pertama ke proc2 sekaligus tambah kembali proc3 dalam satu simpan: kedua item tetap tersimpan
    $currentItems = $this->getJson(route('v1.master-data.procedure-packages.show', $id))
        ->assertOk()
        ->json('data.items');

    $firstId = $currentItems[0]['id'];
    $firstProcId = $currentItems[0]['medical_procedure_id'];
    $secondProcId = $currentItems[1]['medical_procedure_id'];
    $thirdProcId = $this->fixtures['proc2']->id;

    $this->putJson(route('v1.master-data.procedure-packages.update', $id), [
        'name' => 'Paket Tukar Item',
        'items' => [
            ['id' => $firstId, 'medical_procedure_id' => $thirdProcId],
            ['medical_procedure_id' => $firstProcId],
        ],
    ])
        ->assertOk()
        ->assertJsonPath('data.total_amount', 350000)
        ->assertJsonCount(2, 'data.items');

    $updatedProcIds = collect($this->getJson(route('v1.master-data.procedure-packages.show', $id))->json('data.items'))
        ->pluck('medical_procedure_id')
        ->sort()
        ->values()
        ->all();

    expect($updatedProcIds)->toBe(collect([$firstProcId, $thirdProcId])->sort()->values()->all())
        ->and($updatedProcIds)->not->toContain($secondProcId);

    $this->patchJson(route('v1.master-data.procedure-packages.update', $id), [
        'name' => 'Paket Parsial',
    ])
        ->assertOk()
        ->assertJsonPath('data.name', 'Paket Parsial')
        ->assertJsonPath('data.total_amount', 350000)
        ->assertJsonCount(2, 'data.items');

    $this->patchJson(route('v1.master-data.procedure-packages.status', $id), [
        'is_active' => false,
    ])
        ->assertOk()
        ->assertJsonPath('data.is_active', false);
});

it('memvalidasi keunikan nama, duplikasi item, tindakan nonaktif, karakter latin1, dan mengurutkan harga total secara aman', function () {
    Auth::signIn($this->staff, menus: [ProcedurePackage::MENU_LINK]);

    $this->postJson(route('v1.master-data.procedure-packages.store'), [
        'name' => 'Paket Standar',
        'items' => [['medical_procedure_id' => $this->fixtures['proc1']->id]],
    ])->assertCreated();

    $this->postJson(route('v1.master-data.procedure-packages.store'), [
        'name' => 'paket standar',
        'items' => [['medical_procedure_id' => $this->fixtures['proc1']->id]],
    ])->assertUnprocessable()->assertJsonValidationErrors(['name']);

    $this->postJson(route('v1.master-data.procedure-packages.store'), [
        'name' => 'Paket Ganda',
        'items' => [
            ['medical_procedure_id' => $this->fixtures['proc1']->id],
            ['medical_procedure_id' => $this->fixtures['proc1']->id],
        ],
    ])->assertUnprocessable()->assertJsonValidationErrors(['items.1.medical_procedure_id']);

    $this->postJson(route('v1.master-data.procedure-packages.store'), [
        'name' => 'Paket Item Nonaktif',
        'items' => [
            ['medical_procedure_id' => $this->fixtures['procHidden']->id],
        ],
    ])->assertUnprocessable()->assertJsonValidationErrors(['items.0.medical_procedure_id']);

    $this->postJson(route('v1.master-data.procedure-packages.store'), [
        'name' => 'Paket Emoji 😀',
        'items' => [
            ['medical_procedure_id' => $this->fixtures['proc1']->id],
        ],
    ])->assertUnprocessable()->assertJsonValidationErrors(['name']);

    // Tambah paket mahal untuk uji sort total_amount & pencarian literal
    $this->postJson(route('v1.master-data.procedure-packages.store'), [
        'name' => 'Paket 100% Lengkap',
        'items' => [
            ['medical_procedure_id' => $this->fixtures['proc1']->id],
            ['medical_procedure_id' => $this->fixtures['proc2']->id],
        ],
    ])->assertCreated();

    $this->getJson(route('v1.master-data.procedure-packages.index', ['search' => '100%']))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.name', 'Paket 100% Lengkap');

    $this->getJson(route('v1.master-data.procedure-packages.index', [
        'sort_by' => 'total_amount',
        'sort_dir' => 'asc',
    ]))
        ->assertOk()
        ->assertJsonPath('data.0.total_amount', 150000)
        ->assertJsonPath('data.1.total_amount', 350000);

    // Uji N+1: query count untuk 2 paket vs 12 paket harus konstan
    DB::enableQueryLog();
    DB::flushQueryLog();
    $this->getJson(route('v1.master-data.procedure-packages.index', ['per_page' => 20]))->assertOk();
    $smallCount = count(DB::getQueryLog());

    for ($i = 1; $i <= 10; $i++) {
        $pkg = ProcedurePackage::create(['nama' => "Paket Bulk {$i}", 'status' => ActiveFlag::Active]);
        ProcedurePackageItem::create([
            'id_ref_paket_tindakan' => $pkg->id,
            'id_ref_tarif_tindakan' => $this->fixtures['proc3']->id,
            'status' => ActiveFlag::Active,
        ]);
    }

    DB::flushQueryLog();
    $this->getJson(route('v1.master-data.procedure-packages.index', ['per_page' => 20]))
        ->assertOk()
        ->assertJsonCount(12, 'data');
    $largeCount = count(DB::getQueryLog());
    DB::disableQueryLog();

    expect($largeCount)->toBe($smallCount);
});

it('mengarsipkan paket tindakan beserta itemnya dan memblokir penghapusan jika masih dipakai transaksi', function () {
    Auth::signIn($this->staff, menus: [ProcedurePackage::MENU_LINK]);

    $id = $this->postJson(route('v1.master-data.procedure-packages.store'), [
        'name' => 'Paket Hapus',
        'items' => [['medical_procedure_id' => $this->fixtures['proc1']->id]],
    ])->assertCreated()->json('data.id');

    $this->deleteJson(route('v1.master-data.procedure-packages.destroy', $id))->assertNoContent();
    $this->getJson(route('v1.master-data.procedure-packages.show', $id))->assertNotFound();

    expect(ProcedurePackage::query()->withDeleted()->where('id', $id)->whereNotNull('deleted_at')->count())->toBe(1)
        ->and(ProcedurePackageItem::query()->withDeleted()->where('id_ref_paket_tindakan', $id)->whereNotNull('deleted_at')->count())->toBe(1);

    if (DB::getDriverName() === 'sqlite' && ! Schema::hasTable('trx_paket_tindakan')) {
        Schema::create('trx_paket_tindakan', function (Blueprint $table) {
            $table->integer('id', true);
            $table->smallInteger('id_ref_paket_tindakan')->nullable();
            $table->dateTime('deleted_at')->nullable();
        });

        $usedId = $this->postJson(route('v1.master-data.procedure-packages.store'), [
            'name' => 'Paket Dipakai',
            'items' => [['medical_procedure_id' => $this->fixtures['proc1']->id]],
        ])->assertCreated()->json('data.id');

        DB::table('trx_paket_tindakan')->insert([
            'id_ref_paket_tindakan' => $usedId,
            'deleted_at' => null,
        ]);

        $this->deleteJson(route('v1.master-data.procedure-packages.destroy', $usedId))
            ->assertUnprocessable();

        $this->getJson(route('v1.master-data.procedure-packages.show', $usedId))->assertOk();
    }
});
