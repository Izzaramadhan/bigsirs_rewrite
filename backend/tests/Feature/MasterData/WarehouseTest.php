<?php

use App\Enums\ActiveFlag;
use App\Enums\PolyclinicServiceType;
use App\Models\MasterData\District;
use App\Models\MasterData\Polyclinic;
use App\Models\MasterData\Warehouse;
use App\Models\User;
use App\Support\Editor;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Support\Auth;

beforeEach(function () {
    $this->staff = User::factory()->create();
});

it('mengatur izin CRUD Gudang dan endpoint lookup berdasarkan izin menu', function () {
    $this->getJson(route('v1.master-data.warehouses.index'))->assertUnauthorized();
    $this->postJson(route('v1.master-data.warehouses.store'), [])->assertUnauthorized();
    $this->getJson(route('v1.lookups.warehouses'))->assertUnauthorized();

    // Menu lain tidak diizinkan mengakses CRUD maupun lookup gudang
    Auth::signIn(User::factory()->create(), menus: [District::MENU_LINK]);
    $this->getJson(route('v1.master-data.warehouses.index'))->assertForbidden();
    $this->postJson(route('v1.master-data.warehouses.store'), [])->assertForbidden();
    $this->getJson(route('v1.lookups.warehouses'))->assertForbidden();

    $warehouse = Editor::actAs($this->staff->id, fn (): Warehouse => Warehouse::create([
        'kode' => 'GDG-01',
        'nama' => 'Gudang Utama Farmasi',
        'deskripsi' => 'Gudang induk perbekalan farmasi',
        'status' => ActiveFlag::Active,
    ]));

    // Menu Poliklinik boleh membaca lookup gudang, tetapi ditolak pada CRUD Gudang
    Auth::signIn(User::factory()->create(), menus: [Polyclinic::MENU_LINK]);
    $this->getJson(route('v1.lookups.warehouses'))
        ->assertOk()
        ->assertExactJson([
            'data' => [
                ['id' => $warehouse->id, 'code' => 'GDG-01', 'name' => 'Gudang Utama Farmasi'],
            ],
        ]);
    $this->getJson(route('v1.master-data.warehouses.index'))->assertForbidden();
    $this->getJson(route('v1.master-data.warehouses.show', $warehouse))->assertForbidden();
    $this->postJson(route('v1.master-data.warehouses.store'), [])->assertForbidden();
    $this->putJson(route('v1.master-data.warehouses.update', $warehouse), [])->assertForbidden();
    $this->patchJson(route('v1.master-data.warehouses.status', $warehouse), ['is_active' => false])->assertForbidden();
    $this->deleteJson(route('v1.master-data.warehouses.destroy', $warehouse))->assertForbidden();

    // Menu pemilik Gudang memiliki akses penuh CRUD + lookup
    Auth::signIn($this->staff, menus: [Warehouse::MENU_LINK]);
    $this->getJson(route('v1.master-data.warehouses.index'))->assertOk()->assertJsonCount(1, 'data');
    $this->getJson(route('v1.master-data.warehouses.show', $warehouse))
        ->assertOk()
        ->assertJsonPath('data.code', 'GDG-01')
        ->assertJsonPath('data.name', 'Gudang Utama Farmasi')
        ->assertJsonPath('data.description', 'Gudang induk perbekalan farmasi')
        ->assertJsonPath('data.is_active', true);
    $this->getJson(route('v1.lookups.warehouses'))
        ->assertOk()
        ->assertExactJson([
            'data' => [
                ['id' => $warehouse->id, 'code' => 'GDG-01', 'name' => 'Gudang Utama Farmasi'],
            ],
        ]);
});

it('menambah, membaca, memperbarui penuh/parsial, menjaga nol di depan kode, dan memfilter gudang', function () {
    Auth::signIn($this->staff, menus: [Warehouse::MENU_LINK]);

    $created = $this->postJson(route('v1.master-data.warehouses.store'), [
        'name' => ' Gudang Utama ',
        'code' => ' 002 ',
        'description' => ' Depo utama farmasi ',
    ])
        ->assertCreated()
        ->assertJsonPath('data.name', 'Gudang Utama')
        ->assertJsonPath('data.code', '002')
        ->assertJsonPath('data.description', 'Depo utama farmasi')
        ->assertJsonPath('data.is_active', true)
        ->assertJsonPath('data.status', '1');

    $warehouseId = $created->json('data.id');

    $this->assertDatabaseHas('ref_gudang', [
        'id' => $warehouseId,
        'kode' => '002',
        'nama' => 'Gudang Utama',
        'deskripsi' => 'Depo utama farmasi',
        'status' => '1',
        'id_user' => $this->staff->id,
    ]);

    // Tambah minimal hanya nama + status Nonaktif
    $minimalId = $this->postJson(route('v1.master-data.warehouses.store'), [
        'name' => 'Gudang Arsip',
        'is_active' => false,
    ])
        ->assertCreated()
        ->assertJsonPath('data.code', null)
        ->assertJsonPath('data.description', null)
        ->assertJsonPath('data.is_active', false)
        ->assertJsonPath('data.status', '0')
        ->json('data.id');

    // PATCH parsial tidak menghapus kode atau deskripsi
    $this->patchJson(route('v1.master-data.warehouses.update', $warehouseId), [
        'name' => 'Gudang Utama Farmasi',
    ])
        ->assertOk()
        ->assertJsonPath('data.name', 'Gudang Utama Farmasi')
        ->assertJsonPath('data.code', '002')
        ->assertJsonPath('data.description', 'Depo utama farmasi');

    // Toggle status via endpoint status
    $this->patchJson(route('v1.master-data.warehouses.status', $warehouseId), ['is_active' => false])
        ->assertOk()
        ->assertJsonPath('data.is_active', false)
        ->assertJsonPath('data.status', '0');

    $this->patchJson(route('v1.master-data.warehouses.status', $warehouseId), ['is_active' => true])
        ->assertOk()
        ->assertJsonPath('data.is_active', true)
        ->assertJsonPath('data.status', '1');

    // Pencarian literal wildcard '%' & filter is_active
    $percentId = $this->postJson(route('v1.master-data.warehouses.store'), [
        'name' => 'Gudang 100% Steril',
        'code' => 'STR-01',
    ])->assertCreated()->json('data.id');

    $this->getJson(route('v1.master-data.warehouses.index', ['search' => '%']))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $percentId);

    $this->getJson(route('v1.master-data.warehouses.index', ['is_active' => 'false']))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $minimalId);
});

it('memvalidasi panjang, karakter latin1, keunikan kode/nama, dan pemakaian ulang setelah arsip', function () {
    Auth::signIn($this->staff, menus: [Warehouse::MENU_LINK]);

    $this->postJson(route('v1.master-data.warehouses.store'), [
        'name' => str_repeat('a', 51),
        'code' => str_repeat('b', 51),
        'description' => str_repeat('c', 51),
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['name', 'code', 'description']);

    $this->postJson(route('v1.master-data.warehouses.store'), [
        'name' => 'Gudang 🚀',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['name']);

    $firstId = $this->postJson(route('v1.master-data.warehouses.store'), [
        'name' => 'Gudang Bedah',
        'code' => 'BDH-01',
        'description' => 'Depo instalasi bedah',
    ])->assertCreated()->json('data.id');

    // Duplikasi nama atau kode (case-insensitive) ditolak
    $this->postJson(route('v1.master-data.warehouses.store'), [
        'name' => 'gudang bedah',
        'code' => 'BDH-02',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['name']);

    $this->postJson(route('v1.master-data.warehouses.store'), [
        'name' => 'Gudang Lain',
        'code' => 'bdh-01',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['code']);

    // Update baris sendiri dan mengosongkan kode/deskripsi dengan null
    $this->putJson(route('v1.master-data.warehouses.update', $firstId), [
        'name' => 'Gudang Bedah',
        'code' => null,
        'description' => null,
        'is_active' => true,
    ])
        ->assertOk()
        ->assertJsonPath('data.code', null)
        ->assertJsonPath('data.description', null);

    // Setelah arsip, kode dan nama dapat dipakai ulang
    $this->deleteJson(route('v1.master-data.warehouses.destroy', $firstId))->assertNoContent();
    $this->getJson(route('v1.master-data.warehouses.show', $firstId))->assertNotFound();

    $this->postJson(route('v1.master-data.warehouses.store'), [
        'name' => 'Gudang Bedah',
        'code' => 'BDH-01',
    ])->assertCreated();
});

it('menjaga query daftar konstan dan menolak arsip jika gudang masih dipakai poliklinik, stok, atau mutasi', function () {
    Auth::signIn($this->staff, menus: [Warehouse::MENU_LINK]);

    for ($i = 1; $i <= 5; $i++) {
        Editor::actAs($this->staff->id, fn (): Warehouse => Warehouse::create([
            'kode' => sprintf('GDG-%02d', $i),
            'nama' => sprintf('Gudang Demo %02d', $i),
            'status' => ActiveFlag::Active,
        ]));
    }

    $countQueries = function (int $perPage): int {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->getJson(route('v1.master-data.warehouses.index', ['per_page' => $perPage]))->assertOk();
        $count = count(DB::getQueryLog());
        DB::disableQueryLog();

        return $count;
    };

    expect($countQueries(2))->toBe($countQueries(10));

    $warehouse = Warehouse::query()->orderBy('id')->firstOrFail();
    $otherWarehouse = Warehouse::query()->orderByDesc('id')->firstOrFail();

    // 1. Direferensikan oleh ref_poliklinik (id_gudang)
    $polyclinic = Editor::actAs($this->staff->id, fn (): Polyclinic => Polyclinic::create([
        'kode' => 'POLI-GDG',
        'nama' => 'Poliklinik Farmasi',
        'jenis' => PolyclinicServiceType::RawatJalan,
        'id_gudang' => $warehouse->id,
        'status' => ActiveFlag::Active,
    ]));

    $this->deleteJson(route('v1.master-data.warehouses.destroy', $warehouse))
        ->assertUnprocessable()
        ->assertJsonPath('message', 'Gudang tidak dapat dihapus karena masih digunakan sebagai gudang default pada poliklinik.');

    Editor::actAs($this->staff->id, fn () => $polyclinic->delete());

    // 2. Direferensikan oleh lgs_log_stok & lgs_mutasi (asal & tujuan)
    $createdStokTable = ! Schema::hasTable('lgs_log_stok');
    if ($createdStokTable) {
        Schema::create('lgs_log_stok', function (Blueprint $table): void {
            $table->integer('id', true);
            $table->integer('id_lgs_faktur_detail');
            $table->integer('id_gudang');
            $table->integer('qty');
            $table->dateTime('tanggal_transaksi');
            $table->double('harga_jual');
            $table->date('deleted_at')->nullable();
            $table->integer('id_user');
        });
    }

    $createdMutasiTable = ! Schema::hasTable('lgs_mutasi');
    if ($createdMutasiTable) {
        Schema::create('lgs_mutasi', function (Blueprint $table): void {
            $table->integer('id', true);
            $table->integer('id_gudang_asal');
            $table->integer('id_gudang_tujuan');
            $table->string('note', 255);
            $table->date('tanggal');
            $table->date('deleted_at')->nullable();
            $table->integer('id_user');
        });
    }

    try {
        $stokId = DB::table('lgs_log_stok')->insertGetId([
            'id_lgs_faktur_detail' => 1,
            'id_gudang' => $warehouse->id,
            'qty' => 10,
            'tanggal_transaksi' => '2026-12-07 10:00:00',
            'harga_jual' => 5000,
            'deleted_at' => null,
            'id_user' => $this->staff->id,
        ]);

        $this->deleteJson(route('v1.master-data.warehouses.destroy', $warehouse))
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Gudang masih digunakan pada data stok atau mutasi logistik. Arsipkan transaksi terkait terlebih dahulu.');

        DB::table('lgs_log_stok')->where('id', $stokId)->update(['deleted_at' => '2026-12-07']);

        $mutasiAsalId = DB::table('lgs_mutasi')->insertGetId([
            'id_gudang_asal' => $warehouse->id,
            'id_gudang_tujuan' => $otherWarehouse->id,
            'note' => 'Mutasi asal demo',
            'tanggal' => '2026-12-07',
            'deleted_at' => null,
            'id_user' => $this->staff->id,
        ]);

        $this->deleteJson(route('v1.master-data.warehouses.destroy', $warehouse))
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Gudang masih digunakan pada data stok atau mutasi logistik. Arsipkan transaksi terkait terlebih dahulu.');

        // Gudang tujuan pada mutasi aktif juga terlindungi
        $this->deleteJson(route('v1.master-data.warehouses.destroy', $otherWarehouse))
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Gudang masih digunakan pada data stok atau mutasi logistik. Arsipkan transaksi terkait terlebih dahulu.');

        DB::table('lgs_mutasi')->where('id', $mutasiAsalId)->update(['deleted_at' => '2026-12-07']);

        // Setelah semua referensi diarsipkan, gudang dapat diarsipkan
        $this->deleteJson(route('v1.master-data.warehouses.destroy', $warehouse))->assertNoContent();
        expect(Warehouse::query()->find($warehouse->id))->toBeNull()
            ->and(Warehouse::query()->withDeleted()->find($warehouse->id)?->status)->toBe(ActiveFlag::Inactive);
    } finally {
        if ($createdMutasiTable) {
            Schema::dropIfExists('lgs_mutasi');
        }
        if ($createdStokTable) {
            Schema::dropIfExists('lgs_log_stok');
        }
    }
});
