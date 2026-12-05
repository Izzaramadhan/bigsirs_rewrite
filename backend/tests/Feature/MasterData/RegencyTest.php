<?php

use App\Enums\DeletedMarker;
use App\Models\MasterData\Province;
use App\Models\MasterData\Regency;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\Support\Auth;

beforeEach(function () {
    $this->staff = User::factory()->create();
    Province::create(['id' => '01', 'nama' => 'Provinsi Uji', 'kode_provinsi' => 'UJI']);
});

it('membatasi daftar dan pilihan provinsi ke grup berizin Kabupaten', function () {
    $this->getJson(route('v1.master-data.regencies.index'))->assertUnauthorized();
    Auth::signIn($this->staff, menus: ['masterdata/poliklinik/']);
    $this->getJson(route('v1.master-data.regencies.index'))->assertForbidden();
    $this->getJson(route('v1.lookups.provinces'))->assertForbidden();
    $this->postJson(route('v1.master-data.regencies.store'), [])->assertForbidden();
});

it('menyimpan, menampilkan, mengubah, dan mengarsipkan kabupaten dengan audit SIMRS', function () {
    Auth::signIn($this->staff, menus: [Regency::MENU_LINK]);
    $payload = ['province_id' => '01', 'name' => ' Kabupaten Uji ', 'code' => 'ABC'];
    $id = $this->postJson(route('v1.master-data.regencies.store'), $payload)
        ->assertCreated()
        ->assertJsonPath('data.name', 'Kabupaten Uji')
        ->assertJsonPath('data.province_id', '01')
        ->assertJsonPath('data.province_name', 'Provinsi Uji')
        ->json('data.id');

    $route = ['regency' => $id];
    $this->assertDatabaseHas('ref_kabupaten', [
        'id' => $id, 'id_provinsi' => '01', 'id_user' => $this->staff->id, 'deleted_at' => DeletedMarker::ZERO,
    ]);
    $this->getJson(route('v1.master-data.regencies.show', $route))->assertOk()->assertJsonPath('data.id', $id);
    $this->putJson(route('v1.master-data.regencies.update', $route), [...$payload, 'name' => 'Kota Uji'])
        ->assertOk()->assertJsonPath('data.name', 'Kota Uji');
    $this->getJson(route('v1.master-data.regencies.index', ['search' => 'ABC', 'province_id' => '01', 'per_page' => 1]))
        ->assertOk()->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.name', 'Kota Uji');
    $this->deleteJson(route('v1.master-data.regencies.destroy', $route))->assertNoContent();
    $this->getJson(route('v1.master-data.regencies.show', $route))->assertNotFound();
    $this->getJson(route('v1.master-data.regencies.index'))->assertOk()->assertJsonCount(0, 'data');
    $this->assertDatabaseHas('ref_kabupaten', ['id' => $id, 'status' => 0, 'id_user' => $this->staff->id]);

    $nextId = $this->postJson(route('v1.master-data.regencies.store'), $payload)->assertCreated()->json('data.id');
    expect($nextId)->not->toBe($id);
});

it('memvalidasi provinsi aktif dan kode opsional yang unik', function () {
    Auth::signIn($this->staff, menus: [Regency::MENU_LINK]);
    Province::create(['id' => '02', 'nama' => 'Provinsi Lama', 'kode_provinsi' => 'LAMA'])->delete();
    $this->getJson(route('v1.lookups.provinces'))->assertExactJson(['data' => [
        ['id' => '01', 'name' => 'Provinsi Uji', 'code' => 'UJI'],
    ]]);
    $this->postJson(route('v1.master-data.regencies.store'), ['province_id' => '02'])
        ->assertUnprocessable()->assertJsonValidationErrors(['province_id', 'name']);
    $payload = ['province_id' => '01', 'name' => 'Kabupaten Uji', 'code' => 'ABC'];
    $this->postJson(route('v1.master-data.regencies.store'), $payload)->assertCreated();
    $this->postJson(route('v1.master-data.regencies.store'), [...$payload, 'code' => 'abc'])
        ->assertUnprocessable()->assertJsonValidationErrors('code');
    $this->postJson(route('v1.master-data.regencies.store'), [...$payload, 'code' => null])
        ->assertCreated()->assertJsonPath('data.code', null);
});

it('menolak arsip jika masih dipakai kecamatan dan mempertahankan foreign key', function () {
    Auth::signIn($this->staff, menus: [Regency::MENU_LINK]);
    $regency = Regency::create(['id' => '0101', 'id_provinsi' => '01', 'nama' => 'Kabupaten Uji', 'kode_kabupaten' => 'K-1', 'status' => 1]);

    if (DB::connection()->getDriverName() === 'mysql') {
        expect(DB::table('ref_wilayah')->where('id_kabupaten', $regency->id)->count())->toBe(0);
    }

    DB::table('ref_kecamatan')->insert([
        'id' => '0101001', 'id_kabupaten' => $regency->id, 'nama' => 'Kecamatan Uji', 'kode_kecamatan' => 'K-1',
        'updated_at' => now()->toDateTimeString(), 'deleted_at' => DeletedMarker::ZERO, 'id_user' => $this->staff->id,
    ]);

    $this->deleteJson(route('v1.master-data.regencies.destroy', $regency))
        ->assertUnprocessable()->assertJsonPath('message', 'Kabupaten/kota masih digunakan pada data kecamatan atau data SIMRS terkait.');
    $this->assertDatabaseHas('ref_kabupaten', ['id' => '0101', 'deleted_at' => DeletedMarker::ZERO, 'status' => 1]);
    $this->assertDatabaseHas('ref_kecamatan', ['id' => '0101001', 'id_kabupaten' => '0101']);
});
