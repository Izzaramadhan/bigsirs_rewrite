<?php

use App\Enums\DeletedMarker;
use App\Models\MasterData\District;
use App\Models\MasterData\RadiologyItemGroup;
use App\Models\User;
use App\Support\Editor;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Support\Auth;

beforeEach(function () {
    $this->staff = User::factory()->create();
});

it('mengatur izin CRUD Kelompok Item Rad dan akses baca lookup bagi pemilik serta modul pemakai', function () {
    $this->getJson(route('v1.master-data.radiology-item-groups.index'))->assertUnauthorized();
    $this->postJson(route('v1.master-data.radiology-item-groups.store'), [])->assertUnauthorized();
    $this->getJson(route('v1.lookups.radiology-item-groups'))->assertUnauthorized();

    Auth::signIn(User::factory()->create(), menus: [District::MENU_LINK]);
    $this->getJson(route('v1.master-data.radiology-item-groups.index'))->assertForbidden();
    $this->postJson(route('v1.master-data.radiology-item-groups.store'), [])->assertForbidden();
    $this->getJson(route('v1.lookups.radiology-item-groups'))->assertForbidden();

    $group = Editor::actAs($this->staff->id, fn (): RadiologyItemGroup => RadiologyItemGroup::create([
        'nama' => 'Thorax & Paru',
        'deskripsi' => 'Kelompok pemeriksaan radiologi dada',
        'status' => '1',
    ]));

    Auth::signIn($this->staff, menus: [RadiologyItemGroup::MENU_LINK]);
    $this->getJson(route('v1.master-data.radiology-item-groups.index'))->assertOk()->assertJsonCount(1, 'data');
    $this->getJson(route('v1.master-data.radiology-item-groups.show', $group))->assertOk();
    $this->getJson(route('v1.lookups.radiology-item-groups'))->assertOk()->assertJsonCount(1, 'data');

    foreach (['masterdata/item_rad/', 'masterdata/grup_rad/'] as $consumerMenu) {
        Auth::signIn(User::factory()->create(), menus: [$consumerMenu]);
        $this->getJson(route('v1.lookups.radiology-item-groups'))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Thorax & Paru')
            ->assertJsonPath('data.0.is_active', true);

        $this->getJson(route('v1.master-data.radiology-item-groups.index'))->assertForbidden();
        $this->getJson(route('v1.master-data.radiology-item-groups.show', $group))->assertForbidden();
        $this->postJson(route('v1.master-data.radiology-item-groups.store'), ['name' => 'Baru'])->assertForbidden();
        $this->putJson(route('v1.master-data.radiology-item-groups.update', $group), ['name' => 'Ubah'])->assertForbidden();
        $this->patchJson(route('v1.master-data.radiology-item-groups.update', $group), ['name' => 'Ubah'])->assertForbidden();
        $this->patchJson(route('v1.master-data.radiology-item-groups.status', $group), ['is_active' => false])->assertForbidden();
        $this->deleteJson(route('v1.master-data.radiology-item-groups.destroy', $group))->assertForbidden();
    }
});

it('menambah, membaca, memperbarui penuh/parsial, memfilter, mengurutkan, dan mengubah status kelompok item rad dengan penanda tanggal nol', function () {
    Auth::signIn($this->staff, menus: [RadiologyItemGroup::MENU_LINK]);

    $created = $this->postJson(route('v1.master-data.radiology-item-groups.store'), [
        'name' => ' Thorax & Paru ',
        'description' => ' Pemeriksaan radiologi area dada ',
    ])
        ->assertCreated()
        ->assertJsonPath('data.name', 'Thorax & Paru')
        ->assertJsonPath('data.description', 'Pemeriksaan radiologi area dada')
        ->assertJsonPath('data.is_active', true)
        ->assertJsonPath('data.status', '1');

    $groupId = $created->json('data.id');

    $this->assertDatabaseHas('ref_kelompok_item_rad', [
        'id' => $groupId,
        'nama' => 'Thorax & Paru',
        'deskripsi' => 'Pemeriksaan radiologi area dada',
        'status' => '1',
        'deleted_at' => DeletedMarker::ZERO,
        'id_user' => $this->staff->id,
    ]);

    // Tambah minimal hanya nama + status Nonaktif
    $minimalId = $this->postJson(route('v1.master-data.radiology-item-groups.store'), [
        'name' => 'Abdomen Khusus',
        'is_active' => false,
    ])
        ->assertCreated()
        ->assertJsonPath('data.description', null)
        ->assertJsonPath('data.is_active', false)
        ->assertJsonPath('data.status', '0')
        ->json('data.id');

    // PATCH parsial tidak menghapus field lain
    $this->patchJson(route('v1.master-data.radiology-item-groups.update', $groupId), [
        'name' => 'Thorax Digital',
    ])
        ->assertOk()
        ->assertJsonPath('data.name', 'Thorax Digital')
        ->assertJsonPath('data.description', 'Pemeriksaan radiologi area dada')
        ->assertJsonPath('data.is_active', true);

    // Toggle status via endpoint status
    $this->patchJson(route('v1.master-data.radiology-item-groups.status', $groupId), ['is_active' => false])
        ->assertOk()
        ->assertJsonPath('data.is_active', false)
        ->assertJsonPath('data.status', '0');

    $this->patchJson(route('v1.master-data.radiology-item-groups.status', $groupId), ['is_active' => true])
        ->assertOk()
        ->assertJsonPath('data.is_active', true);

    // Pencarian literal wildcard '%' & sorting
    $percentId = $this->postJson(route('v1.master-data.radiology-item-groups.store'), [
        'name' => '100% Khusus',
    ])->assertCreated()->json('data.id');

    $this->getJson(route('v1.master-data.radiology-item-groups.index', [
        'search' => '100%',
    ]))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $percentId);

    $this->getJson(route('v1.master-data.radiology-item-groups.index', [
        'is_active' => 'false',
    ]))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $minimalId);
});

it('memvalidasi batas kolom varchar(255), karakter latin1, keunikan nama, dan opsi lookup berpaginasi', function () {
    Auth::signIn($this->staff, menus: [RadiologyItemGroup::MENU_LINK]);

    $this->postJson(route('v1.master-data.radiology-item-groups.store'), [
        'name' => str_repeat('K', 256),
        'description' => str_repeat('D', 256),
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['name', 'description']);

    // Karakter non-latin1 (emoji) ditolak cleanly dengan 422 sebelum menyentuh MySQL latin1
    $this->postJson(route('v1.master-data.radiology-item-groups.store'), [
        'name' => 'Kelompok Emoji 🩻',
        'description' => 'Deskripsi ✅',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['name', 'description']);

    $first = $this->postJson(route('v1.master-data.radiology-item-groups.store'), [
        'name' => 'Kepala & Leher',
        'description' => 'Pemeriksaan area kepala',
    ])->assertCreated();
    $firstId = $first->json('data.id');

    $this->postJson(route('v1.master-data.radiology-item-groups.store'), [
        'name' => 'kepala & leher',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['name']);

    // Update baris sendiri tanpa mengubah nama berhasil dan mengosongkan description via null
    $this->putJson(route('v1.master-data.radiology-item-groups.update', $firstId), [
        'name' => 'Kepala & Leher',
        'description' => null,
        'is_active' => true,
    ])
        ->assertOk()
        ->assertJsonPath('data.description', null);

    Editor::actAs($this->staff->id, fn (): RadiologyItemGroup => RadiologyItemGroup::create([
        'nama' => 'Ekstremitas Atas',
        'status' => '1',
    ]));
    Editor::actAs($this->staff->id, fn (): RadiologyItemGroup => RadiologyItemGroup::create([
        'nama' => 'Abdomen & Pelvis',
        'status' => '1',
    ]));
    $inactive = Editor::actAs($this->staff->id, fn (): RadiologyItemGroup => RadiologyItemGroup::create([
        'nama' => 'Kelompok Nonaktif',
        'status' => '0',
    ]));

    $this->getJson(route('v1.lookups.radiology-item-groups', ['per_page' => 2]))
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('meta.total', 3)
        ->assertJsonPath('meta.last_page', 2);

    $this->getJson(route('v1.lookups.radiology-item-groups', ['is_active' => 'true', 'ids' => (string) $inactive->id]))
        ->assertOk()
        ->assertJsonCount(4, 'data')
        ->assertJsonFragment(['id' => $inactive->id, 'is_active' => false]);

    $this->getJson(route('v1.lookups.radiology-item-groups', ['search' => 'Abdomen']))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.name', 'Abdomen & Pelvis');

    // Setelah arsip, nama dapat dipakai ulang
    $this->deleteJson(route('v1.master-data.radiology-item-groups.destroy', $firstId))->assertNoContent();
    $this->getJson(route('v1.master-data.radiology-item-groups.show', $firstId))->assertNotFound();

    $this->postJson(route('v1.master-data.radiology-item-groups.store'), [
        'name' => 'Kepala & Leher',
    ])->assertCreated();
});

it('menjaga query daftar konstan dan menolak arsip jika masih dipakai item rad, mapping grup, atau transaksi rad', function () {
    Auth::signIn($this->staff, menus: [RadiologyItemGroup::MENU_LINK]);

    for ($i = 1; $i <= 5; $i++) {
        Editor::actAs($this->staff->id, fn (): RadiologyItemGroup => RadiologyItemGroup::create([
            'nama' => sprintf('Kelompok Rad %02d', $i),
            'status' => '1',
        ]));
    }

    $countQueries = function (int $perPage): int {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->getJson(route('v1.master-data.radiology-item-groups.index', ['per_page' => $perPage]))->assertOk();
        $count = count(DB::getQueryLog());
        DB::disableQueryLog();

        return $count;
    };

    expect($countQueries(2))->toBe($countQueries(10));

    $group = RadiologyItemGroup::query()->firstOrFail();

    $createdItemTable = ! Schema::hasTable('ref_item_rad');
    if ($createdItemTable) {
        Schema::create('ref_item_rad', function (Blueprint $table): void {
            $table->integer('id', true);
            $table->integer('id_kelompok_item_rad')->nullable();
            $table->string('nama')->nullable();
            $table->integer('status')->default(1);
            $table->dateTime('created_at')->useCurrent();
            $table->dateTime('updated_at')->nullable();
            $table->dateTime('deleted_at');
            $table->integer('id_user');
        });
    }

    $createdMapTable = ! Schema::hasTable('map_grup_kelompok_rad');
    if ($createdMapTable) {
        Schema::create('map_grup_kelompok_rad', function (Blueprint $table): void {
            $table->integer('id', true);
            $table->integer('id_grup_rad')->nullable();
            $table->integer('id_kelompok_rad')->nullable();
            $table->integer('status')->default(1);
            $table->dateTime('created_at')->useCurrent();
            $table->dateTime('updated_at')->nullable();
            $table->dateTime('deleted_at');
            $table->integer('id_user');
        });
    }

    $createdTrxTable = ! Schema::hasTable('trx_rad_detail_pemeriksaan');
    if ($createdTrxTable) {
        Schema::create('trx_rad_detail_pemeriksaan', function (Blueprint $table): void {
            $table->integer('id', true);
            $table->integer('id_kelompok_item_rad')->nullable();
            $table->dateTime('created_at')->useCurrent();
            $table->dateTime('updated_at')->nullable();
            $table->dateTime('deleted_at');
            $table->integer('id_user')->nullable();
        });
    }

    $now = now()->format('Y-m-d H:i:s');
    $itemId = DB::table('ref_item_rad')->insertGetId([
        'id_kelompok_item_rad' => $group->id,
        'nama' => 'Foto Thorax PA',
        'status' => 1,
        'created_at' => $now,
        'updated_at' => $now,
        'deleted_at' => DeletedMarker::ZERO,
        'id_user' => $this->staff->id,
    ]);
    $mapId = DB::table('map_grup_kelompok_rad')->insertGetId([
        'id_grup_rad' => 1,
        'id_kelompok_rad' => $group->id,
        'status' => 1,
        'created_at' => $now,
        'updated_at' => $now,
        'deleted_at' => DeletedMarker::ZERO,
        'id_user' => $this->staff->id,
    ]);
    $trxId = DB::table('trx_rad_detail_pemeriksaan')->insertGetId([
        'id_kelompok_item_rad' => $group->id,
        'created_at' => $now,
        'updated_at' => $now,
        'deleted_at' => DeletedMarker::ZERO,
        'id_user' => $this->staff->id,
    ]);

    try {
        // 1. Tertahan oleh ref_item_rad
        $this->deleteJson(route('v1.master-data.radiology-item-groups.destroy', $group))
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Kelompok item radiologi masih digunakan oleh item radiologi. Gunakan fitur nonaktifkan status.');

        // Meskipun status = 0, ref_item_rad belum terarsip tetap memblokir
        DB::table('ref_item_rad')->where('id', $itemId)->update(['status' => 0]);
        $this->deleteJson(route('v1.master-data.radiology-item-groups.destroy', $group))
            ->assertUnprocessable();

        // Arsipkan ref_item_rad -> kini tertahan oleh map_grup_kelompok_rad
        DB::table('ref_item_rad')->where('id', $itemId)->update(['deleted_at' => $now]);
        $this->deleteJson(route('v1.master-data.radiology-item-groups.destroy', $group))
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Kelompok item radiologi masih digunakan oleh grup radiologi. Gunakan fitur nonaktifkan status.');

        // Arsipkan map_grup_kelompok_rad -> kini tertahan oleh trx_rad_detail_pemeriksaan
        DB::table('map_grup_kelompok_rad')->where('id', $mapId)->update(['deleted_at' => $now]);
        $this->deleteJson(route('v1.master-data.radiology-item-groups.destroy', $group))
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Kelompok item radiologi masih digunakan oleh transaksi radiologi.');

        // Arsipkan trx_rad_detail_pemeriksaan -> arsip kelompok item rad berhasil & status menjadi '0'
        DB::table('trx_rad_detail_pemeriksaan')->where('id', $trxId)->update(['deleted_at' => $now]);

        $this->deleteJson(route('v1.master-data.radiology-item-groups.destroy', $group))->assertNoContent();
        expect(RadiologyItemGroup::query()->find($group->id))->toBeNull()
            ->and(RadiologyItemGroup::query()->withDeleted()->find($group->id)?->status)->toBe('0');
    } finally {
        if ($createdItemTable) {
            Schema::dropIfExists('ref_item_rad');
        }
        if ($createdMapTable) {
            Schema::dropIfExists('map_grup_kelompok_rad');
        }
        if ($createdTrxTable) {
            Schema::dropIfExists('trx_rad_detail_pemeriksaan');
        }
    }
});
