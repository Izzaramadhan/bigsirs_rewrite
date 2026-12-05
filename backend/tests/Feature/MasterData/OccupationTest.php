<?php

use App\Enums\ActiveFlag;
use App\Enums\DeletedMarker;
use App\Models\MasterData\District;
use App\Models\MasterData\Occupation;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Support\Auth;

beforeEach(function () {
    $this->staff = User::factory()->create();
});

it('mengatur izin CRUD Pekerjaan dan akses baca lookup untuk pemilik serta pemakai', function (string $consumerMenu) {
    $this->getJson(route('v1.master-data.occupations.index'))->assertUnauthorized();
    $this->getJson(route('v1.lookups.occupations'))->assertUnauthorized();

    Auth::signIn(User::factory()->create(), menus: [District::MENU_LINK]);
    $this->getJson(route('v1.master-data.occupations.index'))->assertForbidden();
    $this->getJson(route('v1.lookups.occupations'))->assertForbidden();
    $this->postJson(route('v1.master-data.occupations.store'), ['name' => 'PNS'])->assertForbidden();

    $occupation = Occupation::create(['pekerjaan' => 'Pegawai Swasta', 'status' => ActiveFlag::Active]);

    Auth::signIn(User::factory()->create(), menus: [$consumerMenu]);
    $this->getJson(route('v1.lookups.occupations'))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.name', 'Pegawai Swasta');
    $this->getJson(route('v1.master-data.occupations.index'))->assertForbidden();
    $this->postJson(route('v1.master-data.occupations.store'), ['name' => 'Wiraswasta'])->assertForbidden();
    $this->putJson(route('v1.master-data.occupations.update', $occupation), ['name' => 'BUMN'])->assertForbidden();
    $this->patchJson(route('v1.master-data.occupations.status', $occupation), ['is_active' => false])->assertForbidden();
    $this->deleteJson(route('v1.master-data.occupations.destroy', $occupation))->assertForbidden();
})->with(['masterdata/pegawai/', 'masterdata/dokter/']);

it('menambah, membaca, mengubah, memfilter, dan mengarsipkan pekerjaan dengan audit SIMRS', function () {
    Auth::signIn($this->staff, menus: [Occupation::MENU_LINK]);

    $id = $this->postJson(route('v1.master-data.occupations.store'), ['name' => ' Pegawai Negeri '])
        ->assertCreated()
        ->assertJsonPath('data.name', 'Pegawai Negeri')
        ->assertJsonPath('data.is_active', true)
        ->json('data.id');

    $route = ['occupation' => $id];
    $this->assertDatabaseHas('ref_pekerjaan', [
        'id' => $id,
        'pekerjaan' => 'Pegawai Negeri',
        'status' => ActiveFlag::Active->value,
        'id_user' => $this->staff->id,
        'deleted_at' => DeletedMarker::ZERO,
    ]);

    $this->getJson(route('v1.master-data.occupations.show', $route))
        ->assertOk()
        ->assertJsonPath('data.name', 'Pegawai Negeri');

    $this->putJson(route('v1.master-data.occupations.update', $route), ['name' => 'PNS / ASN'])
        ->assertOk()
        ->assertJsonPath('data.name', 'PNS / ASN');

    $this->patchJson(route('v1.master-data.occupations.status', $route), ['is_active' => false])
        ->assertOk()
        ->assertJsonPath('data.is_active', false);

    $this->getJson(route('v1.master-data.occupations.index', ['is_active' => 'false', 'search' => 'ASN', 'per_page' => 5]))
        ->assertOk()
        ->assertJsonPath('meta.total', 1)
        ->assertJsonPath('data.0.id', $id);

    $this->getJson(route('v1.master-data.occupations.index', ['is_active' => 'true']))
        ->assertOk()
        ->assertJsonCount(0, 'data');

    $this->deleteJson(route('v1.master-data.occupations.destroy', $route))->assertNoContent();
    $this->getJson(route('v1.master-data.occupations.show', $route))->assertNotFound();
    $this->getJson(route('v1.master-data.occupations.index'))->assertOk()->assertJsonCount(0, 'data');
    $this->assertDatabaseHas('ref_pekerjaan', [
        'id' => $id,
        'status' => ActiveFlag::Inactive->value,
        'id_user' => $this->staff->id,
    ]);
    expect(DB::table('ref_pekerjaan')->where('id', $id)->value('deleted_at'))->not->toBe(DeletedMarker::ZERO);

    $nextId = $this->postJson(route('v1.master-data.occupations.store'), ['name' => 'PNS / ASN'])
        ->assertCreated()
        ->json('data.id');
    expect($nextId)->not->toBe($id);
});

it('memvalidasi batas kolom, karakter latin1, keunikan nama, dan opsi lookup aktif', function () {
    Auth::signIn($this->staff, menus: [Occupation::MENU_LINK]);

    $this->postJson(route('v1.master-data.occupations.store'), ['name' => ''])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('name');

    $this->postJson(route('v1.master-data.occupations.store'), ['name' => str_repeat('A', 51)])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('name');

    $this->postJson(route('v1.master-data.occupations.store'), ['name' => 'Karyawan 💼'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('name');

    $this->postJson(route('v1.master-data.occupations.store'), ['name' => 'Wiraswasta'])->assertCreated();
    $this->postJson(route('v1.master-data.occupations.store'), ['name' => 'wiraswasta'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('name');

    Occupation::create(['pekerjaan' => 'Nonaktif', 'status' => ActiveFlag::Inactive]);
    Occupation::create(['pekerjaan' => 'Terhapus', 'status' => ActiveFlag::Active])->delete();

    $this->getJson(route('v1.lookups.occupations'))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.name', 'Wiraswasta');

    $this->getJson(route('v1.lookups.occupations', ['search' => 'swasta']))
        ->assertOk()
        ->assertJsonCount(1, 'data');

    $this->getJson(route('v1.master-data.occupations.index', ['per_page' => 500]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('per_page');
});

it('menolak arsip jika pekerjaan masih dipakai pada data master_person_index aktif', function () {
    Auth::signIn($this->staff, menus: [Occupation::MENU_LINK]);
    $occupation = Occupation::create(['pekerjaan' => 'Petani', 'status' => ActiveFlag::Active]);

    if (! Schema::hasTable('master_person_index')) {
        Schema::create('master_person_index', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('id_pekerjaan')->nullable();
            $table->string('no_hp', 50)->default('0812');
            $table->dateTime('deleted_at')->nullable();
        });
    } elseif (! Schema::hasColumn('master_person_index', 'id_pekerjaan')) {
        Schema::table('master_person_index', function (Blueprint $table) {
            $table->integer('id_pekerjaan')->nullable();
        });
    }

    $personId = DB::table('master_person_index')->insertGetId([
        'id_pekerjaan' => $occupation->id,
        'no_hp' => '08123456789',
        'deleted_at' => null,
    ]);

    $this->deleteJson(route('v1.master-data.occupations.destroy', $occupation))
        ->assertUnprocessable()
        ->assertJsonPath('message', 'Pekerjaan masih digunakan pada data pasien, dokter, atau pegawai.');

    $this->assertDatabaseHas('ref_pekerjaan', [
        'id' => $occupation->id,
        'status' => ActiveFlag::Active->value,
        'deleted_at' => DeletedMarker::ZERO,
    ]);

    DB::table('master_person_index')->where('id', $personId)->update(['deleted_at' => now()->toDateTimeString()]);

    $this->deleteJson(route('v1.master-data.occupations.destroy', $occupation))->assertNoContent();
    $this->assertDatabaseHas('ref_pekerjaan', [
        'id' => $occupation->id,
        'status' => ActiveFlag::Inactive->value,
    ]);
});
