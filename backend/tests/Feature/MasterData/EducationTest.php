<?php

use App\Enums\ActiveFlag;
use App\Enums\DeletedMarker;
use App\Models\MasterData\District;
use App\Models\MasterData\Education;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Support\Auth;

beforeEach(function () {
    $this->staff = User::factory()->create();
});

it('mengatur izin CRUD Pendidikan dan akses baca lookup untuk pemilik serta pemakai', function (string $consumerMenu) {
    $this->getJson(route('v1.master-data.educations.index'))->assertUnauthorized();
    $this->getJson(route('v1.lookups.educations'))->assertUnauthorized();

    Auth::signIn(User::factory()->create(), menus: [District::MENU_LINK]);
    $this->getJson(route('v1.master-data.educations.index'))->assertForbidden();
    $this->getJson(route('v1.lookups.educations'))->assertForbidden();
    $this->postJson(route('v1.master-data.educations.store'), ['name' => 'S1'])->assertForbidden();

    $education = Education::create(['pendidikan' => 'D3 Keperawatan', 'status' => ActiveFlag::Active]);

    Auth::signIn(User::factory()->create(), menus: [$consumerMenu]);
    $this->getJson(route('v1.lookups.educations'))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.name', 'D3 Keperawatan');
    $this->getJson(route('v1.master-data.educations.index'))->assertForbidden();
    $this->postJson(route('v1.master-data.educations.store'), ['name' => 'S1'])->assertForbidden();
    $this->putJson(route('v1.master-data.educations.update', $education), ['name' => 'D4'])->assertForbidden();
    $this->patchJson(route('v1.master-data.educations.status', $education), ['is_active' => false])->assertForbidden();
    $this->deleteJson(route('v1.master-data.educations.destroy', $education))->assertForbidden();
})->with(['masterdata/pegawai/', 'masterdata/dokter/']);

it('menambah, membaca, mengubah, memfilter, dan mengarsipkan pendidikan dengan audit SIMRS', function () {
    Auth::signIn($this->staff, menus: [Education::MENU_LINK]);

    $id = $this->postJson(route('v1.master-data.educations.store'), ['name' => ' S1 Kedokteran '])
        ->assertCreated()
        ->assertJsonPath('data.name', 'S1 Kedokteran')
        ->assertJsonPath('data.is_active', true)
        ->json('data.id');

    $route = ['education' => $id];
    $this->assertDatabaseHas('ref_pendidikan', [
        'id' => $id,
        'pendidikan' => 'S1 Kedokteran',
        'status' => ActiveFlag::Active->value,
        'id_user' => $this->staff->id,
        'deleted_at' => DeletedMarker::ZERO,
    ]);

    $this->getJson(route('v1.master-data.educations.show', $route))
        ->assertOk()
        ->assertJsonPath('data.name', 'S1 Kedokteran');

    $this->putJson(route('v1.master-data.educations.update', $route), ['name' => 'S1 Kedokteran Umum'])
        ->assertOk()
        ->assertJsonPath('data.name', 'S1 Kedokteran Umum');

    $this->patchJson(route('v1.master-data.educations.status', $route), ['is_active' => false])
        ->assertOk()
        ->assertJsonPath('data.is_active', false);

    $this->getJson(route('v1.master-data.educations.index', ['is_active' => 'false', 'search' => 'Umum', 'per_page' => 5]))
        ->assertOk()
        ->assertJsonPath('meta.total', 1)
        ->assertJsonPath('data.0.id', $id);

    $this->getJson(route('v1.master-data.educations.index', ['is_active' => 'true']))
        ->assertOk()
        ->assertJsonCount(0, 'data');

    $this->deleteJson(route('v1.master-data.educations.destroy', $route))->assertNoContent();
    $this->getJson(route('v1.master-data.educations.show', $route))->assertNotFound();
    $this->getJson(route('v1.master-data.educations.index'))->assertOk()->assertJsonCount(0, 'data');
    $this->assertDatabaseHas('ref_pendidikan', [
        'id' => $id,
        'status' => ActiveFlag::Inactive->value,
        'id_user' => $this->staff->id,
    ]);
    expect(DB::table('ref_pendidikan')->where('id', $id)->value('deleted_at'))->not->toBe(DeletedMarker::ZERO);

    $nextId = $this->postJson(route('v1.master-data.educations.store'), ['name' => 'S1 Kedokteran Umum'])
        ->assertCreated()
        ->json('data.id');
    expect($nextId)->not->toBe($id);
});

it('memvalidasi batas kolom, karakter latin1, keunikan nama, dan opsi lookup aktif', function () {
    Auth::signIn($this->staff, menus: [Education::MENU_LINK]);

    $this->postJson(route('v1.master-data.educations.store'), ['name' => ''])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('name');

    $this->postJson(route('v1.master-data.educations.store'), ['name' => str_repeat('A', 51)])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('name');

    $this->postJson(route('v1.master-data.educations.store'), ['name' => 'S1 🎓'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('name');

    $this->postJson(route('v1.master-data.educations.store'), ['name' => 'SMA / SMK'])->assertCreated();
    $this->postJson(route('v1.master-data.educations.store'), ['name' => 'sma / smk'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('name');

    Education::create(['pendidikan' => 'Nonaktif', 'status' => ActiveFlag::Inactive]);
    Education::create(['pendidikan' => 'Terhapus', 'status' => ActiveFlag::Active])->delete();

    $this->getJson(route('v1.lookups.educations'))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.name', 'SMA / SMK');

    $this->getJson(route('v1.lookups.educations', ['search' => 'SMK']))
        ->assertOk()
        ->assertJsonCount(1, 'data');

    $this->getJson(route('v1.master-data.educations.index', ['per_page' => 500]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('per_page');
});

it('menolak arsip jika pendidikan masih dipakai pada data master_person_index aktif', function () {
    Auth::signIn($this->staff, menus: [Education::MENU_LINK]);
    $education = Education::create(['pendidikan' => 'D4 Kebidanan', 'status' => ActiveFlag::Active]);

    if (! Schema::hasTable('master_person_index')) {
        Schema::create('master_person_index', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('id_pendidikan')->nullable();
            $table->string('no_hp', 50)->default('0812');
            $table->dateTime('deleted_at')->nullable();
        });
    } elseif (! Schema::hasColumn('master_person_index', 'id_pendidikan')) {
        Schema::table('master_person_index', function (Blueprint $table) {
            $table->integer('id_pendidikan')->nullable();
        });
    }

    $personId = DB::table('master_person_index')->insertGetId([
        'id_pendidikan' => $education->id,
        'no_hp' => '08123456789',
        'deleted_at' => null,
    ]);

    $this->deleteJson(route('v1.master-data.educations.destroy', $education))
        ->assertUnprocessable()
        ->assertJsonPath('message', 'Pendidikan masih digunakan pada data pasien, dokter, atau pegawai.');

    $this->assertDatabaseHas('ref_pendidikan', [
        'id' => $education->id,
        'status' => ActiveFlag::Active->value,
        'deleted_at' => DeletedMarker::ZERO,
    ]);

    DB::table('master_person_index')->where('id', $personId)->update(['deleted_at' => now()->toDateTimeString()]);

    $this->deleteJson(route('v1.master-data.educations.destroy', $education))->assertNoContent();
    $this->assertDatabaseHas('ref_pendidikan', [
        'id' => $education->id,
        'status' => ActiveFlag::Inactive->value,
    ]);
});
