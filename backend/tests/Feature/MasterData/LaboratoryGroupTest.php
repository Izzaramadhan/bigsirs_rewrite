<?php

use App\Enums\ActiveFlag;
use App\Enums\DeletedMarker;
use App\Models\MasterData\District;
use App\Models\MasterData\LaboratoryCategory;
use App\Models\MasterData\LaboratoryGroup;
use App\Models\MasterData\LaboratoryGroupItem;
use App\Models\MasterData\LaboratoryItem;
use App\Models\User;
use App\Support\Editor;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Support\Auth;

beforeEach(function () {
    $this->staff = User::factory()->create();
});

it('mengatur izin CRUD Grup Lab serta rangkaian lookup Kategori Lab dan Item Lab bagi pemegang menu Grup Lab saja', function () {
    $this->getJson(route('v1.master-data.laboratory-groups.index'))->assertUnauthorized();
    $this->postJson(route('v1.master-data.laboratory-groups.store'), [])->assertUnauthorized();
    $this->getJson(route('v1.lookups.laboratory-groups'))->assertUnauthorized();

    Auth::signIn(User::factory()->create(), menus: [District::MENU_LINK]);
    $this->getJson(route('v1.master-data.laboratory-groups.index'))->assertForbidden();
    $this->postJson(route('v1.master-data.laboratory-groups.store'), [])->assertForbidden();
    $this->getJson(route('v1.lookups.laboratory-groups'))->assertForbidden();

    $category = Editor::actAs($this->staff->id, fn (): LaboratoryCategory => LaboratoryCategory::create([
        'nama' => 'Hematologi Rutin',
        'tipe' => 'lab klinik',
        'status' => '1',
    ]));
    $item = Editor::actAs($this->staff->id, fn (): LaboratoryItem => LaboratoryItem::create([
        'nama' => 'HEMOGLOBIN',
        'satuan' => 'g/dL',
        'status' => '1',
    ]));
    $group = Editor::actAs($this->staff->id, function () use ($category, $item): LaboratoryGroup {
        $record = LaboratoryGroup::create([
            'nama' => 'Complete Blood Count',
            'id_kategori_lab' => $category->id,
            'harga' => 85000,
            'harga_jaspel' => 25000,
            'status' => '1',
        ]);
        LaboratoryGroupItem::create([
            'id_grup' => $record->id,
            'id_item' => $item->id,
            'status' => ActiveFlag::Active,
        ]);

        return $record;
    });

    // Grup pemilik hanya punya menu grup_lab: boleh CRUD Grup Lab & baca seluruh rangkaian lookup (Kategori + Item + Grup),
    // namun tetap mendapat 403 pada endpoint CRUD Kategori Lab dan Item Lab.
    Auth::signIn($this->staff, menus: [LaboratoryGroup::MENU_LINK]);
    $this->getJson(route('v1.lookups.laboratory-categories'))->assertOk()->assertJsonCount(1, 'data');
    $this->getJson(route('v1.lookups.laboratory-items'))->assertOk()->assertJsonCount(1, 'data');
    $this->getJson(route('v1.lookups.laboratory-groups'))->assertOk()->assertJsonCount(1, 'data');
    $this->getJson(route('v1.master-data.laboratory-groups.index'))->assertOk()->assertJsonCount(1, 'data');
    $this->getJson(route('v1.master-data.laboratory-groups.show', $group))->assertOk();

    $this->getJson(route('v1.master-data.laboratory-categories.index'))->assertForbidden();
    $this->postJson(route('v1.master-data.laboratory-categories.store'), ['name' => 'Test'])->assertForbidden();
    $this->getJson(route('v1.master-data.laboratory-items.index'))->assertForbidden();
    $this->postJson(route('v1.master-data.laboratory-items.store'), ['name' => 'Test'])->assertForbidden();

    // Pemilik Kategori Lab saja tetap mendapat 403 saat mengakses CRUD Grup Lab
    Auth::signIn(User::factory()->create(), menus: [LaboratoryCategory::MENU_LINK]);
    $this->getJson(route('v1.master-data.laboratory-groups.index'))->assertForbidden();
    $this->deleteJson(route('v1.master-data.laboratory-groups.destroy', $group))->assertForbidden();
});

it('menambah, membaca, menyinkronkan pivot map_grup_item_lab saat update, PATCH parsial, filter, dan sorting', function () {
    Auth::signIn($this->staff, menus: [LaboratoryGroup::MENU_LINK]);

    $cat1 = Editor::actAs($this->staff->id, fn (): LaboratoryCategory => LaboratoryCategory::create([
        'nama' => 'Hematologi',
        'tipe' => 'lab klinik',
        'loinc_code' => '58410-2',
        'loinc_url' => 'https://loinc.org/58410-2/',
        'status' => '1',
    ]));
    $cat2 = Editor::actAs($this->staff->id, fn (): LaboratoryCategory => LaboratoryCategory::create([
        'nama' => 'Kimia Darah',
        'tipe' => 'lab klinik',
        'status' => '1',
    ]));
    $itemA = Editor::actAs($this->staff->id, fn (): LaboratoryItem => LaboratoryItem::create([
        'nama' => 'HEMOGLOBIN',
        'satuan' => 'g/dL',
        'status' => '1',
    ]));
    $itemB = Editor::actAs($this->staff->id, fn (): LaboratoryItem => LaboratoryItem::create([
        'nama' => 'KOLESTEROL TOTAL',
        'satuan' => 'mg/dL',
        'status' => '1',
    ]));

    // Tambah mengirim single laboratory_item_id + laboratory_item_ids
    $created = $this->postJson(route('v1.master-data.laboratory-groups.store'), [
        'name' => ' Paket Darah Lengkap ',
        'laboratory_category_id' => $cat1->id,
        'laboratory_item_id' => $itemA->id,
        'laboratory_item_ids' => [$itemA->id],
        'price' => 85000,
        'harga_jaspel' => 25000,
        'loinc_code' => ' 58410-2 ',
        'loinc_url' => ' https://loinc.org/58410-2/ ',
        'snomed_code' => ' 439958008 ',
        'snomed_url' => ' https://snomed.info/id/439958008 ',
    ])
        ->assertCreated()
        ->assertJsonPath('data.name', 'Paket Darah Lengkap')
        ->assertJsonPath('data.laboratory_category_id', $cat1->id)
        ->assertJsonPath('data.laboratory_item_id', $itemA->id)
        ->assertJsonPath('data.laboratory_item_ids.0', $itemA->id)
        ->assertJsonPath('data.category.name', 'Hematologi')
        ->assertJsonPath('data.items.0.name', 'HEMOGLOBIN')
        ->assertJsonPath('data.price', 85000)
        ->assertJsonPath('data.harga_jaspel', 25000)
        ->assertJsonPath('data.is_active', true);

    $groupId = $created->json('data.id');

    $this->assertDatabaseHas('ref_grup_lab', [
        'id' => $groupId,
        'nama' => 'Paket Darah Lengkap',
        'id_kategori_lab' => $cat1->id,
        'status' => '1',
        'deleted_at' => null,
        'id_user' => $this->staff->id,
    ]);
    $this->assertDatabaseHas('map_grup_item_lab', [
        'id_grup' => $groupId,
        'id_item' => $itemA->id,
        'status' => '1',
        'deleted_at' => DeletedMarker::ZERO,
    ]);

    // Update hanya nama & harga dengan mempertahankan kedua item [itemA, itemB] tidak mengarsipkan item apa pun
    $this->postJson(route('v1.master-data.laboratory-groups.store'), [
        'name' => 'Grup Dua Item',
        'laboratory_category_id' => $cat1->id,
        'laboratory_item_ids' => [$itemA->id, $itemB->id],
        'price' => 85000,
    ])
        ->assertCreated()
        ->tap(function ($response) use ($cat1, $itemA, $itemB): void {
            $multiId = $response->json('data.id');
            $this->putJson(route('v1.master-data.laboratory-groups.update', $multiId), [
                'name' => 'Grup Dua Item Revisi',
                'laboratory_category_id' => $cat1->id,
                'laboratory_item_ids' => [$itemA->id, $itemB->id],
                'price' => 95000,
            ])
                ->assertOk()
                ->assertJsonPath('data.name', 'Grup Dua Item Revisi')
                ->assertJsonCount(2, 'data.items');

            expect(LaboratoryGroupItem::query()->where('id_grup', $multiId)->count())->toBe(2)
                ->and(LaboratoryGroupItem::query()->withDeleted()->where('id_grup', $multiId)->count())->toBe(2);
        });

    // Update mengganti kategori & item A -> item B
    $this->putJson(route('v1.master-data.laboratory-groups.update', $groupId), [
        'name' => 'Paket Profil Lipid',
        'laboratory_category_id' => $cat2->id,
        'laboratory_item_id' => $itemB->id,
        'price' => 120000,
        'harga_jaspel' => 30000,
        'is_active' => true,
    ])
        ->assertOk()
        ->assertJsonPath('data.category.id', $cat2->id)
        ->assertJsonPath('data.laboratory_item_id', $itemB->id)
        ->assertJsonCount(1, 'data.items')
        ->assertJsonPath('data.items.0.id', $itemB->id);

    expect(LaboratoryGroupItem::query()->where('id_grup', $groupId)->where('id_item', $itemA->id)->first())->toBeNull();
    $archivedPivotA = LaboratoryGroupItem::query()->withDeleted()->where('id_grup', $groupId)->where('id_item', $itemA->id)->first();
    expect($archivedPivotA)->not->toBeNull()
        ->and($archivedPivotA?->status)->toBe(ActiveFlag::Inactive);

    // PATCH parsial mempertahankan kategori & item lama
    $this->patchJson(route('v1.master-data.laboratory-groups.update', $groupId), [
        'name' => 'Profil Lipid Lengkap',
    ])
        ->assertOk()
        ->assertJsonPath('data.name', 'Profil Lipid Lengkap')
        ->assertJsonPath('data.laboratory_category_id', $cat2->id)
        ->assertJsonPath('data.items.0.id', $itemB->id)
        ->assertJsonPath('data.price', 120000);

    // Toggle status nonaktif & filter
    $this->patchJson(route('v1.master-data.laboratory-groups.status', $groupId), ['is_active' => false])
        ->assertOk()
        ->assertJsonPath('data.is_active', false);

    $this->getJson(route('v1.master-data.laboratory-groups.index', [
        'is_active' => 'false',
        'laboratory_category_id' => $cat2->id,
        'search' => 'Lipid',
        'sort_by' => 'price',
        'sort_desc' => 'true',
    ]))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $groupId);
});

it('memvalidasi panjang kolom nama varchar(50), nilai numerik, URL, status entitas induk/item, keunikan nama, dan opsi lookup', function () {
    Auth::signIn($this->staff, menus: [LaboratoryGroup::MENU_LINK]);

    $activeCat = Editor::actAs($this->staff->id, fn (): LaboratoryCategory => LaboratoryCategory::create([
        'nama' => 'Kategori Aktif',
        'status' => '1',
    ]));
    $inactiveCat = Editor::actAs($this->staff->id, fn (): LaboratoryCategory => LaboratoryCategory::create([
        'nama' => 'Kategori Nonaktif',
        'status' => '0',
    ]));
    $activeItem = Editor::actAs($this->staff->id, fn (): LaboratoryItem => LaboratoryItem::create([
        'nama' => 'Item Aktif',
        'status' => '1',
    ]));
    $inactiveItem = Editor::actAs($this->staff->id, fn (): LaboratoryItem => LaboratoryItem::create([
        'nama' => 'Item Nonaktif',
        'status' => '0',
    ]));

    $this->postJson(route('v1.master-data.laboratory-groups.store'), [
        'name' => str_repeat('G', 51),
        'laboratory_category_id' => 999999,
        'laboratory_item_ids' => [$activeItem->id, $activeItem->id],
        'price' => -100,
        'harga_jaspel' => -1,
        'loinc_url' => 'invalid-url',
        'snomed_url' => 'ftp://example.com',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors([
            'name',
            'laboratory_category_id',
            'laboratory_item_ids.1',
            'price',
            'harga_jaspel',
            'loinc_url',
            'snomed_url',
        ]);

    // Menolak nominal melebihi kapasitas presisi FLOAT (16.777.216) dan nilai ekstrem agar tidak menghasilkan 500 di MySQL FLOAT
    $this->postJson(route('v1.master-data.laboratory-groups.store'), [
        'name' => 'Grup Nominal Lewat Batas',
        'laboratory_category_id' => $activeCat->id,
        'laboratory_item_ids' => [$activeItem->id],
        'price' => 16777217,
        'discount' => 16777217,
        'harga_jaspel' => 1e39,
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['price', 'discount', 'harga_jaspel']);

    $this->postJson(route('v1.master-data.laboratory-groups.store'), [
        'name' => 'Grup Nominal Batas Aman',
        'laboratory_category_id' => $activeCat->id,
        'laboratory_item_ids' => [$activeItem->id],
        'price' => 16777216,
        'discount' => 0,
        'harga_jaspel' => 150000,
    ])->assertCreated();

    // Menolak kategori nonaktif / item nonaktif saat memilih baru
    $this->postJson(route('v1.master-data.laboratory-groups.store'), [
        'name' => 'Grup Pakai Kategori Nonaktif',
        'laboratory_category_id' => $inactiveCat->id,
        'laboratory_item_ids' => [$activeItem->id],
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['laboratory_category_id']);

    $this->postJson(route('v1.master-data.laboratory-groups.store'), [
        'name' => 'Grup Pakai Item Nonaktif',
        'laboratory_category_id' => $activeCat->id,
        'laboratory_item_ids' => [$inactiveItem->id],
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['laboratory_item_ids']);

    $first = $this->postJson(route('v1.master-data.laboratory-groups.store'), [
        'name' => 'Grup Darah',
        'laboratory_category_id' => $activeCat->id,
        'laboratory_item_ids' => [$activeItem->id],
    ])->assertCreated();
    $firstId = $first->json('data.id');

    $this->postJson(route('v1.master-data.laboratory-groups.store'), [
        'name' => 'grup darah',
        'laboratory_category_id' => $activeCat->id,
        'laboratory_item_ids' => [$activeItem->id],
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['name']);

    // Tetap boleh mengedit grup yang sudah terlanjur memakai kategori & item nonaktif selama pilihan tidak diganti
    $activeCat->update(['status' => '0']);
    $activeItem->update(['status' => '0']);

    $this->putJson(route('v1.master-data.laboratory-groups.update', $firstId), [
        'name' => 'Grup Darah',
        'laboratory_category_id' => $activeCat->id,
        'laboratory_item_ids' => [$activeItem->id],
        'price' => 50000,
    ])->assertOk();

    // Setelah arsip, nama dapat dipakai kembali
    $activeCat->update(['status' => '1']);
    $activeItem->update(['status' => '1']);
    $this->deleteJson(route('v1.master-data.laboratory-groups.destroy', $firstId))->assertNoContent();

    $this->postJson(route('v1.master-data.laboratory-groups.store'), [
        'name' => 'Grup Darah',
        'laboratory_category_id' => $activeCat->id,
        'laboratory_item_ids' => [$activeItem->id],
    ])->assertCreated();
});

it('mempertahankan tipe FLOAT pada kolom tarif grup lab di MySQL', function () {
    $columnTypes = DB::table('information_schema.COLUMNS')
        ->where('TABLE_SCHEMA', DB::connection()->getDatabaseName())
        ->where('TABLE_NAME', 'ref_grup_lab')
        ->whereIn('COLUMN_NAME', ['harga', 'diskon', 'harga_jaspel'])
        ->pluck('DATA_TYPE', 'COLUMN_NAME');

    expect($columnTypes->sortKeys()->all())->toBe([
        'diskon' => 'float',
        'harga' => 'float',
        'harga_jaspel' => 'float',
    ]);
})->skip(fn (): bool => DB::getDriverName() !== 'mysql', 'Tipe kolom diperiksa pada MySQL.');

it('menjaga query daftar konstan, menolak arsip jika masih dipakai transaksi, serta memicu harga_jaspel LAB di MySQL', function () {
    Auth::signIn($this->staff, menus: [LaboratoryGroup::MENU_LINK]);

    $cat = Editor::actAs($this->staff->id, fn (): LaboratoryCategory => LaboratoryCategory::create([
        'nama' => 'Kategori Query Test',
        'status' => '1',
    ]));
    $item = Editor::actAs($this->staff->id, fn (): LaboratoryItem => LaboratoryItem::create([
        'nama' => 'Item Query Test',
        'status' => '1',
    ]));

    for ($i = 1; $i <= 5; $i++) {
        $group = Editor::actAs($this->staff->id, fn (): LaboratoryGroup => LaboratoryGroup::create([
            'nama' => sprintf('Grup Lab %02d', $i),
            'id_kategori_lab' => $cat->id,
            'harga' => 50000 * $i,
            'harga_jaspel' => 10000 * $i,
            'status' => '1',
        ]));
        LaboratoryGroupItem::create([
            'id_grup' => $group->id,
            'id_item' => $item->id,
            'status' => ActiveFlag::Active,
        ]);
    }

    $countQueries = function (int $perPage): int {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->getJson(route('v1.master-data.laboratory-groups.index', ['per_page' => $perPage]))->assertOk();
        $count = count(DB::getQueryLog());
        DB::disableQueryLog();

        return $count;
    };

    expect($countQueries(2))->toBe($countQueries(10));

    $group = LaboratoryGroup::query()->orderBy('id')->firstOrFail();

    $createdBilling = ! Schema::hasTable('trx_billing_detail');
    if ($createdBilling) {
        Schema::create('trx_billing_detail', function (Blueprint $table): void {
            $table->integer('id', true);
            $table->integer('id_billing')->nullable();
            $table->string('jenis', 10)->nullable();
            $table->integer('ref_id')->nullable();
            $table->string('nama')->nullable();
            $table->float('harga')->nullable();
            $table->integer('jumlah_item')->nullable();
            $table->float('total')->nullable();
            $table->integer('diskon')->nullable();
            $table->integer('sub_total')->default(0);
            $table->bigInteger('harga_jaspel')->nullable();
            $table->smallInteger('status')->default(1);
            $table->smallInteger('id_user')->nullable();
            $table->dateTime('created_at')->useCurrent();
            $table->dateTime('updated_at')->nullable();
            $table->dateTime('deleted_at')->nullable();
        });
    }

    $createdDetail = ! Schema::hasTable('trx_lab_detail_pemeriksaan');
    if ($createdDetail) {
        Schema::create('trx_lab_detail_pemeriksaan', function (Blueprint $table): void {
            $table->integer('id', true);
            $table->integer('id_trx_lab')->nullable();
            $table->integer('id_grup_lab')->nullable();
            $table->integer('id_item_lab')->nullable();
            $table->dateTime('created_at')->useCurrent();
            $table->dateTime('deleted_at')->nullable();
        });
    }

    $createdMapping = ! Schema::hasTable('trx_maping_lab');
    if ($createdMapping) {
        Schema::create('trx_maping_lab', function (Blueprint $table): void {
            $table->integer('id', true);
            $table->integer('id_grup')->nullable();
            $table->integer('id_item')->nullable();
            $table->enum('status', ['0', '1'])->default('1');
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('deleted_at')->default(DeletedMarker::ZERO);
        });
    }

    $now = now()->format('Y-m-d H:i:s');
    $detailId = DB::table('trx_lab_detail_pemeriksaan')->insertGetId([
        'id_trx_lab' => 1,
        'id_grup_lab' => $group->id,
        'id_item_lab' => $item->id,
        'created_at' => $now,
        'deleted_at' => null,
    ]);

    try {
        $this->deleteJson(route('v1.master-data.laboratory-groups.destroy', $group))
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Grup lab masih digunakan oleh transaksi pemeriksaan, pemetaan lab, atau tagihan aktif. Gunakan fitur nonaktifkan status.');

        DB::table('trx_lab_detail_pemeriksaan')->where('id', $detailId)->update(['deleted_at' => $now]);

        $mapId = DB::table('trx_maping_lab')->insertGetId([
            'id_grup' => $group->id,
            'id_item' => $item->id,
            'status' => '1',
            'created_at' => $now,
            'deleted_at' => DeletedMarker::ZERO,
        ]);

        $this->deleteJson(route('v1.master-data.laboratory-groups.destroy', $group))
            ->assertUnprocessable();

        DB::table('trx_maping_lab')->where('id', $mapId)->update(['deleted_at' => $now]);

        // Tagihan aktif di trx_billing_detail memblokir pengarsipan dan (di MySQL) mengambil harga_jaspel grup aktif
        $price = (int) ($group->harga ?? 0);
        $historicalBillingId = DB::table('trx_billing_detail')->insertGetId([
            'id_billing' => 999999,
            'jenis' => 'LAB',
            'ref_id' => $group->id,
            'nama' => $group->nama,
            'harga' => $price,
            'jumlah_item' => 1,
            'total' => $price,
            'diskon' => 0,
            'sub_total' => $price,
            'harga_jaspel' => DB::connection()->getDriverName() === 'mysql' ? 0 : (int) ($group->harga_jaspel ?? 0),
            'status' => 1,
            'id_user' => $this->staff->id,
            'created_at' => $now,
            'updated_at' => $now,
            'deleted_at' => null,
        ]);

        if (DB::connection()->getDriverName() === 'mysql') {
            expect((int) DB::table('trx_billing_detail')->where('id', $historicalBillingId)->value('harga_jaspel'))
                ->toBe((int) ($group->harga_jaspel ?? 0));
        }

        $this->deleteJson(route('v1.master-data.laboratory-groups.destroy', $group))
            ->assertUnprocessable();

        // Setelah tagihan historis diarsipkan, grup boleh diarsipkan tanpa menghapus jasa pelayanan historis
        DB::table('trx_billing_detail')->where('id', $historicalBillingId)->update(['deleted_at' => $now]);

        $this->deleteJson(route('v1.master-data.laboratory-groups.destroy', $group))->assertNoContent();
        expect(LaboratoryGroup::query()->find($group->id))->toBeNull()
            ->and(LaboratoryGroup::query()->withDeleted()->find($group->id)?->status)->toBe('0')
            ->and(LaboratoryGroupItem::query()->where('id_grup', $group->id)->count())->toBe(0);

        if (DB::connection()->getDriverName() === 'mysql') {
            expect((int) DB::table('trx_billing_detail')->where('id', $historicalBillingId)->value('harga_jaspel'))
                ->toBe((int) ($group->harga_jaspel ?? 0));

            // Pada trigger asli, arsip grup tidak mengubah tarif yang dibaca saat insert.
            $newBillingId = DB::table('trx_billing_detail')->insertGetId([
                'id_billing' => 999998,
                'jenis' => 'LAB',
                'ref_id' => $group->id,
                'nama' => $group->nama,
                'harga' => $price,
                'jumlah_item' => 1,
                'total' => $price,
                'diskon' => 0,
                'sub_total' => $price,
                'harga_jaspel' => 0,
                'status' => 1,
                'id_user' => $this->staff->id,
                'created_at' => $now,
                'updated_at' => $now,
                'deleted_at' => null,
            ]);

            expect((int) DB::table('trx_billing_detail')->where('id', $newBillingId)->value('harga_jaspel'))
                ->toBe((int) ($group->harga_jaspel ?? 0));
        }
    } finally {
        if ($createdBilling) {
            Schema::dropIfExists('trx_billing_detail');
        }
        if ($createdDetail) {
            Schema::dropIfExists('trx_lab_detail_pemeriksaan');
        }
        if ($createdMapping) {
            Schema::dropIfExists('trx_maping_lab');
        }
    }
});
