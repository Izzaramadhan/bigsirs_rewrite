<?php

use App\Enums\DeletedMarker;
use App\Models\MasterData\District;
use App\Models\MasterData\Province;
use App\Models\MasterData\Regency;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Support\Auth;

beforeEach(function () {
    $this->staff = User::factory()->create();
    Province::create(['id' => '01', 'nama' => 'Provinsi Uji', 'kode_provinsi' => 'UJI']);
    Regency::create(['id' => '0101', 'id_provinsi' => '01', 'nama' => 'Kabupaten Uji', 'kode_kabupaten' => 'K-1']);
    Regency::create(['id' => '0102', 'id_provinsi' => '01', 'nama' => 'Kota Uji', 'kode_kabupaten' => 'K-2']);
});

it('melindungi daftar, operasi tulis, dan pilihan kabupaten dengan izin Kecamatan', function () {
    $this->getJson(route('v1.master-data.districts.index'))->assertUnauthorized();
    Auth::signIn($this->staff, menus: [Regency::MENU_LINK]);
    $this->getJson(route('v1.master-data.districts.index'))->assertForbidden();
    $this->getJson(route('v1.lookups.regencies'))->assertForbidden();
    $this->postJson(route('v1.master-data.districts.store'), [])->assertForbidden();
});

it('menambah, membaca, mengubah, dan mengarsipkan kecamatan dengan audit SIMRS', function () {
    Auth::signIn($this->staff, menus: [District::MENU_LINK]);
    $payload = ['regency_id' => '0101', 'name' => ' Kecamatan Uji ', 'code' => 'KEC-1'];
    $id = $this->postJson(route('v1.master-data.districts.store'), $payload)
        ->assertCreated()
        ->assertJsonPath('data.name', 'Kecamatan Uji')
        ->assertJsonPath('data.regency_id', '0101')
        ->assertJsonPath('data.regency_name', 'Kabupaten Uji')
        ->json('data.id');

    $route = ['district' => $id];
    $this->assertDatabaseHas('ref_kecamatan', [
        'id' => $id, 'id_kabupaten' => '0101', 'id_user' => $this->staff->id, 'deleted_at' => DeletedMarker::ZERO,
    ]);

    $this->putJson(route('v1.master-data.districts.update', $route), [...$payload, 'regency_id' => '0102', 'name' => 'Kecamatan Baru'])
        ->assertOk()->assertJsonPath('data.regency_name', 'Kota Uji');
    $this->getJson(route('v1.master-data.districts.show', $route))->assertOk()->assertJsonPath('data.name', 'Kecamatan Baru');
    $this->getJson(route('v1.master-data.districts.index', ['search' => 'KEC-1', 'regency_id' => '0102', 'per_page' => 1]))
        ->assertOk()->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.id', $id);
    $this->getJson(route('v1.master-data.districts.index', ['regency_id' => '0101']))
        ->assertOk()->assertJsonCount(0, 'data');

    $this->deleteJson(route('v1.master-data.districts.destroy', $route))->assertNoContent();
    $this->getJson(route('v1.master-data.districts.show', $route))->assertNotFound();
    $this->getJson(route('v1.master-data.districts.index'))->assertOk()->assertJsonCount(0, 'data');
    $this->assertDatabaseHas('ref_kecamatan', ['id' => $id, 'status' => 0, 'id_user' => $this->staff->id]);

    $nextId = $this->postJson(route('v1.master-data.districts.store'), $payload)->assertCreated()->json('data.id');
    expect($nextId)->not->toBe($id);
});

it('hanya menawarkan kabupaten aktif dan memvalidasi kode serta nama dalam kabupaten yang sama', function () {
    Auth::signIn($this->staff, menus: [District::MENU_LINK]);
    Regency::create(['id' => '0103', 'id_provinsi' => '01', 'nama' => 'Kabupaten Nonaktif', 'kode_kabupaten' => 'NA', 'status' => 0]);
    Regency::create(['id' => '0104', 'id_provinsi' => '01', 'nama' => 'Kabupaten Arsip', 'kode_kabupaten' => 'ARSIP'])->delete();

    $this->getJson(route('v1.lookups.regencies', ['province_id' => '01']))
        ->assertOk()->assertJsonCount(2, 'data')->assertJsonPath('data.0.id', '0101');
    $this->getJson(route('v1.lookups.regencies', ['province_id' => '02']))
        ->assertOk()->assertJsonCount(0, 'data');
    $this->postJson(route('v1.master-data.districts.store'), ['regency_id' => '0104'])
        ->assertUnprocessable()->assertJsonValidationErrors(['regency_id', 'name']);

    $payload = ['regency_id' => '0101', 'name' => 'Kecamatan Uji', 'code' => 'KEC-1'];
    $this->postJson(route('v1.master-data.districts.store'), $payload)->assertCreated();
    $this->postJson(route('v1.master-data.districts.store'), [...$payload, 'regency_id' => '0102', 'code' => 'kec-1'])
        ->assertUnprocessable()->assertJsonValidationErrors('code');
    $this->postJson(route('v1.master-data.districts.store'), [...$payload, 'name' => 'kecamatan uji', 'code' => null])
        ->assertUnprocessable()->assertJsonValidationErrors('name');
    $this->postJson(route('v1.master-data.districts.store'), [...$payload, 'regency_id' => '0102', 'code' => null])
        ->assertCreated()->assertJsonPath('data.code', null);
});

it('menjaga hubungan kelurahan saat kecamatan diarsipkan atau dipindah', function () {
    Auth::signIn($this->staff, menus: [District::MENU_LINK]);
    $district = District::create(['id' => '0101001', 'id_kabupaten' => '0101', 'nama' => 'Kecamatan Uji', 'kode_kecamatan' => '', 'status' => 1]);
    if (! Schema::hasTable('ref_kelurahan')) {
        Schema::create('ref_kelurahan', function (Blueprint $table) {
            $table->increments('id');
            $table->char('id_kecamatan', 7);
            $table->string('nama');
            $table->dateTime('deleted_at');
        });
    }
    $villageId = DB::table('ref_kelurahan')->insertGetId([
        'id_kecamatan' => $district->id, 'nama' => 'Desa Uji', 'deleted_at' => DeletedMarker::ZERO,
    ]);

    if (DB::connection()->getDriverName() === 'mysql') {
        expect(DB::table('ref_wilayah')->where('id_kelurahan', $villageId)->value('kabupaten'))->toBe('Kabupaten Uji');
    }

    $this->deleteJson(route('v1.master-data.districts.destroy', $district))->assertUnprocessable();
    $this->putJson(route('v1.master-data.districts.update', $district), ['regency_id' => '0102', 'name' => 'Kecamatan Uji'])
        ->assertUnprocessable()->assertJsonValidationErrors('regency_id');
    $this->assertDatabaseHas('ref_kecamatan', ['id' => $district->id, 'id_kabupaten' => '0101', 'deleted_at' => DeletedMarker::ZERO]);
    $this->assertDatabaseHas('ref_kelurahan', ['id' => $villageId, 'id_kecamatan' => $district->id]);
});
