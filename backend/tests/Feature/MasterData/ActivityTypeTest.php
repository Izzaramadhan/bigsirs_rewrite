<?php

use App\Models\MasterData\ActivityType;
use App\Models\MasterData\District;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Support\Auth;

beforeEach(function () {
    $this->staff = User::factory()->create();
});

it('melindungi CRUD dan lookup jenis kegiatan untuk pemilik serta pemakai grup radiologi', function () {
    $this->getJson(route('v1.master-data.activity-types.index'))->assertUnauthorized();
    $this->getJson(route('v1.master-data.activity-types.lookup'))->assertUnauthorized();

    Auth::signIn(User::factory()->create(), menus: [District::MENU_LINK]);
    $this->getJson(route('v1.master-data.activity-types.index'))->assertForbidden();
    $this->getJson(route('v1.master-data.activity-types.lookup'))->assertForbidden();
    $this->postJson(route('v1.master-data.activity-types.store'), ['name' => 'Radiologi'])->assertForbidden();

    $activityType = ActivityType::create(['nama' => 'Radiologi', 'status' => true]);

    Auth::signIn(User::factory()->create(), menus: ['masterdata/grup_rad/']);
    $this->getJson(route('v1.master-data.activity-types.lookup'))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.name', 'Radiologi');
    $this->getJson(route('v1.master-data.activity-types.index'))->assertForbidden();
    $this->getJson(route('v1.master-data.activity-types.show', $activityType))->assertForbidden();
    $this->postJson(route('v1.master-data.activity-types.store'), ['name' => 'Baru'])->assertForbidden();
    $this->putJson(route('v1.master-data.activity-types.update', $activityType), ['name' => 'Ubah'])->assertForbidden();
    $this->patchJson(route('v1.master-data.activity-types.status', $activityType), ['is_active' => false])->assertForbidden();
    $this->deleteJson(route('v1.master-data.activity-types.destroy', $activityType))->assertForbidden();
});

it('menambah, memfilter hierarki, mencegah siklus induk, dan mengarsipkan jenis kegiatan dengan audit SIMRS', function () {
    Auth::signIn($this->staff, menus: [ActivityType::MENU_LINK]);

    $rootId = $this->postJson(route('v1.master-data.activity-types.store'), [
        'name' => ' Radiologi ',
        'parent_id' => null,
        'type' => ' RL 3.9 ',
    ])
        ->assertCreated()
        ->assertJsonPath('data.name', 'Radiologi')
        ->assertJsonPath('data.parent_id', null)
        ->assertJsonPath('data.parent', null)
        ->assertJsonPath('data.type', 'RL 3.9')
        ->assertJsonPath('data.is_active', true)
        ->json('data.id');

    $childAId = $this->postJson(route('v1.master-data.activity-types.store'), [
        'name' => 'Radiodiagnostik',
        'parent_id' => $rootId,
    ])->assertCreated()->json('data.id');

    $childBId = $this->postJson(route('v1.master-data.activity-types.store'), [
        'name' => 'Radiotherapi',
        'parent_id' => $rootId,
    ])->assertCreated()->json('data.id');

    // Nama sama diizinkan di bawah induk berbeda, tetapi ditolak di bawah induk yang sama.
    $leafAId = $this->postJson(route('v1.master-data.activity-types.store'), [
        'name' => 'Lain-lain',
        'parent_id' => $childAId,
    ])->assertCreated()->json('data.id');

    $this->postJson(route('v1.master-data.activity-types.store'), [
        'name' => 'Lain-lain',
        'parent_id' => $childBId,
    ])->assertCreated();

    $this->postJson(route('v1.master-data.activity-types.store'), [
        'name' => 'lain-lain',
        'parent_id' => $childAId,
    ])->assertUnprocessable()->assertJsonValidationErrors('name');

    $this->assertDatabaseHas('ref_jenis_kegiatan', [
        'id' => $leafAId,
        'parent_id' => $childAId,
        'nama' => 'Lain-lain',
        'status' => 1,
        'id_user' => $this->staff->id,
        'deleted_at' => null,
    ]);

    // Cegah siklus: induk tidak boleh dirinya sendiri maupun turunannya.
    $this->putJson(route('v1.master-data.activity-types.update', $rootId), [
        'name' => 'Radiologi',
        'parent_id' => $rootId,
    ])->assertUnprocessable()->assertJsonValidationErrors('parent_id');

    $this->putJson(route('v1.master-data.activity-types.update', $rootId), [
        'name' => 'Radiologi',
        'parent_id' => $leafAId,
    ])->assertUnprocessable()->assertJsonValidationErrors('parent_id');

    $this->getJson(route('v1.master-data.activity-types.show', $leafAId))
        ->assertOk()
        ->assertJsonPath('data.parent.id', $childAId)
        ->assertJsonPath('data.parent.name', 'Radiodiagnostik');

    $this->getJson(route('v1.master-data.activity-types.index', ['search' => 'Radiodiagnostik']))
        ->assertOk()
        ->assertJsonCount(2, 'data');

    $this->getJson(route('v1.master-data.activity-types.index', ['parent_id' => 'root']))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $rootId);

    $this->patchJson(route('v1.master-data.activity-types.status', $leafAId), ['is_active' => false])
        ->assertOk()
        ->assertJsonPath('data.is_active', false);

    $this->getJson(route('v1.master-data.activity-types.index', ['is_active' => 'false']))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $leafAId);

    $this->deleteJson(route('v1.master-data.activity-types.destroy', $leafAId))->assertNoContent();
    $this->getJson(route('v1.master-data.activity-types.show', $leafAId))->assertNotFound();
    $this->assertDatabaseHas('ref_jenis_kegiatan', [
        'id' => $leafAId,
        'status' => 0,
        'id_user' => $this->staff->id,
    ]);
    expect(DB::table('ref_jenis_kegiatan')->where('id', $leafAId)->value('deleted_at'))->not->toBeNull();

    // Baris yang diarsipkan boleh dibuat ulang dengan nama dan induk sama.
    $recreatedId = $this->postJson(route('v1.master-data.activity-types.store'), [
        'name' => 'Lain-lain',
        'parent_id' => $childAId,
    ])->assertCreated()->json('data.id');
    expect($recreatedId)->not->toBe($leafAId);
});

it('memvalidasi batas kolom, latin1, paginasi lookup berhierarki, dan query konstan', function () {
    Auth::signIn($this->staff, menus: [ActivityType::MENU_LINK]);

    $this->postJson(route('v1.master-data.activity-types.store'), ['name' => ''])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('name');

    $this->postJson(route('v1.master-data.activity-types.store'), [
        'name' => str_repeat('A', 101),
        'type' => str_repeat('B', 256),
    ])->assertUnprocessable()->assertJsonValidationErrors(['name', 'type']);

    $this->postJson(route('v1.master-data.activity-types.store'), [
        'name' => 'Radiologi 🔬',
        'type' => 'Tipe 🔬',
    ])->assertUnprocessable()->assertJsonValidationErrors(['name', 'type']);

    $inactive = ActivityType::create(['nama' => 'Nonaktif', 'status' => false]);
    $deleted = ActivityType::create(['nama' => 'Terhapus', 'status' => true]);
    $deleted->delete();

    $this->postJson(route('v1.master-data.activity-types.store'), [
        'name' => 'Sub Nonaktif',
        'parent_id' => $inactive->id,
    ])->assertUnprocessable()->assertJsonValidationErrors('parent_id');

    $this->postJson(route('v1.master-data.activity-types.store'), [
        'name' => 'Sub Terhapus',
        'parent_id' => $deleted->id,
    ])->assertUnprocessable()->assertJsonValidationErrors('parent_id');

    $root = ActivityType::create(['nama' => 'Radiologi', 'status' => true]);
    $child = ActivityType::create(['parent_id' => $root->id, 'nama' => 'Radiodiagnostik', 'status' => true]);
    $grandchild = ActivityType::create(['parent_id' => $child->id, 'nama' => 'C.T. Scan', 'status' => true]);

    DB::flushQueryLog();
    DB::enableQueryLog();
    $this->getJson(route('v1.master-data.activity-types.index'))
        ->assertOk()
        ->assertJsonCount(4, 'data');
    expect(count(DB::getQueryLog()))->toBeLessThanOrEqual(8);
    DB::disableQueryLog();

    // Lookup mengecualikan item beserta keturunannya dan mendukung paginasi.
    $this->getJson(route('v1.master-data.activity-types.lookup', ['exclude_id' => $child->id]))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $root->id);

    $this->getJson(route('v1.master-data.activity-types.lookup', ['per_page' => 2, 'page' => 2]))
        ->assertOk()
        ->assertJsonPath('meta.last_page', 2)
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $grandchild->id)
        ->assertJsonPath('data.0.name', '---- C.T. Scan');
});

it('menolak arsip jika masih memiliki sub-kegiatan, ref_grup_rad, atau trx_jenis_kegiatan_neonatal aktif', function () {
    Auth::signIn($this->staff, menus: [ActivityType::MENU_LINK]);
    $parent = ActivityType::create(['nama' => 'Radiologi', 'status' => true]);
    $leaf = ActivityType::create(['parent_id' => $parent->id, 'nama' => 'Foto Polos', 'status' => true]);

    $this->deleteJson(route('v1.master-data.activity-types.destroy', $parent))
        ->assertUnprocessable()
        ->assertJsonPath('message', 'Jenis kegiatan masih memiliki sub-kegiatan aktif.');

    if (! Schema::hasTable('ref_grup_rad')) {
        Schema::create('ref_grup_rad', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('id_ref_jenis_kegiatan')->nullable();
            $table->dateTime('deleted_at')->nullable();
        });
    }

    if (! Schema::hasTable('trx_jenis_kegiatan_neonatal')) {
        Schema::create('trx_jenis_kegiatan_neonatal', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('id_trx_pemeriksaan_neonatal')->default(1);
            $table->integer('id_ref_jenis_kegiatan');
            $table->integer('id_user')->default(1);
            $table->dateTime('deleted_at')->nullable();
        });
    }

    $radId = DB::table('ref_grup_rad')->insertGetId([
        'id_ref_jenis_kegiatan' => $leaf->id,
        'deleted_at' => null,
    ]);

    $this->deleteJson(route('v1.master-data.activity-types.destroy', $leaf))
        ->assertUnprocessable()
        ->assertJsonPath('message', 'Jenis kegiatan masih digunakan pada grup radiologi atau data kegiatan neonatal.');

    DB::table('ref_grup_rad')->where('id', $radId)->update(['deleted_at' => now()->toDateTimeString()]);

    $neonatalId = DB::table('trx_jenis_kegiatan_neonatal')->insertGetId([
        'id_trx_pemeriksaan_neonatal' => 1,
        'id_ref_jenis_kegiatan' => $leaf->id,
        'id_user' => 1,
        'deleted_at' => null,
    ]);

    $this->deleteJson(route('v1.master-data.activity-types.destroy', $leaf))
        ->assertUnprocessable()
        ->assertJsonPath('message', 'Jenis kegiatan masih digunakan pada grup radiologi atau data kegiatan neonatal.');

    DB::table('trx_jenis_kegiatan_neonatal')->where('id', $neonatalId)->update(['deleted_at' => now()->toDateTimeString()]);

    $this->deleteJson(route('v1.master-data.activity-types.destroy', $leaf))->assertNoContent();
    $this->deleteJson(route('v1.master-data.activity-types.destroy', $parent))->assertNoContent();
});

it('creates a root activity type without sending parent_id', function (): void {
    Auth::signIn($this->staff, menus: [ActivityType::MENU_LINK]);

    $response = $this->postJson(route('v1.master-data.activity-types.store'), [
        'name' => 'Kegiatan Tanpa Field Induk',
    ])->assertCreated()
        ->assertJsonPath('data.name', 'Kegiatan Tanpa Field Induk')
        ->assertJsonPath('data.parent_id', null);

    $this->assertDatabaseHas('ref_jenis_kegiatan', [
        'id' => $response->json('data.id'),
        'nama' => 'Kegiatan Tanpa Field Induk',
        'parent_id' => null,
    ]);
});

it('allows editing a child activity type when its existing parent is inactive but blocks switching to another inactive parent', function (): void {
    Auth::signIn($this->staff, menus: [ActivityType::MENU_LINK]);

    $parentId = $this->postJson(route('v1.master-data.activity-types.store'), [
        'name' => 'Induk Asli',
    ])->assertCreated()->json('data.id');

    $otherInactiveParentId = $this->postJson(route('v1.master-data.activity-types.store'), [
        'name' => 'Induk Nonaktif Lain',
    ])->assertCreated()->json('data.id');

    $childId = $this->postJson(route('v1.master-data.activity-types.store'), [
        'name' => 'Anak Awal',
        'parent_id' => $parentId,
    ])->assertCreated()->json('data.id');

    $this->patchJson(route('v1.master-data.activity-types.status', $parentId), [
        'is_active' => false,
    ])->assertOk();

    $this->patchJson(route('v1.master-data.activity-types.status', $otherInactiveParentId), [
        'is_active' => false,
    ])->assertOk();

    $this->putJson(route('v1.master-data.activity-types.update', $childId), [
        'name' => 'Anak Diubah PUT',
        'parent_id' => $parentId,
    ])->assertOk()
        ->assertJsonPath('data.name', 'Anak Diubah PUT')
        ->assertJsonPath('data.parent_id', $parentId);

    $this->patchJson(route('v1.master-data.activity-types.update', $childId), [
        'name' => 'Anak Diubah PATCH',
    ])->assertOk()
        ->assertJsonPath('data.name', 'Anak Diubah PATCH')
        ->assertJsonPath('data.parent_id', $parentId);

    $this->patchJson(route('v1.master-data.activity-types.update', $childId), [
        'name' => 'Pindah Induk Nonaktif',
        'parent_id' => $otherInactiveParentId,
    ])->assertUnprocessable()
        ->assertJsonValidationErrors(['parent_id']);
});
