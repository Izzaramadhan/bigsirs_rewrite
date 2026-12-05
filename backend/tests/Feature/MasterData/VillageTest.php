<?php

use App\Enums\DeletedMarker;
use App\Models\MasterData\District;
use App\Models\MasterData\Province;
use App\Models\MasterData\Regency;
use App\Models\MasterData\Village;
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
    District::create(['id' => '0101001', 'id_kabupaten' => '0101', 'nama' => 'Kecamatan Uji', 'kode_kecamatan' => 'KEC-1', 'status' => 1]);
    District::create(['id' => '0102001', 'id_kabupaten' => '0102', 'nama' => 'Kecamatan Kota', 'kode_kecamatan' => 'KEC-2', 'status' => 1]);
});

it('membatasi CRUD Kelurahan dan lookup wilayah sesuai izin menu', function () {
    $this->getJson(route('v1.master-data.villages.index'))->assertUnauthorized();
    $this->getJson(route('v1.lookups.districts'))->assertUnauthorized();
    $this->getJson(route('v1.lookups.villages'))->assertUnauthorized();

    Auth::signIn($this->staff, menus: [District::MENU_LINK]);
    $this->getJson(route('v1.master-data.villages.index'))->assertForbidden();
    $this->getJson(route('v1.lookups.districts'))->assertForbidden();
    $this->getJson(route('v1.lookups.villages'))->assertForbidden();
    $this->postJson(route('v1.master-data.villages.store'), [])->assertForbidden();
});

it('memberikan lookup alamat tanpa akses CRUD Kelurahan kepada grup Pegawai dan Dokter', function (string $link) {
    Auth::signIn($this->staff, menus: [$link]);

    $this->getJson(route('v1.lookups.provinces'))->assertOk();
    $this->getJson(route('v1.lookups.regencies', ['province_id' => '01']))->assertOk()->assertJsonCount(2, 'data');
    $this->getJson(route('v1.lookups.districts', ['regency_id' => '0101']))
        ->assertOk()->assertJsonPath('data.0.id', '0101001');
    $this->getJson(route('v1.lookups.villages', ['district_id' => '0101001']))->assertOk();

    $this->getJson(route('v1.master-data.villages.index'))->assertForbidden();
    $this->postJson(route('v1.master-data.villages.store'), [])->assertForbidden();
})->with(['masterdata/pegawai/', 'masterdata/dokter/']);

it('membatasi tiap halaman opsi kecamatan ke kabupaten yang dipilih', function () {
    Auth::signIn($this->staff, menus: [Village::MENU_LINK]);
    $this->getJson(route('v1.lookups.regencies'))->assertOk()->assertJsonCount(2, 'data');

    for ($i = 2; $i <= 101; $i++) {
        District::create([
            'id' => sprintf('0101%03d', $i), 'id_kabupaten' => '0101',
            'nama' => sprintf('Kecamatan %03d', $i), 'kode_kecamatan' => 'KEC-'.$i, 'status' => 1,
        ]);
    }

    $this->getJson(route('v1.lookups.districts', ['regency_id' => '0101']))
        ->assertOk()->assertJsonCount(100, 'data')->assertJsonPath('meta.last_page', 2);
    $this->getJson(route('v1.lookups.districts', ['regency_id' => '0101', 'page' => 2]))
        ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.regency_id', '0101');
});

it('menambah, membaca, mengubah, dan mengarsipkan kelurahan dengan audit SIMRS', function () {
    Auth::signIn($this->staff, menus: [Village::MENU_LINK]);
    $payload = ['district_id' => '0101001', 'name' => ' Kelurahan Uji ', 'code' => ' KEL-1 '];

    $id = $this->postJson(route('v1.master-data.villages.store'), $payload)
        ->assertCreated()
        ->assertJsonPath('data.name', 'Kelurahan Uji')
        ->assertJsonPath('data.code', 'KEL-1')
        ->assertJsonPath('data.district_id', '0101001')
        ->assertJsonPath('data.district_name', 'Kecamatan Uji')
        ->assertJsonPath('data.regency_id', '0101')
        ->assertJsonPath('data.regency_name', 'Kabupaten Uji')
        ->assertJsonPath('data.is_active', true)
        ->json('data.id');

    $route = ['village' => $id];
    $this->assertDatabaseHas('ref_kelurahan', [
        'id' => $id,
        'id_kecamatan' => '0101001',
        'nama' => 'Kelurahan Uji',
        'kode_kelurahan' => 'KEL-1',
        'status' => 1,
        'id_user' => $this->staff->id,
        'deleted_at' => DeletedMarker::ZERO,
    ]);

    if (DB::connection()->getDriverName() === 'mysql') {
        expect(DB::table('ref_wilayah')->where('id_kelurahan', $id)->value('kabupaten'))->toBe('Kabupaten Uji');
    }

    $this->putJson(route('v1.master-data.villages.update', $route), [
        'district_id' => '0102001',
        'name' => 'Kelurahan Baru',
        'code' => 'KEL-1',
    ])
        ->assertOk()
        ->assertJsonPath('data.district_id', '0102001')
        ->assertJsonPath('data.district_name', 'Kecamatan Kota')
        ->assertJsonPath('data.regency_name', 'Kota Uji');

    $this->getJson(route('v1.master-data.villages.show', $route))
        ->assertOk()
        ->assertJsonPath('data.name', 'Kelurahan Baru');

    $this->getJson(route('v1.master-data.villages.index', ['search' => 'KEL-1', 'district_id' => '0102001', 'per_page' => 1]))
        ->assertOk()
        ->assertJsonPath('meta.total', 1)
        ->assertJsonPath('data.0.id', $id);

    $this->getJson(route('v1.master-data.villages.index', ['district_id' => '0101001']))
        ->assertOk()
        ->assertJsonCount(0, 'data');

    $this->getJson(route('v1.master-data.villages.index', ['regency_id' => '0102']))
        ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $id);
    $this->getJson(route('v1.master-data.villages.index', ['regency_id' => '0101']))
        ->assertOk()->assertJsonCount(0, 'data');

    $this->deleteJson(route('v1.master-data.villages.destroy', $route))->assertNoContent();
    $this->getJson(route('v1.master-data.villages.show', $route))->assertNotFound();
    $this->getJson(route('v1.master-data.villages.index'))->assertOk()->assertJsonCount(0, 'data');
    $this->assertDatabaseHas('ref_kelurahan', ['id' => $id, 'status' => 0, 'id_user' => $this->staff->id]);
    expect(DB::table('ref_kelurahan')->where('id', $id)->value('deleted_at'))->not->toBe(DeletedMarker::ZERO);

    if (DB::connection()->getDriverName() === 'mysql') {
        expect(DB::table('ref_wilayah')->where('id_kelurahan', $id)->exists())->toBeFalse();
    }

    $nextId = $this->postJson(route('v1.master-data.villages.store'), $payload)->assertCreated()->json('data.id');
    expect($nextId)->not->toBe($id);
});

it('hanya menawarkan kecamatan aktif dan memvalidasi input, kode, serta nama dalam kecamatan yang sama', function () {
    Auth::signIn($this->staff, menus: [Village::MENU_LINK]);
    District::create(['id' => '0101002', 'id_kabupaten' => '0101', 'nama' => 'Kecamatan Nonaktif', 'kode_kecamatan' => 'NA', 'status' => 0]);
    District::create(['id' => '0101003', 'id_kabupaten' => '0101', 'nama' => 'Kecamatan Arsip', 'kode_kecamatan' => 'ARSIP'])->delete();

    $this->getJson(route('v1.lookups.districts', ['regency_id' => '0101']))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', '0101001');

    $this->getJson(route('v1.lookups.districts', ['regency_id' => '9999']))
        ->assertOk()
        ->assertJsonCount(0, 'data');

    $this->postJson(route('v1.master-data.villages.store'), ['district_id' => '0101002'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['district_id', 'name']);

    $this->postJson(route('v1.master-data.villages.store'), ['district_id' => '0101003', 'name' => 'Desa Emoji 😀'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['district_id', 'name']);

    $payload = ['district_id' => '0101001', 'name' => 'Kelurahan Uji', 'code' => 'KEL-1'];
    $this->postJson(route('v1.master-data.villages.store'), $payload)->assertCreated();

    $this->postJson(route('v1.master-data.villages.store'), [...$payload, 'district_id' => '0102001', 'code' => 'kel-1'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('code');

    $this->postJson(route('v1.master-data.villages.store'), [...$payload, 'name' => 'kelurahan uji', 'code' => null])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('name');

    $this->postJson(route('v1.master-data.villages.store'), [...$payload, 'district_id' => '0102001', 'code' => null])
        ->assertCreated()
        ->assertJsonPath('data.code', null);

    $this->postJson(route('v1.master-data.villages.store'), ['district_id' => '0101001', 'name' => 'Kelurahan Lain', 'code' => ''])
        ->assertCreated()
        ->assertJsonPath('data.code', null);
});

it('memfilter pilihan kelurahan aktif dan menjaga jumlah query daftar tetap konstan', function () {
    Auth::signIn($this->staff, menus: [Village::MENU_LINK]);

    for ($i = 1; $i <= 6; $i++) {
        Village::create([
            'id_kecamatan' => $i <= 4 ? '0101001' : '0102001',
            'nama' => sprintf('Desa %02d', $i),
            'kode_kelurahan' => sprintf('KD-%02d', $i),
            'status' => $i === 6 ? 0 : 1,
        ]);
    }
    Village::create(['id_kecamatan' => '0101001', 'nama' => 'Desa Terhapus', 'kode_kelurahan' => 'KD-DEL', 'status' => 1])->delete();

    $this->getJson(route('v1.lookups.villages', ['district_id' => '0101001']))
        ->assertOk()
        ->assertJsonCount(4, 'data')
        ->assertJsonPath('data.0.district_name', 'Kecamatan Uji')
        ->assertJsonPath('data.0.regency_name', 'Kabupaten Uji');

    $this->getJson(route('v1.lookups.villages', ['search' => 'Kota']))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.name', 'Desa 05');

    $countQueries = function (int $perPage): int {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->getJson(route('v1.master-data.villages.index', ['per_page' => $perPage]))->assertOk();
        $count = count(DB::getQueryLog());
        DB::disableQueryLog();

        return $count;
    };

    expect($countQueries(2))->toBe($countQueries(10));
});

it('menolak arsip atau pindah kecamatan jika kelurahan masih dipakai data SIMRS', function () {
    Auth::signIn($this->staff, menus: [Village::MENU_LINK]);
    $village = Village::create([
        'id_kecamatan' => '0101001',
        'nama' => 'Kelurahan Terpakai',
        'kode_kelurahan' => 'KEL-REF',
        'status' => 1,
    ]);

    if (! Schema::hasTable('master_person_index')) {
        Schema::create('master_person_index', function (Blueprint $table) {
            $table->increments('id');
            $table->char('id_kelurahan', 10)->nullable();
            $table->string('no_hp', 50)->default('0812');
            $table->dateTime('deleted_at')->nullable();
        });
    }

    $personId = DB::table('master_person_index')->insertGetId([
        'id_kelurahan' => (string) $village->id,
        'no_hp' => '08123456789',
        'deleted_at' => null,
    ]);

    $this->deleteJson(route('v1.master-data.villages.destroy', $village))
        ->assertUnprocessable()
        ->assertJsonPath('message', 'Kelurahan masih digunakan pada data pasien atau data SIMRS terkait.');

    $this->putJson(route('v1.master-data.villages.update', $village), [
        'district_id' => '0102001',
        'name' => 'Kelurahan Terpakai',
        'code' => 'KEL-REF',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('district_id');

    $this->putJson(route('v1.master-data.villages.update', $village), [
        'district_id' => '0101001',
        'name' => 'Kelurahan Diperbarui',
        'code' => 'KEL-REF',
    ])
        ->assertOk()
        ->assertJsonPath('data.name', 'Kelurahan Diperbarui');

    DB::table('master_person_index')->where('id', $personId)->update(['deleted_at' => now()->toDateTimeString()]);

    $this->deleteJson(route('v1.master-data.villages.destroy', $village))->assertNoContent();
    $this->assertDatabaseHas('ref_kelurahan', ['id' => $village->id, 'status' => 0]);
});
