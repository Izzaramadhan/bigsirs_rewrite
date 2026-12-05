<?php

use App\Enums\ActiveFlag;
use App\Enums\DeletedMarker;
use App\Models\MasterData\District;
use App\Models\MasterData\ServiceType;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Support\Auth;

beforeEach(function () {
    $this->staff = User::factory()->create();
});

it('melindungi CRUD dan lookup jenis layanan berdasarkan izin menu pemilik', function () {
    $this->getJson(route('v1.master-data.service-types.index'))->assertUnauthorized();
    $this->getJson(route('v1.lookups.service-types'))->assertUnauthorized();

    Auth::signIn($this->staff, menus: [District::MENU_LINK]);
    $this->getJson(route('v1.master-data.service-types.index'))->assertForbidden();
    $this->getJson(route('v1.lookups.service-types'))->assertForbidden();
    $this->postJson(route('v1.master-data.service-types.store'), ['name' => 'Penyakit Dalam'])->assertForbidden();

    $serviceType = ServiceType::create(['nama' => 'Umum', 'tipe' => 'RL 3.1', 'status' => ActiveFlag::Active]);
    $this->putJson(route('v1.master-data.service-types.update', $serviceType), ['name' => 'Umum 2'])->assertForbidden();
    $this->patchJson(route('v1.master-data.service-types.status', $serviceType), ['is_active' => false])->assertForbidden();
    $this->deleteJson(route('v1.master-data.service-types.destroy', $serviceType))->assertForbidden();
});

it('menambah, membaca, mengubah, memfilter, dan mengarsipkan jenis layanan dengan audit SIMRS', function () {
    Auth::signIn($this->staff, menus: [ServiceType::MENU_LINK]);

    $id = $this->postJson(route('v1.master-data.service-types.store'), [
        'name' => ' Non Bedah-Kekerasan (≥18 th) ',
        'type' => ' RL 3.1 ',
    ])
        ->assertCreated()
        ->assertJsonPath('data.name', 'Non Bedah-Kekerasan (≥18 th)')
        ->assertJsonPath('data.type', 'RL 3.1')
        ->assertJsonPath('data.is_active', true)
        ->json('data.id');

    $route = ['service_type' => $id];
    $this->assertDatabaseHas('ref_jenis_layanan', [
        'id' => $id,
        'nama' => 'Non Bedah-Kekerasan (≥18 th)',
        'tipe' => 'RL 3.1',
        'status' => ActiveFlag::Active->value,
        'id_user' => $this->staff->id,
        'deleted_at' => null,
    ]);
    expect(DB::table('ref_jenis_layanan')->where('id', $id)->value('created_at'))
        ->not->toBeNull()
        ->not->toStartWith('0000-00-00');

    $this->getJson(route('v1.master-data.service-types.show', $route))
        ->assertOk()
        ->assertJsonPath('data.name', 'Non Bedah-Kekerasan (≥18 th)')
        ->assertJsonPath('data.type', 'RL 3.1');

    $this->putJson(route('v1.master-data.service-types.update', $route), [
        'name' => 'Penyakit Dalam',
        'type' => null,
    ])
        ->assertOk()
        ->assertJsonPath('data.name', 'Penyakit Dalam')
        ->assertJsonPath('data.type', null);

    $this->patchJson(route('v1.master-data.service-types.status', $route), ['is_active' => false])
        ->assertOk()
        ->assertJsonPath('data.is_active', false);

    $this->getJson(route('v1.master-data.service-types.index', [
        'is_active' => 'false',
        'search' => 'Dalam',
        'per_page' => 5,
    ]))
        ->assertOk()
        ->assertJsonPath('meta.total', 1)
        ->assertJsonPath('data.0.id', $id);

    $this->getJson(route('v1.master-data.service-types.index', ['is_active' => 'true']))
        ->assertOk()
        ->assertJsonCount(0, 'data');

    $this->deleteJson(route('v1.master-data.service-types.destroy', $route))->assertNoContent();
    $this->getJson(route('v1.master-data.service-types.show', $route))->assertNotFound();
    $this->getJson(route('v1.master-data.service-types.index'))->assertOk()->assertJsonCount(0, 'data');
    $this->assertDatabaseHas('ref_jenis_layanan', [
        'id' => $id,
        'status' => ActiveFlag::Inactive->value,
        'id_user' => $this->staff->id,
    ]);
    expect(DB::table('ref_jenis_layanan')->where('id', $id)->value('deleted_at'))->not->toBeNull();

    // Baris yang sudah diarsipkan boleh dibuat ulang dengan nama sama.
    $nextId = $this->postJson(route('v1.master-data.service-types.store'), ['name' => 'Penyakit Dalam'])
        ->assertCreated()
        ->json('data.id');
    expect($nextId)->not->toBe($id);
});

it('memvalidasi batas kolom, karakter BMP UTF-8, keunikan nama, paginasi konstan, dan lookup aktif', function () {
    Auth::signIn($this->staff, menus: [ServiceType::MENU_LINK]);

    $this->postJson(route('v1.master-data.service-types.store'), ['name' => ''])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('name');

    $this->postJson(route('v1.master-data.service-types.store'), [
        'name' => str_repeat('A', 46),
        'type' => str_repeat('R', 11),
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['name', 'type']);

    $this->postJson(route('v1.master-data.service-types.store'), ['name' => 'Layanan 🏥'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('name');

    $this->postJson(route('v1.master-data.service-types.store'), ['name' => 'Kesehatan Anak', 'type' => 'RL 3.1'])
        ->assertCreated();
    $this->postJson(route('v1.master-data.service-types.store'), ['name' => 'kesehatan anak'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('name');

    ServiceType::create(['nama' => 'Nonaktif', 'tipe' => 'RL 3.1', 'status' => ActiveFlag::Inactive]);
    ServiceType::create(['nama' => 'Terhapus', 'tipe' => 'RL 3.1', 'status' => ActiveFlag::Active])->delete();

    // Baris SIMRS lama dengan created_at = '0000-00-00 00:00:00' aman diserialisasi.
    $legacyId = DB::table('ref_jenis_layanan')->insertGetId([
        'nama' => 'Psikotes',
        'tipe' => 'RL 3.11',
        'created_at' => '0000-00-00 00:00:00',
        'deleted_at' => null,
        'status' => ActiveFlag::Active->value,
        'id_user' => $this->staff->id,
    ]);

    DB::flushQueryLog();
    DB::enableQueryLog();
    $this->getJson(route('v1.master-data.service-types.index', ['sort' => 'name', 'direction' => 'asc']))
        ->assertOk()
        ->assertJsonCount(3, 'data')
        ->assertJsonPath('data.2.id', $legacyId)
        ->assertJsonPath('data.2.created_at', null);
    expect(count(DB::getQueryLog()))->toBeLessThanOrEqual(8);
    DB::disableQueryLog();

    $this->getJson(route('v1.lookups.service-types'))
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.name', 'Kesehatan Anak');

    $this->getJson(route('v1.lookups.service-types', ['search' => '3.11']))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.name', 'Psikotes');

    $this->getJson(route('v1.master-data.service-types.index', ['per_page' => 500]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('per_page');
});

it('menolak arsip jika jenis layanan masih dipakai pada trx_visit aktif', function () {
    Auth::signIn($this->staff, menus: [ServiceType::MENU_LINK]);
    $serviceType = ServiceType::create([
        'nama' => 'Pelayanan Gawat Darurat',
        'tipe' => 'RL 3.1',
        'status' => ActiveFlag::Active,
    ]);

    if (! Schema::hasTable('trx_visit')) {
        Schema::create('trx_visit', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('id_admisi')->default(1);
            $table->integer('id_poliklinik')->nullable();
            $table->enum('order_visum', ['ya', 'tidak'])->default('tidak');
            $table->string('rujukan_internal', 50)->default('');
            $table->integer('id_poliklinik_previous')->default(0);
            $table->integer('id_dokter')->default(1);
            $table->integer('id_perawat')->default(1);
            $table->integer('id_user_triase')->default(1);
            $table->integer('id_dpjp_residen')->default(0);
            $table->integer('id_jenis_layanan')->nullable();
            $table->dateTime('updated_at');
            $table->dateTime('deleted_at');
        });
    }

    $visitId = DB::table('trx_visit')->insertGetId([
        'id_admisi' => 1,
        'id_poliklinik' => null,
        'order_visum' => 'tidak',
        'rujukan_internal' => '',
        'id_poliklinik_previous' => 0,
        'id_dokter' => 1,
        'id_perawat' => 1,
        'id_user_triase' => 1,
        'id_dpjp_residen' => 0,
        'id_jenis_layanan' => $serviceType->id,
        'updated_at' => now()->toDateTimeString(),
        'deleted_at' => DeletedMarker::ZERO,
    ]);

    $this->deleteJson(route('v1.master-data.service-types.destroy', $serviceType))
        ->assertUnprocessable()
        ->assertJsonPath('message', 'Jenis layanan masih digunakan pada data kunjungan.');

    $this->assertDatabaseHas('ref_jenis_layanan', [
        'id' => $serviceType->id,
        'status' => ActiveFlag::Active->value,
        'deleted_at' => null,
    ]);

    DB::table('trx_visit')->where('id', $visitId)->update(['deleted_at' => now()->toDateTimeString()]);

    $this->deleteJson(route('v1.master-data.service-types.destroy', $serviceType))->assertNoContent();
    $this->assertDatabaseHas('ref_jenis_layanan', [
        'id' => $serviceType->id,
        'status' => ActiveFlag::Inactive->value,
    ]);
});
