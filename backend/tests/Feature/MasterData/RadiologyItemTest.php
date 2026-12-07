<?php

use App\Enums\DeletedMarker;
use App\Models\MasterData\District;
use App\Models\MasterData\RadiologyItem;
use App\Models\MasterData\RadiologyItemGroup;
use App\Models\User;
use App\Support\Editor;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Support\Auth;

beforeEach(function () {
    $this->staff = User::factory()->create();
    $this->group = Editor::actAs($this->staff->id, fn (): RadiologyItemGroup => RadiologyItemGroup::create([
        'nama' => 'Thorax & Paru',
        'deskripsi' => 'Kelompok pemeriksaan dada',
        'status' => '1',
    ]));
});

it('mengatur izin CRUD Item Rad, akses baca lookup kelompok item, dan penolakan CRUD lintas modul', function () {
    $this->getJson(route('v1.master-data.radiology-items.index'))->assertUnauthorized();
    $this->postJson(route('v1.master-data.radiology-items.store'), [])->assertUnauthorized();
    $this->getJson(route('v1.lookups.radiology-items'))->assertUnauthorized();

    Auth::signIn(User::factory()->create(), menus: [District::MENU_LINK]);
    $this->getJson(route('v1.master-data.radiology-items.index'))->assertForbidden();
    $this->postJson(route('v1.master-data.radiology-items.store'), [])->assertForbidden();
    $this->getJson(route('v1.lookups.radiology-items'))->assertForbidden();

    $item = Editor::actAs($this->staff->id, fn (): RadiologyItem => RadiologyItem::create([
        'nama' => 'Rontgen Thorax PA',
        'id_kelompok_item_rad' => $this->group->id,
        'status' => 1,
    ]));

    // Pemilik menu Item Rad boleh membaca lookup Kelompok Item Rad tetapi ditolak CRUD Kelompok Item Rad
    Auth::signIn($this->staff, menus: [RadiologyItem::MENU_LINK]);
    $this->getJson(route('v1.master-data.radiology-items.index'))->assertOk()->assertJsonCount(1, 'data');
    $this->getJson(route('v1.master-data.radiology-items.show', $item))->assertOk();
    $this->getJson(route('v1.lookups.radiology-items'))->assertOk()->assertJsonCount(1, 'data');
    $this->getJson(route('v1.lookups.radiology-item-groups'))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $this->group->id);

    $this->getJson(route('v1.master-data.radiology-item-groups.index'))->assertForbidden();
    $this->postJson(route('v1.master-data.radiology-item-groups.store'), ['name' => 'Ilegal'])->assertForbidden();

    // Pemilik Kelompok Item Rad tidak otomatis boleh mengakses CRUD atau lookup Item Rad
    Auth::signIn(User::factory()->create(), menus: [RadiologyItemGroup::MENU_LINK]);
    $this->getJson(route('v1.master-data.radiology-items.index'))->assertForbidden();
    $this->postJson(route('v1.master-data.radiology-items.store'), [
        'name' => 'Baru',
        'radiology_item_group_id' => $this->group->id,
    ])->assertForbidden();
    $this->getJson(route('v1.lookups.radiology-items'))->assertForbidden();
});

it('menambah, membaca, memperbarui penuh/parsial, memfilter, mengurutkan, dan mengubah status item rad dengan tanggal nol', function () {
    $secondGroup = Editor::actAs($this->staff->id, fn (): RadiologyItemGroup => RadiologyItemGroup::create([
        'nama' => 'Abdomen & Pelvis',
        'status' => '1',
    ]));

    Auth::signIn($this->staff, menus: [RadiologyItem::MENU_LINK]);

    $created = $this->postJson(route('v1.master-data.radiology-items.store'), [
        'name' => ' Rontgen Thorax PA ',
        'radiology_item_group_id' => $this->group->id,
    ])
        ->assertCreated()
        ->assertJsonPath('data.name', 'Rontgen Thorax PA')
        ->assertJsonPath('data.radiology_item_group_id', $this->group->id)
        ->assertJsonPath('data.group.id', $this->group->id)
        ->assertJsonPath('data.group.name', 'Thorax & Paru')
        ->assertJsonPath('data.is_active', true)
        ->assertJsonPath('data.status', 1);

    $itemId = $created->json('data.id');

    $this->assertDatabaseHas('ref_item_rad', [
        'id' => $itemId,
        'id_kelompok_item_rad' => $this->group->id,
        'nama' => 'Rontgen Thorax PA',
        'status' => 1,
        'deleted_at' => DeletedMarker::ZERO,
        'id_user' => $this->staff->id,
    ]);

    // Tambah item Nonaktif pada kelompok kedua
    $inactiveId = $this->postJson(route('v1.master-data.radiology-items.store'), [
        'name' => 'Foto BNO-IVP',
        'radiology_item_group_id' => $secondGroup->id,
        'is_active' => false,
    ])
        ->assertCreated()
        ->assertJsonPath('data.is_active', false)
        ->assertJsonPath('data.status', 0)
        ->json('data.id');

    // PATCH parsial mempertahankan induk dan status
    $this->patchJson(route('v1.master-data.radiology-items.update', $itemId), [
        'name' => 'Rontgen Thorax PA/Lateral',
    ])
        ->assertOk()
        ->assertJsonPath('data.name', 'Rontgen Thorax PA/Lateral')
        ->assertJsonPath('data.radiology_item_group_id', $this->group->id)
        ->assertJsonPath('data.is_active', true);

    // PUT memindah kelompok induk dan mengubah status
    $this->putJson(route('v1.master-data.radiology-items.update', $itemId), [
        'name' => 'Rontgen Thorax Pindah',
        'radiology_item_group_id' => $secondGroup->id,
        'is_active' => false,
    ])
        ->assertOk()
        ->assertJsonPath('data.radiology_item_group_id', $secondGroup->id)
        ->assertJsonPath('data.group.name', 'Abdomen & Pelvis')
        ->assertJsonPath('data.is_active', false);

    // Toggle status via endpoint status
    $this->patchJson(route('v1.master-data.radiology-items.status', $itemId), ['is_active' => true])
        ->assertOk()
        ->assertJsonPath('data.is_active', true);

    // Pencarian literal wildcard '%', filter induk, filter status, dan sorting
    $percentId = $this->postJson(route('v1.master-data.radiology-items.store'), [
        'name' => '100% Kontras',
        'radiology_item_group_id' => $this->group->id,
    ])->assertCreated()->json('data.id');

    $this->getJson(route('v1.master-data.radiology-items.index', ['search' => '100%']))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $percentId);

    $this->getJson(route('v1.master-data.radiology-items.index', ['is_active' => 'false']))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $inactiveId);

    $this->getJson(route('v1.master-data.radiology-items.index', [
        'radiology_item_group_id' => $secondGroup->id,
        'sort' => 'radiology_item_group_id',
        'direction' => 'desc',
    ]))
        ->assertOk()
        ->assertJsonCount(2, 'data');
});

it('memvalidasi batas kolom, karakter latin1, kelompok item aktif, keunikan nama, dan opsi lookup berpaginasi', function () {
    $inactiveGroup = Editor::actAs($this->staff->id, fn (): RadiologyItemGroup => RadiologyItemGroup::create([
        'nama' => 'Kelompok Nonaktif',
        'status' => '0',
    ]));
    $deletedGroup = Editor::actAs($this->staff->id, fn (): RadiologyItemGroup => RadiologyItemGroup::create([
        'nama' => 'Kelompok Terhapus',
        'status' => '1',
    ]));
    Editor::actAs($this->staff->id, fn () => $deletedGroup->delete());

    Auth::signIn($this->staff, menus: [RadiologyItem::MENU_LINK]);

    $this->postJson(route('v1.master-data.radiology-items.store'), [
        'name' => str_repeat('I', 256),
        'radiology_item_group_id' => $inactiveGroup->id,
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['name', 'radiology_item_group_id']);

    // Karakter non-latin1 (emoji) ditolak cleanly dengan 422
    $this->postJson(route('v1.master-data.radiology-items.store'), [
        'name' => 'Item Emoji 🩻',
        'radiology_item_group_id' => $deletedGroup->id,
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['name', 'radiology_item_group_id']);

    // Item dengan induk yang baru dinonaktifkan setelah tersimpan tetap bisa diubah namanya tanpa gagal validasi induk
    $legacyItem = Editor::actAs($this->staff->id, fn (): RadiologyItem => RadiologyItem::create([
        'nama' => 'Item Induk Lama',
        'id_kelompok_item_rad' => $inactiveGroup->id,
        'status' => 1,
    ]));

    $this->putJson(route('v1.master-data.radiology-items.update', $legacyItem->id), [
        'name' => 'Item Induk Lama Revisi',
        'radiology_item_group_id' => $inactiveGroup->id,
        'is_active' => true,
    ])
        ->assertOk()
        ->assertJsonPath('data.name', 'Item Induk Lama Revisi')
        ->assertJsonPath('data.group.is_active', false);

    // Nama unik tidak peka huruf besar/kecil dan bisa dipakai ulang setelah diarsipkan
    $firstId = $this->postJson(route('v1.master-data.radiology-items.store'), [
        'name' => 'Rontgen Wrist',
        'radiology_item_group_id' => $this->group->id,
    ])->assertCreated()->json('data.id');

    $this->postJson(route('v1.master-data.radiology-items.store'), [
        'name' => 'rontgen wrist',
        'radiology_item_group_id' => $this->group->id,
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['name']);

    $secondGroup = Editor::actAs($this->staff->id, fn (): RadiologyItemGroup => RadiologyItemGroup::create([
        'nama' => 'Ekstremitas',
        'status' => '1',
    ]));
    Editor::actAs($this->staff->id, fn (): RadiologyItem => RadiologyItem::create([
        'nama' => 'Rontgen Manus',
        'id_kelompok_item_rad' => $secondGroup->id,
        'status' => 1,
    ]));
    $inactiveItem = Editor::actAs($this->staff->id, fn (): RadiologyItem => RadiologyItem::create([
        'nama' => 'Item Lookup Nonaktif',
        'id_kelompok_item_rad' => $this->group->id,
        'status' => 0,
    ]));

    // Lookup paginasi + filter induk + ids
    $this->getJson(route('v1.lookups.radiology-items', ['per_page' => 2]))
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('meta.total', 3)
        ->assertJsonPath('meta.last_page', 2);

    $this->getJson(route('v1.lookups.radiology-items', ['radiology_item_group_id' => $secondGroup->id]))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.name', 'Rontgen Manus');

    $this->getJson(route('v1.lookups.radiology-items', [
        'is_active' => 'true',
        'ids' => (string) $inactiveItem->id,
    ]))
        ->assertOk()
        ->assertJsonCount(4, 'data')
        ->assertJsonFragment(['id' => $inactiveItem->id, 'is_active' => false]);

    $this->deleteJson(route('v1.master-data.radiology-items.destroy', $firstId))->assertNoContent();
    $this->getJson(route('v1.master-data.radiology-items.show', $firstId))->assertNotFound();

    $this->postJson(route('v1.master-data.radiology-items.store'), [
        'name' => 'Rontgen Wrist',
        'radiology_item_group_id' => $this->group->id,
    ])->assertCreated();
});

it('menjaga query daftar konstan dengan eager loading dan menolak arsip jika masih dipakai transaksi radiologi', function () {
    Auth::signIn($this->staff, menus: [RadiologyItem::MENU_LINK]);

    for ($i = 1; $i <= 5; $i++) {
        Editor::actAs($this->staff->id, fn (): RadiologyItem => RadiologyItem::create([
            'nama' => sprintf('Item Rad %02d', $i),
            'id_kelompok_item_rad' => $this->group->id,
            'status' => 1,
        ]));
    }

    $countQueries = function (int $perPage): int {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->getJson(route('v1.master-data.radiology-items.index', ['per_page' => $perPage]))->assertOk();
        $count = count(DB::getQueryLog());
        DB::disableQueryLog();

        return $count;
    };

    expect($countQueries(2))->toBe($countQueries(10));

    $item = RadiologyItem::query()->firstOrFail();

    $createdTrxTable = ! Schema::hasTable('trx_rad_detail_pemeriksaan');
    if ($createdTrxTable) {
        Schema::create('trx_rad_detail_pemeriksaan', function (Blueprint $table): void {
            $table->integer('id', true);
            $table->integer('id_item_rad')->nullable();
            $table->dateTime('created_at')->useCurrent();
            $table->dateTime('updated_at')->nullable();
            $table->dateTime('deleted_at');
            $table->integer('id_user')->nullable();
        });
    }

    $now = now()->format('Y-m-d H:i:s');
    $trxId = DB::table('trx_rad_detail_pemeriksaan')->insertGetId([
        'id_item_rad' => $item->id,
        'created_at' => $now,
        'updated_at' => $now,
        'deleted_at' => DeletedMarker::ZERO,
        'id_user' => $this->staff->id,
    ]);

    try {
        $this->deleteJson(route('v1.master-data.radiology-items.destroy', $item))
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Item radiologi masih digunakan oleh transaksi radiologi. Gunakan fitur nonaktifkan status.');

        DB::table('trx_rad_detail_pemeriksaan')->where('id', $trxId)->update(['deleted_at' => $now]);

        $this->deleteJson(route('v1.master-data.radiology-items.destroy', $item))->assertNoContent();
        expect(RadiologyItem::query()->find($item->id))->toBeNull()
            ->and(RadiologyItem::query()->withDeleted()->find($item->id)?->status)->toBe(0);
    } finally {
        if ($createdTrxTable) {
            Schema::dropIfExists('trx_rad_detail_pemeriksaan');
        }
    }
});
