<?php

use App\Enums\DeletedMarker;
use App\Models\MasterData\District;
use App\Models\MasterData\GenericMedicine;
use App\Models\MasterData\Medicine;
use App\Models\MasterData\MedicineCategory;
use App\Models\MasterData\MedicineClassification;
use App\Models\MasterData\MedicineRoute;
use App\Models\MasterData\MedicineUnit;
use App\Models\User;
use App\Support\Editor;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Support\Auth;

beforeEach(function () {
    $this->staff = User::factory()->create();
});

it('mengatur izin CRUD Obat, generik cepat, dan seluruh lookup logistik berdasarkan izin menu', function () {
    $this->getJson(route('v1.master-data.medicines.index'))->assertUnauthorized();
    $this->postJson(route('v1.master-data.medicines.store'), [])->assertUnauthorized();
    $this->postJson(route('v1.master-data.generic-medicines.store'), [])->assertUnauthorized();
    $this->getJson(route('v1.lookups.medicines'))->assertUnauthorized();
    $this->getJson(route('v1.lookups.medicine-classifications'))->assertUnauthorized();
    $this->getJson(route('v1.lookups.medicine-routes'))->assertUnauthorized();
    $this->getJson(route('v1.lookups.generic-medicines'))->assertUnauthorized();

    Auth::signIn(User::factory()->create(), menus: [District::MENU_LINK]);
    $this->getJson(route('v1.master-data.medicines.index'))->assertForbidden();
    $this->postJson(route('v1.master-data.generic-medicines.store'), ['name' => 'Amox'])->assertForbidden();
    $this->getJson(route('v1.lookups.medicines'))->assertForbidden();
    $this->getJson(route('v1.lookups.medicine-classifications'))->assertForbidden();
    $this->getJson(route('v1.lookups.medicine-routes'))->assertForbidden();
    $this->getJson(route('v1.lookups.generic-medicines'))->assertForbidden();

    // Pemilik kategori obat bisa baca lookup kategori, tapi mendapat 403 di CRUD & lookup khusus Obat
    Auth::signIn(User::factory()->create(), menus: [MedicineCategory::MENU_LINK]);
    $this->getJson(route('v1.lookups.medicine-categories'))->assertOk();
    $this->getJson(route('v1.master-data.medicines.index'))->assertForbidden();
    $this->getJson(route('v1.lookups.medicines'))->assertForbidden();

    $unit = Editor::actAs($this->staff->id, fn (): MedicineUnit => MedicineUnit::create(['nama' => 'Tablet', 'status' => '1']));
    $category = Editor::actAs($this->staff->id, fn (): MedicineCategory => MedicineCategory::create(['nama' => 'Analgesik', 'status' => '1']));
    $classification = Editor::actAs($this->staff->id, fn (): MedicineClassification => MedicineClassification::create(['name' => 'Obat Bebas', 'status' => 1]));
    $route = Editor::actAs($this->staff->id, fn (): MedicineRoute => MedicineRoute::create(['rute_obat' => 'Oral', 'status' => 1]));
    $generic = Editor::actAs($this->staff->id, fn (): GenericMedicine => GenericMedicine::create(['nama_objek' => 'Paracetamol', 'status' => 1]));

    $medicine = Editor::actAs($this->staff->id, fn (): Medicine => Medicine::create([
        'kode' => 'OBT001',
        'nama' => 'Paracetamol 500mg',
        'id_satuan_obat' => $unit->id,
        'id_kategori_obat' => $category->id,
        'id_golongan' => $classification->id,
        'id_obat_jalur_masuk' => $route->id,
        'id_generik' => $generic->id,
        'status' => '1',
    ]));

    // Pemilik menu Obat berhak penuh atas CRUD Obat, generik cepat, dan seluruh lookup induk + lookup Obat
    Auth::signIn($this->staff, menus: [Medicine::MENU_LINK]);
    $this->getJson(route('v1.master-data.medicines.index'))->assertOk()->assertJsonCount(1, 'data');
    $this->getJson(route('v1.master-data.medicines.show', $medicine))->assertOk();
    $this->getJson(route('v1.master-data.generic-medicines.index'))->assertOk()->assertJsonCount(1, 'data');
    $this->getJson(route('v1.lookups.medicine-units'))->assertOk()->assertJsonCount(1, 'data');
    $this->getJson(route('v1.lookups.medicine-categories'))->assertOk()->assertJsonCount(1, 'data');
    $this->getJson(route('v1.lookups.medicine-classifications'))->assertOk()->assertJsonCount(1, 'data');
    $this->getJson(route('v1.lookups.medicine-routes'))->assertOk()->assertJsonCount(1, 'data');
    $this->getJson(route('v1.lookups.generic-medicines'))->assertOk()->assertJsonCount(1, 'data');
    $this->getJson(route('v1.lookups.medicines'))->assertOk()->assertJsonCount(1, 'data');
});

it('menambah, membaca, memperbarui penuh/parsial, menjaga kolom BPJS, memfilter, dan mengubah status obat', function () {
    $unit = Editor::actAs($this->staff->id, fn (): MedicineUnit => MedicineUnit::create(['nama' => 'Tablet', 'status' => '1']));
    $category = Editor::actAs($this->staff->id, fn (): MedicineCategory => MedicineCategory::create(['nama' => 'Analgesik', 'status' => '1']));
    $otherCategory = Editor::actAs($this->staff->id, fn (): MedicineCategory => MedicineCategory::create(['nama' => 'Antibiotik', 'status' => '1']));
    $classification = Editor::actAs($this->staff->id, fn (): MedicineClassification => MedicineClassification::create(['name' => 'Obat Bebas', 'status' => 1]));
    $route = Editor::actAs($this->staff->id, fn (): MedicineRoute => MedicineRoute::create(['rute_obat' => 'Oral', 'status' => 1]));
    $generic = Editor::actAs($this->staff->id, fn (): GenericMedicine => GenericMedicine::create(['nama_objek' => 'Paracetamol', 'status' => 1]));

    Auth::signIn($this->staff, menus: [Medicine::MENU_LINK]);

    $created = $this->postJson(route('v1.master-data.medicines.store'), [
        'code' => ' OBT-001 ',
        'name' => ' Paracetamol 500mg 💊 ',
        'kfa_code' => ' 930001 ',
        'function' => ' Pereda demam ',
        'medicine_unit_id' => $unit->id,
        'medicine_category_id' => $category->id,
        'medicine_classification_id' => $classification->id,
        'medicine_route_id' => $route->id,
        'generic_medicine_id' => $generic->id,
        'description' => ' Sediaan tablet dewasa ',
    ])
        ->assertCreated()
        ->assertJsonPath('data.code', 'OBT-001')
        ->assertJsonPath('data.name', 'Paracetamol 500mg 💊')
        ->assertJsonPath('data.kfa_code', '930001')
        ->assertJsonPath('data.function', 'Pereda demam')
        ->assertJsonPath('data.unit.name', 'Tablet')
        ->assertJsonPath('data.category.name', 'Analgesik')
        ->assertJsonPath('data.classification.name', 'Obat Bebas')
        ->assertJsonPath('data.route.name', 'Oral')
        ->assertJsonPath('data.generic.name', 'Paracetamol')
        ->assertJsonPath('data.is_active', true);

    $medicineId = $created->json('data.id');

    $this->assertDatabaseHas('ref_obat', [
        'id' => $medicineId,
        'kode' => 'OBT-001',
        'nama' => 'Paracetamol 500mg 💊',
        'id_satuan_obat' => $unit->id,
        'id_kategori_obat' => $category->id,
        'id_golongan' => $classification->id,
        'id_obat_jalur_masuk' => $route->id,
        'id_generik' => $generic->id,
        'deleted_at' => null,
        'id_user' => $this->staff->id,
        'is_bpjs' => -1,
    ]);

    // Simulasikan penanda integrasi BPJS yang sudah terisi — edit biasa harus mempertahankannya
    DB::table('ref_obat')->where('id', $medicineId)->update([
        'kode_bpjs' => 'BPJS-99',
        'is_bpjs' => 1,
    ]);

    // PATCH parsial mempertahankan field relasi, deskripsi, dan kolom integrasi BPJS
    $this->patchJson(route('v1.master-data.medicines.update', $medicineId), [
        'name' => 'Paracetamol Forte 500mg',
    ])
        ->assertOk()
        ->assertJsonPath('data.name', 'Paracetamol Forte 500mg')
        ->assertJsonPath('data.code', 'OBT-001')
        ->assertJsonPath('data.unit.id', $unit->id)
        ->assertJsonPath('data.category.id', $category->id);

    $this->assertDatabaseHas('ref_obat', [
        'id' => $medicineId,
        'kode_bpjs' => 'BPJS-99',
        'is_bpjs' => 1,
    ]);

    // Toggle status via endpoint status
    $this->patchJson(route('v1.master-data.medicines.status', $medicineId), ['is_active' => false])
        ->assertOk()
        ->assertJsonPath('data.is_active', false);

    // Tambah minimal hanya name + kode kosong ganda tetap diterima + wildcard literal '%'
    $secondId = $this->postJson(route('v1.master-data.medicines.store'), [
        'code' => null,
        'name' => 'Larutan 100% Steril',
        'medicine_category_id' => $otherCategory->id,
    ])->assertCreated()->json('data.id');

    $this->postJson(route('v1.master-data.medicines.store'), [
        'code' => null,
        'name' => 'Obat Tanpa Kode 2',
    ])->assertCreated();

    $this->getJson(route('v1.master-data.medicines.index', ['search' => '100%']))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $secondId);

    $this->getJson(route('v1.master-data.medicines.index', ['category_id' => $otherCategory->id]))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $secondId);

    $this->getJson(route('v1.master-data.medicines.index', ['is_active' => 'false']))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $medicineId);
});

it('memvalidasi batas kolom, keunikan kode/nama, generik cepat latin1, relasi induk aktif, dan lookup berpaginasi', function () {
    Auth::signIn($this->staff, menus: [Medicine::MENU_LINK]);

    $this->postJson(route('v1.master-data.medicines.store'), [
        'code' => str_repeat('C', 256),
        'name' => str_repeat('N', 256),
        'kfa_code' => str_repeat('K', 256),
        'function' => str_repeat('F', 256),
        'description' => str_repeat('D', 1001),
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['code', 'name', 'kfa_code', 'function', 'description']);

    // Generik cepat: tolak karakter non-latin1, simpan yang valid, dan tolak duplikat
    $this->postJson(route('v1.master-data.generic-medicines.store'), [
        'name' => 'Generik 💊',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['name']);

    $createdGeneric = $this->postJson(route('v1.master-data.generic-medicines.store'), [
        'name' => '  Cefixime   Trihydrate  ',
    ])
        ->assertCreated()
        ->assertJsonPath('data.name', 'Cefixime Trihydrate');
    $genericId = $createdGeneric->json('data.id');

    $this->postJson(route('v1.master-data.generic-medicines.store'), [
        'name' => 'cefixime trihydrate',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['name']);

    // Induk nonaktif ditolak saat tambah baru
    $inactiveUnit = Editor::actAs($this->staff->id, fn (): MedicineUnit => MedicineUnit::create(['nama' => 'Unit Nonaktif', 'status' => '0']));
    $inactiveCategory = Editor::actAs($this->staff->id, fn (): MedicineCategory => MedicineCategory::create(['nama' => 'Kategori Nonaktif', 'status' => '0']));
    $inactiveClass = Editor::actAs($this->staff->id, fn (): MedicineClassification => MedicineClassification::create(['name' => 'Gol Nonaktif', 'status' => 0]));
    $inactiveRoute = Editor::actAs($this->staff->id, fn (): MedicineRoute => MedicineRoute::create(['rute_obat' => 'Rute Nonaktif', 'status' => 0]));
    $inactiveGeneric = Editor::actAs($this->staff->id, fn (): GenericMedicine => GenericMedicine::create(['nama_objek' => 'Generik Nonaktif', 'status' => 0]));

    $this->postJson(route('v1.master-data.medicines.store'), [
        'name' => 'Obat Induk Nonaktif',
        'medicine_unit_id' => $inactiveUnit->id,
        'medicine_category_id' => $inactiveCategory->id,
        'medicine_classification_id' => $inactiveClass->id,
        'medicine_route_id' => $inactiveRoute->id,
        'generic_medicine_id' => $inactiveGeneric->id,
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors([
            'medicine_unit_id',
            'medicine_category_id',
            'medicine_classification_id',
            'medicine_route_id',
            'generic_medicine_id',
        ]);

    // Induk nonaktif yang sudah terpasang tetap bisa dipertahankan saat edit biasa
    $activeUnit = Editor::actAs($this->staff->id, fn (): MedicineUnit => MedicineUnit::create(['nama' => 'Tablet', 'status' => '1']));
    $medicine = $this->postJson(route('v1.master-data.medicines.store'), [
        'code' => 'OBT-KEEP',
        'name' => 'Cefixime 100mg',
        'medicine_unit_id' => $activeUnit->id,
        'generic_medicine_id' => $genericId,
    ])->assertCreated();
    $medicineId = $medicine->json('data.id');

    $activeUnit->update(['status' => '0']);
    $this->putJson(route('v1.master-data.medicines.update', $medicineId), [
        'code' => 'OBT-KEEP',
        'name' => 'Cefixime 100mg Kapsul',
        'medicine_unit_id' => $activeUnit->id,
        'generic_medicine_id' => $genericId,
    ])->assertOk()->assertJsonPath('data.name', 'Cefixime 100mg Kapsul');

    // Duplikasi kode/nama aktif ditolak, lalu bisa dipakai ulang setelah arsip
    $this->postJson(route('v1.master-data.medicines.store'), [
        'code' => 'obt-keep',
        'name' => 'cefixime 100mg kapsul',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['code']);

    $this->postJson(route('v1.master-data.medicines.store'), [
        'code' => 'OBT-LAIN',
        'name' => 'cefixime 100mg kapsul',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['name']);

    // Paginasi & ids= pada seluruh lookup golongan, rute, generik, dan obat
    Editor::actAs($this->staff->id, fn (): MedicineClassification => MedicineClassification::create(['name' => 'Obat Bebas', 'status' => 1]));
    Editor::actAs($this->staff->id, fn (): MedicineClassification => MedicineClassification::create(['name' => 'Obat Keras', 'status' => 1]));
    $this->getJson(route('v1.lookups.medicine-classifications', ['per_page' => 1, 'ids' => (string) $inactiveClass->id]))
        ->assertOk()
        ->assertJsonPath('meta.last_page', 3);

    Editor::actAs($this->staff->id, fn (): MedicineRoute => MedicineRoute::create(['rute_obat' => 'Oral', 'status' => 1]));
    Editor::actAs($this->staff->id, fn (): MedicineRoute => MedicineRoute::create(['rute_obat' => 'Topikal', 'status' => 1]));
    $this->getJson(route('v1.lookups.medicine-routes', ['per_page' => 1, 'ids' => (string) $inactiveRoute->id]))
        ->assertOk()
        ->assertJsonPath('meta.last_page', 3);

    $this->getJson(route('v1.lookups.generic-medicines', ['ids' => (string) $inactiveGeneric->id]))
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonFragment(['id' => $inactiveGeneric->id, 'is_active' => false]);

    $this->getJson(route('v1.lookups.medicines', ['search' => 'Cefixime']))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $medicineId);

    // Arsip & pemakaian ulang kode/nama
    $this->deleteJson(route('v1.master-data.medicines.destroy', $medicineId))->assertNoContent();
    $this->getJson(route('v1.master-data.medicines.show', $medicineId))->assertNotFound();

    $this->postJson(route('v1.master-data.medicines.store'), [
        'code' => 'OBT-KEEP',
        'name' => 'Cefixime 100mg Kapsul',
    ])->assertCreated();
});

it('menjaga query daftar konstan dengan eager loading dan menolak arsip jika obat masih direferensikan', function () {
    Auth::signIn($this->staff, menus: [Medicine::MENU_LINK]);

    $unit = Editor::actAs($this->staff->id, fn (): MedicineUnit => MedicineUnit::create(['nama' => 'Tablet', 'status' => '1']));
    $category = Editor::actAs($this->staff->id, fn (): MedicineCategory => MedicineCategory::create(['nama' => 'Analgesik', 'status' => '1']));

    for ($i = 1; $i <= 5; $i++) {
        Editor::actAs($this->staff->id, fn (): Medicine => Medicine::create([
            'kode' => sprintf('OBT-%03d', $i),
            'nama' => sprintf('Obat Demo %02d', $i),
            'id_satuan_obat' => $unit->id,
            'id_kategori_obat' => $category->id,
            'status' => '1',
        ]));
    }

    $countQueries = function (int $perPage): int {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->getJson(route('v1.master-data.medicines.index', ['per_page' => $perPage]))->assertOk();
        $count = count(DB::getQueryLog());
        DB::disableQueryLog();

        return $count;
    };

    expect($countQueries(2))->toBe($countQueries(10));

    $medicine = Medicine::query()->firstOrFail();

    $createdFakturDetail = ! Schema::hasTable('lgs_faktur_detail');
    if ($createdFakturDetail) {
        Schema::create('lgs_faktur_detail', function (Blueprint $table): void {
            $table->integer('id', true);
            $table->integer('id_lgs_faktur')->default(1);
            $table->integer('id_obat');
            $table->integer('qty')->default(1);
            $table->double('harga_beli')->default(0);
            $table->date('ed')->default('2030-01-01');
            $table->string('batch', 50)->default('B1');
            $table->dateTime('deleted_at')->nullable();
            $table->integer('id_user')->default(1);
        });
    }

    $createdLogStok = ! Schema::hasTable('lgs_log_stok');
    if ($createdLogStok) {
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

    $createdPackageMap = ! Schema::hasTable('map_paket_obat');
    if ($createdPackageMap) {
        Schema::create('map_paket_obat', function (Blueprint $table): void {
            $table->integer('id', true);
            $table->integer('id_ref_paket_obat')->nullable();
            $table->integer('id_ref_obat')->nullable();
            $table->text('deleted_at')->nullable();
        });
    }

    $createdMasukDetail = ! Schema::hasTable('trx_obat_masuk_detail');
    if ($createdMasukDetail) {
        Schema::create('trx_obat_masuk_detail', function (Blueprint $table): void {
            $table->integer('id', true);
            $table->integer('id_obat')->nullable();
            $table->dateTime('deleted_at')->default(DeletedMarker::ZERO);
        });
    }

    $createdSurveilans = ! Schema::hasTable('trx_resep_surveilans');
    if ($createdSurveilans) {
        Schema::create('trx_resep_surveilans', function (Blueprint $table): void {
            $table->integer('id', true);
            $table->integer('no_rm')->default(1);
            $table->integer('id_visit')->default(1);
            $table->integer('id_obat');
            $table->decimal('jml_item', 10, 0)->default(1);
            $table->decimal('jml_item_farmasi', 10, 0)->default(1);
            $table->string('signa', 100)->default('3x1');
            $table->text('catatan');
            $table->enum('cek_farmasi', ['0', '1'])->default('0');
            $table->date('tgl_mulai_pemberian')->default('2026-01-01');
            $table->date('tgl_selesai_pemberian')->default('2026-01-02');
            $table->string('dosis_obat', 100)->default('500mg');
            $table->dateTime('updated_at')->default(DeletedMarker::ZERO);
            $table->dateTime('deleted_at')->default(DeletedMarker::ZERO);
            $table->integer('id_user')->default(1);
        });
    }

    $now = now()->format('Y-m-d H:i:s');
    $fakturId = DB::table('lgs_faktur_detail')->insertGetId([
        'id_lgs_faktur' => 1,
        'id_obat' => $medicine->id,
        'qty' => 10,
        'harga_beli' => 1000,
        'ed' => '2030-01-01',
        'batch' => 'BATCH-1',
        'deleted_at' => null,
        'id_user' => $this->staff->id,
    ]);
    $stokId = DB::table('lgs_log_stok')->insertGetId([
        'id_lgs_faktur_detail' => $fakturId,
        'id_gudang' => 1,
        'qty' => 25,
        'tanggal_transaksi' => $now,
        'harga_jual' => 1500,
        'deleted_at' => null,
        'id_user' => $this->staff->id,
    ]);
    $packageId = DB::table('map_paket_obat')->insertGetId([
        'id_ref_paket_obat' => 1,
        'id_ref_obat' => $medicine->id,
        'deleted_at' => null,
    ]);
    $masukId = DB::table('trx_obat_masuk_detail')->insertGetId([
        'id_obat' => $medicine->id,
        'deleted_at' => DeletedMarker::ZERO,
    ]);
    $surveilansId = DB::table('trx_resep_surveilans')->insertGetId([
        'no_rm' => 1,
        'id_visit' => 1,
        'id_obat' => $medicine->id,
        'jml_item' => 1,
        'jml_item_farmasi' => 1,
        'signa' => '3x1',
        'catatan' => '-',
        'cek_farmasi' => '0',
        'tgl_mulai_pemberian' => '2026-01-01',
        'tgl_selesai_pemberian' => '2026-01-02',
        'dosis_obat' => '500mg',
        'updated_at' => $now,
        'deleted_at' => DeletedMarker::ZERO,
        'id_user' => $this->staff->id,
    ]);

    try {
        $this->deleteJson(route('v1.master-data.medicines.destroy', $medicine))
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Obat masih digunakan pada data faktur, paket obat, atau transaksi resep. Arsipkan data terkait terlebih dahulu.');

        DB::table('lgs_faktur_detail')->where('id', $fakturId)->update(['deleted_at' => $now]);
        $this->deleteJson(route('v1.master-data.medicines.destroy', $medicine))->assertUnprocessable();

        DB::table('map_paket_obat')->where('id', $packageId)->update(['deleted_at' => $now]);
        $this->deleteJson(route('v1.master-data.medicines.destroy', $medicine))->assertUnprocessable();

        DB::table('trx_obat_masuk_detail')->where('id', $masukId)->update(['deleted_at' => $now]);
        $this->deleteJson(route('v1.master-data.medicines.destroy', $medicine))->assertUnprocessable();

        DB::table('trx_resep_surveilans')->where('id', $surveilansId)->update(['deleted_at' => $now]);

        // Meski detail faktur sudah diarsipkan, stok aktif lgs_log_stok tetap mencegah arsip obat
        $this->deleteJson(route('v1.master-data.medicines.destroy', $medicine))
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Obat masih digunakan pada data faktur, paket obat, atau transaksi resep. Arsipkan data terkait terlebih dahulu.');

        DB::table('lgs_log_stok')->where('id', $stokId)->update(['deleted_at' => '2026-12-07']);

        $this->deleteJson(route('v1.master-data.medicines.destroy', $medicine))->assertNoContent();
        expect(Medicine::query()->find($medicine->id))->toBeNull()
            ->and(Medicine::query()->withDeleted()->find($medicine->id)?->status)->toBe('0');
    } finally {
        if ($createdLogStok) {
            Schema::dropIfExists('lgs_log_stok');
        }
        if ($createdFakturDetail) {
            Schema::dropIfExists('lgs_faktur_detail');
        }
        if ($createdPackageMap) {
            Schema::dropIfExists('map_paket_obat');
        }
        if ($createdMasukDetail) {
            Schema::dropIfExists('trx_obat_masuk_detail');
        }
        if ($createdSurveilans) {
            Schema::dropIfExists('trx_resep_surveilans');
        }
    }
});
