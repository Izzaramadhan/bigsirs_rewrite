<?php

use App\Models\MasterData\District;
use App\Models\MasterData\Medicine;
use App\Models\MasterData\MedicineRoute;
use App\Models\User;
use App\Support\Editor;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Support\Auth;

beforeEach(function () {
    $this->staff = User::factory()->create();
});

it('mengatur izin CRUD Jalur Masuk Obat dan endpoint lookup berdasarkan izin menu', function () {
    $this->getJson(route('v1.master-data.medicine-routes.index'))->assertUnauthorized();
    $this->postJson(route('v1.master-data.medicine-routes.store'), [])->assertUnauthorized();
    $this->getJson(route('v1.lookups.medicine-routes'))->assertUnauthorized();

    // Menu lain tidak diizinkan mengakses CRUD maupun lookup jalur masuk obat
    Auth::signIn(User::factory()->create(), menus: [District::MENU_LINK]);
    $this->getJson(route('v1.master-data.medicine-routes.index'))->assertForbidden();
    $this->postJson(route('v1.master-data.medicine-routes.store'), [])->assertForbidden();
    $this->getJson(route('v1.lookups.medicine-routes'))->assertForbidden();

    $route = Editor::actAs($this->staff->id, fn (): MedicineRoute => MedicineRoute::create([
        'rute_obat' => 'Oral',
        'obj_id' => 'MDCTx000000002',
        'status' => 1,
    ]));

    // Menu Obat boleh membaca lookup jalur masuk obat, tetapi ditolak pada CRUD Jalur Masuk Obat
    Auth::signIn(User::factory()->create(), menus: [Medicine::MENU_LINK]);
    $this->getJson(route('v1.lookups.medicine-routes'))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $route->id)
        ->assertJsonPath('data.0.name', 'Oral');
    $this->getJson(route('v1.master-data.medicine-routes.index'))->assertForbidden();
    $this->getJson(route('v1.master-data.medicine-routes.show', $route))->assertForbidden();
    $this->postJson(route('v1.master-data.medicine-routes.store'), [])->assertForbidden();
    $this->putJson(route('v1.master-data.medicine-routes.update', $route), [])->assertForbidden();
    $this->patchJson(route('v1.master-data.medicine-routes.status', $route), ['is_active' => false])->assertForbidden();
    $this->deleteJson(route('v1.master-data.medicine-routes.destroy', $route))->assertForbidden();

    // Pemilik menu Jalur Masuk Obat berhak penuh atas CRUD dan lookup jalur masuk obat
    Auth::signIn($this->staff, menus: [MedicineRoute::MENU_LINK]);
    $this->getJson(route('v1.master-data.medicine-routes.index'))->assertOk()->assertJsonCount(1, 'data');
    $this->getJson(route('v1.master-data.medicine-routes.show', $route))
        ->assertOk()
        ->assertJsonPath('data.name', 'Oral')
        ->assertJsonPath('data.object_code', 'MDCTx000000002')
        ->assertJsonPath('data.is_active', true)
        ->assertJsonPath('data.status', 1);
    $this->getJson(route('v1.lookups.medicine-routes'))->assertOk()->assertJsonCount(1, 'data');
});

it('menambah, membaca, memperbarui penuh/parsial, memfilter, dan mempaginasi lookup jalur masuk obat', function () {
    Auth::signIn($this->staff, menus: [MedicineRoute::MENU_LINK]);

    $created = $this->postJson(route('v1.master-data.medicine-routes.store'), [
        'name' => ' ORAL ',
        'object_code' => ' MDCTx000000002 ',
    ])
        ->assertCreated()
        ->assertJsonPath('data.name', 'ORAL')
        ->assertJsonPath('data.object_code', 'MDCTx000000002')
        ->assertJsonPath('data.is_active', true)
        ->assertJsonPath('data.status', 1);

    $routeId = $created->json('data.id');

    $this->assertDatabaseHas('ref_obat_jalur_masuk', [
        'id' => $routeId,
        'rute_obat' => 'ORAL',
        'obj_id' => 'MDCTx000000002',
        'status' => 1,
        'delete_time' => null,
        'user_id' => $this->staff->id,
    ]);

    // Tambah minimal hanya nama + status Nonaktif
    $minimalId = $this->postJson(route('v1.master-data.medicine-routes.store'), [
        'name' => 'Rute Lama',
        'is_active' => false,
    ])
        ->assertCreated()
        ->assertJsonPath('data.object_code', null)
        ->assertJsonPath('data.is_active', false)
        ->assertJsonPath('data.status', 0)
        ->json('data.id');

    // PATCH parsial tidak menghapus obj_id
    $this->patchJson(route('v1.master-data.medicine-routes.update', $routeId), [
        'name' => 'ORAL CAPSULE',
    ])
        ->assertOk()
        ->assertJsonPath('data.name', 'ORAL CAPSULE')
        ->assertJsonPath('data.object_code', 'MDCTx000000002');

    // Toggle status via endpoint status
    $this->patchJson(route('v1.master-data.medicine-routes.status', $routeId), ['is_active' => false])
        ->assertOk()
        ->assertJsonPath('data.is_active', false)
        ->assertJsonPath('data.status', 0);

    $this->patchJson(route('v1.master-data.medicine-routes.status', $routeId), ['is_active' => true])
        ->assertOk()
        ->assertJsonPath('data.is_active', true)
        ->assertJsonPath('data.status', 1);

    // Pencarian literal wildcard '%' & filter is_active
    $percentId = $this->postJson(route('v1.master-data.medicine-routes.store'), [
        'name' => 'Rute 100% Cair',
        'object_code' => 'OBJ-01',
    ])->assertCreated()->json('data.id');

    $this->getJson(route('v1.master-data.medicine-routes.index', ['search' => '%']))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $percentId);

    $this->getJson(route('v1.master-data.medicine-routes.index', ['is_active' => 'false']))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $minimalId);

    // Lookup paginasi & inklusi ID nonaktif yang sedang terpilih
    Editor::actAs($this->staff->id, fn (): MedicineRoute => MedicineRoute::create(['rute_obat' => 'Intravena', 'status' => 1]));

    $this->getJson(route('v1.lookups.medicine-routes', ['per_page' => 2]))
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('meta.total', 3)
        ->assertJsonPath('meta.last_page', 2);

    $this->getJson(route('v1.lookups.medicine-routes', ['is_active' => 'true', 'ids' => (string) $minimalId]))
        ->assertOk()
        ->assertJsonCount(4, 'data')
        ->assertJsonFragment(['id' => $minimalId, 'is_active' => false]);
});

it('memvalidasi batas kolom, karakter latin1, keunikan nama, dan pemakaian ulang setelah arsip', function () {
    Auth::signIn($this->staff, menus: [MedicineRoute::MENU_LINK]);

    $this->postJson(route('v1.master-data.medicine-routes.store'), [
        'name' => str_repeat('a', 51),
        'object_code' => str_repeat('b', 16),
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['name', 'object_code']);

    $this->postJson(route('v1.master-data.medicine-routes.store'), [
        'name' => 'Rute 💊',
        'object_code' => 'OBJ💊',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['name', 'object_code']);

    $firstId = $this->postJson(route('v1.master-data.medicine-routes.store'), [
        'name' => 'Intramuskular',
        'object_code' => 'MDCTx000000006',
    ])->assertCreated()->json('data.id');

    // Duplikasi nama case-insensitive ditolak
    $this->postJson(route('v1.master-data.medicine-routes.store'), [
        'name' => 'intramuskular',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['name']);

    // Update baris sendiri dan mengosongkan object_code dengan null
    $this->putJson(route('v1.master-data.medicine-routes.update', $firstId), [
        'name' => 'Intramuskular',
        'object_code' => null,
        'is_active' => true,
    ])
        ->assertOk()
        ->assertJsonPath('data.object_code', null);

    // Setelah arsip, nama dapat dipakai ulang
    $this->deleteJson(route('v1.master-data.medicine-routes.destroy', $firstId))->assertNoContent();
    $this->getJson(route('v1.master-data.medicine-routes.show', $firstId))->assertNotFound();

    $this->postJson(route('v1.master-data.medicine-routes.store'), [
        'name' => 'Intramuskular',
    ])->assertCreated();
});

it('menjaga query daftar konstan dan menolak arsip jika jalur masuk masih dipakai obat, racikan, atau resep', function () {
    Auth::signIn($this->staff, menus: [MedicineRoute::MENU_LINK]);

    for ($i = 1; $i <= 5; $i++) {
        Editor::actAs($this->staff->id, fn (): MedicineRoute => MedicineRoute::create([
            'rute_obat' => sprintf('Rute Demo %02d', $i),
            'obj_id' => sprintf('OBJ-%02d', $i),
            'status' => 1,
        ]));
    }

    $countQueries = function (int $perPage): int {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->getJson(route('v1.master-data.medicine-routes.index', ['per_page' => $perPage]))->assertOk();
        $count = count(DB::getQueryLog());
        DB::disableQueryLog();

        return $count;
    };

    expect($countQueries(2))->toBe($countQueries(10));

    $route = MedicineRoute::query()->orderBy('id')->firstOrFail();

    // 1. Direferensikan oleh ref_obat.id_obat_jalur_masuk
    $medicine = Editor::actAs($this->staff->id, fn (): Medicine => Medicine::create([
        'kode' => 'OBT-RUTE',
        'nama' => 'Obat Rute Demo',
        'id_obat_jalur_masuk' => $route->id,
        'status' => '1',
    ]));

    $this->deleteJson(route('v1.master-data.medicine-routes.destroy', $route))
        ->assertUnprocessable()
        ->assertJsonPath('message', 'Jalur masuk obat tidak dapat dihapus karena masih digunakan oleh data obat. Arsipkan data obat terkait terlebih dahulu.');

    Editor::actAs($this->staff->id, fn () => $medicine->delete());

    // 2. Direferensikan oleh ref_obat_ori, trx_racikan, dan trx_resep_detail
    $createdObatOri = ! Schema::hasTable('ref_obat_ori');
    if ($createdObatOri) {
        Schema::create('ref_obat_ori', function (Blueprint $table): void {
            $table->integer('id', true);
            $table->string('nama', 255)->nullable();
            $table->integer('id_obat_jalur_masuk')->nullable();
            $table->dateTime('deleted_at')->nullable();
        });
    }

    $createdRacikan = ! Schema::hasTable('trx_racikan');
    if ($createdRacikan) {
        Schema::create('trx_racikan', function (Blueprint $table): void {
            $table->integer('id', true);
            $table->string('name', 255);
            $table->text('catatan');
            $table->text('keterangan');
            $table->integer('id_ref_obat_jalur_masuk')->nullable();
            $table->dateTime('deleted_at')->nullable();
        });
    }

    $createdResepDetail = ! Schema::hasTable('trx_resep_detail');
    if ($createdResepDetail) {
        Schema::create('trx_resep_detail', function (Blueprint $table): void {
            $table->integer('id', true);
            $table->integer('id_resep');
            $table->integer('id_lgs_log_stok');
            $table->text('catatan');
            $table->text('keterangan');
            $table->integer('id_ref_obat_jalur_masuk')->nullable();
            $table->dateTime('deleted_at')->nullable();
        });
    }

    $now = now()->format('Y-m-d H:i:s');

    try {
        $oriId = DB::table('ref_obat_ori')->insertGetId([
            'nama' => 'Obat Ori Demo',
            'id_obat_jalur_masuk' => $route->id,
            'deleted_at' => null,
        ]);

        $this->deleteJson(route('v1.master-data.medicine-routes.destroy', $route))
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Jalur masuk obat tidak dapat dihapus karena masih digunakan oleh data obat. Arsipkan data obat terkait terlebih dahulu.');

        DB::table('ref_obat_ori')->where('id', $oriId)->update(['deleted_at' => $now]);

        $racikanId = DB::table('trx_racikan')->insertGetId([
            'name' => 'Racikan Demo',
            'catatan' => '-',
            'keterangan' => '-',
            'id_ref_obat_jalur_masuk' => $route->id,
            'deleted_at' => null,
        ]);

        $this->deleteJson(route('v1.master-data.medicine-routes.destroy', $route))
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Jalur masuk obat tidak dapat dihapus karena masih digunakan pada transaksi racikan atau resep. Arsipkan data terkait terlebih dahulu.');

        DB::table('trx_racikan')->where('id', $racikanId)->update(['deleted_at' => $now]);

        $resepDetailId = DB::table('trx_resep_detail')->insertGetId([
            'id_resep' => 1,
            'id_lgs_log_stok' => 1,
            'catatan' => '-',
            'keterangan' => '-',
            'id_ref_obat_jalur_masuk' => $route->id,
            'deleted_at' => null,
        ]);

        $this->deleteJson(route('v1.master-data.medicine-routes.destroy', $route))
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Jalur masuk obat tidak dapat dihapus karena masih digunakan pada transaksi racikan atau resep. Arsipkan data terkait terlebih dahulu.');

        DB::table('trx_resep_detail')->where('id', $resepDetailId)->update(['deleted_at' => $now]);

        // Setelah semua referensi diarsipkan, rute dapat diarsipkan
        $this->deleteJson(route('v1.master-data.medicine-routes.destroy', $route))->assertNoContent();
        expect(MedicineRoute::query()->find($route->id))->toBeNull()
            ->and(MedicineRoute::query()->withDeleted()->find($route->id)?->status)->toBe(0);
    } finally {
        if ($createdResepDetail) {
            Schema::dropIfExists('trx_resep_detail');
        }
        if ($createdRacikan) {
            Schema::dropIfExists('trx_racikan');
        }
        if ($createdObatOri) {
            Schema::dropIfExists('ref_obat_ori');
        }
    }
});
