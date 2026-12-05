<?php

use App\Enums\ActiveFlag;
use App\Models\MasterData\DietType;
use App\Models\MasterData\District;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Support\Auth;

beforeEach(function () {
    $this->staff = User::factory()->create();
});

it('melindungi CRUD dan lookup asuhan gizi berdasarkan izin menu pemilik', function () {
    $this->getJson(route('v1.master-data.diet-types.index'))->assertUnauthorized();
    $this->getJson(route('v1.lookups.diet-types'))->assertUnauthorized();

    Auth::signIn($this->staff, menus: [District::MENU_LINK]);
    $this->getJson(route('v1.master-data.diet-types.index'))->assertForbidden();
    $this->getJson(route('v1.lookups.diet-types'))->assertForbidden();
    $this->postJson(route('v1.master-data.diet-types.store'), ['name' => 'Diet Biasa'])->assertForbidden();

    $dietType = DietType::create(['nama' => 'Diet Biasa', 'deskripsi' => 'Tanpa pantangan', 'status' => ActiveFlag::Active]);
    $this->putJson(route('v1.master-data.diet-types.update', $dietType), ['name' => 'Diet Biasa 2'])->assertForbidden();
    $this->patchJson(route('v1.master-data.diet-types.status', $dietType), ['is_active' => false])->assertForbidden();
    $this->deleteJson(route('v1.master-data.diet-types.destroy', $dietType))->assertForbidden();
});

it('menambah, membaca, mengubah, memfilter, dan mengarsipkan asuhan gizi dengan audit SIMRS', function () {
    Auth::signIn($this->staff, menus: [DietType::MENU_LINK]);

    $id = $this->postJson(route('v1.master-data.diet-types.store'), [
        'name' => ' Diet Rendah Garam ',
        'description' => ' Pembatasan natrium ',
    ])
        ->assertCreated()
        ->assertJsonPath('data.name', 'Diet Rendah Garam')
        ->assertJsonPath('data.description', 'Pembatasan natrium')
        ->assertJsonPath('data.is_active', true)
        ->json('data.id');

    $route = ['diet_type' => $id];
    $this->assertDatabaseHas('ref_jenis_diet', [
        'id' => $id,
        'nama' => 'Diet Rendah Garam',
        'deskripsi' => 'Pembatasan natrium',
        'status' => ActiveFlag::Active->value,
        'id_user' => $this->staff->id,
        'deleted_at' => null,
    ]);

    $this->getJson(route('v1.master-data.diet-types.show', $route))
        ->assertOk()
        ->assertJsonPath('data.name', 'Diet Rendah Garam')
        ->assertJsonPath('data.description', 'Pembatasan natrium');

    $this->putJson(route('v1.master-data.diet-types.update', $route), [
        'name' => 'Diet Rendah Garam & Lemak',
        'description' => null,
    ])
        ->assertOk()
        ->assertJsonPath('data.name', 'Diet Rendah Garam & Lemak')
        ->assertJsonPath('data.description', null);

    $this->patchJson(route('v1.master-data.diet-types.status', $route), ['is_active' => false])
        ->assertOk()
        ->assertJsonPath('data.is_active', false);

    $this->getJson(route('v1.master-data.diet-types.index', [
        'is_active' => 'false',
        'search' => 'Garam',
        'per_page' => 5,
    ]))
        ->assertOk()
        ->assertJsonPath('meta.total', 1)
        ->assertJsonPath('data.0.id', $id);

    $this->getJson(route('v1.master-data.diet-types.index', ['is_active' => 'true']))
        ->assertOk()
        ->assertJsonCount(0, 'data');

    $this->deleteJson(route('v1.master-data.diet-types.destroy', $route))->assertNoContent();
    $this->getJson(route('v1.master-data.diet-types.show', $route))->assertNotFound();
    $this->getJson(route('v1.master-data.diet-types.index'))->assertOk()->assertJsonCount(0, 'data');
    $this->assertDatabaseHas('ref_jenis_diet', [
        'id' => $id,
        'status' => ActiveFlag::Inactive->value,
        'id_user' => $this->staff->id,
    ]);
    expect(DB::table('ref_jenis_diet')->where('id', $id)->value('deleted_at'))->not->toBeNull();

    // Baris yang sudah diarsipkan boleh dibuat ulang dengan nama sama.
    $nextId = $this->postJson(route('v1.master-data.diet-types.store'), ['name' => 'Diet Rendah Garam & Lemak'])
        ->assertCreated()
        ->json('data.id');
    expect($nextId)->not->toBe($id);
});

it('memvalidasi batas kolom, karakter latin1, keunikan nama, paginasi konstan, dan lookup aktif', function () {
    Auth::signIn($this->staff, menus: [DietType::MENU_LINK]);

    $this->postJson(route('v1.master-data.diet-types.store'), ['name' => ''])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('name');

    $this->postJson(route('v1.master-data.diet-types.store'), [
        'name' => str_repeat('A', 51),
        'description' => str_repeat('B', 256),
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['name', 'description']);

    $this->postJson(route('v1.master-data.diet-types.store'), [
        'name' => 'Diet 🥗',
        'description' => 'Catatan 🍎',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['name', 'description']);

    $this->postJson(route('v1.master-data.diet-types.store'), [
        'name' => 'Diet Jantung',
        'description' => 'Porsi kecil sering',
    ])->assertCreated();

    $this->postJson(route('v1.master-data.diet-types.store'), ['name' => 'diet jantung'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('name');

    DietType::create(['nama' => 'Diet Nonaktif', 'deskripsi' => 'Tidak dipakai', 'status' => ActiveFlag::Inactive]);
    DietType::create(['nama' => 'Diet Terhapus', 'deskripsi' => 'Arsip', 'status' => ActiveFlag::Active])->delete();

    DB::flushQueryLog();
    DB::enableQueryLog();
    $this->getJson(route('v1.master-data.diet-types.index', ['sort' => 'name', 'direction' => 'asc']))
        ->assertOk()
        ->assertJsonCount(2, 'data');
    expect(count(DB::getQueryLog()))->toBeLessThanOrEqual(8);
    DB::disableQueryLog();

    $this->getJson(route('v1.lookups.diet-types'))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.name', 'Diet Jantung');

    $this->getJson(route('v1.lookups.diet-types', ['search' => 'sering']))
        ->assertOk()
        ->assertJsonCount(1, 'data');

    $this->getJson(route('v1.master-data.diet-types.index', ['per_page' => 500]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('per_page');
});

it('menolak arsip jika asuhan gizi masih dipakai pada trx_diet aktif', function () {
    Auth::signIn($this->staff, menus: [DietType::MENU_LINK]);
    $dietType = DietType::create([
        'nama' => 'Diet Diabetes Melitus',
        'deskripsi' => 'Kontrol gula darah',
        'status' => ActiveFlag::Active,
    ]);

    if (! Schema::hasTable('trx_diet')) {
        Schema::create('trx_diet', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('id_visit')->nullable();
            $table->integer('id_jenis_diet')->nullable();
            $table->string('deskripsi', 255)->nullable();
            $table->dateTime('deleted_at')->nullable();
            $table->smallInteger('id_user')->default(1);
            $table->smallInteger('status')->default(1);
        });
    }

    $trxDietId = DB::table('trx_diet')->insertGetId([
        'id_visit' => 1,
        'id_jenis_diet' => $dietType->id,
        'deleted_at' => null,
        'id_user' => 1,
        'status' => 1,
    ]);

    $this->deleteJson(route('v1.master-data.diet-types.destroy', $dietType))
        ->assertUnprocessable()
        ->assertJsonPath('message', 'Asuhan gizi masih digunakan pada data diet pasien.');

    $this->assertDatabaseHas('ref_jenis_diet', [
        'id' => $dietType->id,
        'status' => ActiveFlag::Active->value,
        'deleted_at' => null,
    ]);

    DB::table('trx_diet')->where('id', $trxDietId)->update(['deleted_at' => now()->toDateTimeString()]);

    $this->deleteJson(route('v1.master-data.diet-types.destroy', $dietType))->assertNoContent();
    $this->assertDatabaseHas('ref_jenis_diet', [
        'id' => $dietType->id,
        'status' => ActiveFlag::Inactive->value,
    ]);
});
