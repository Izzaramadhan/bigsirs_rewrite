<?php

use App\Enums\DeletedMarker;
use App\Enums\GuarantorType;
use App\Models\MasterData\District;
use App\Models\MasterData\Guarantor;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Support\Auth;

beforeEach(function () {
    $this->staff = User::factory()->create();
});

it('melindungi CRUD dan lookup jenis asuransi berdasarkan izin menu pemilik', function () {
    $this->getJson(route('v1.master-data.guarantors.index'))->assertUnauthorized();
    $this->getJson(route('v1.lookups.guarantors'))->assertUnauthorized();

    Auth::signIn($this->staff, menus: [District::MENU_LINK]);
    $this->getJson(route('v1.master-data.guarantors.index'))->assertForbidden();
    $this->getJson(route('v1.lookups.guarantors'))->assertForbidden();
    $this->postJson(route('v1.master-data.guarantors.store'), [])->assertForbidden();
});

it('menambah, membaca, mengubah, memfilter, dan mengarsipkan jenis asuransi dengan audit SIMRS', function () {
    Auth::signIn($this->staff, menus: [Guarantor::MENU_LINK]);

    $id = $this->postJson(route('v1.master-data.guarantors.store'), [
        'name' => ' JKN PBI ',
        'is_government' => true,
        'inacbg_id' => ' 3 ',
    ])
        ->assertCreated()
        ->assertJsonPath('data.name', 'JKN PBI')
        ->assertJsonPath('data.is_government', true)
        ->assertJsonPath('data.inacbg_id', '3')
        ->assertJsonPath('data.is_active', true)
        ->json('data.id');

    $route = ['guarantor' => $id];
    $this->assertDatabaseHas('ref_jenis_asuransi', [
        'id' => $id,
        'jenis_asuransi' => 'JKN PBI',
        'pemerintah' => 1,
        'id_inacbg' => '3',
        'status' => 1,
        'id_user' => $this->staff->id,
        'deleted_at' => DeletedMarker::ZERO,
    ]);

    $this->getJson(route('v1.master-data.guarantors.show', $route))
        ->assertOk()
        ->assertJsonPath('data.name', 'JKN PBI');

    $this->putJson(route('v1.master-data.guarantors.update', $route), [
        'name' => 'Asuransi Mandiri',
        'is_government' => false,
        'inacbg_id' => null,
        'code' => 'MANDIRI',
        'type' => GuarantorType::Private->value,
    ])
        ->assertOk()
        ->assertJsonPath('data.name', 'Asuransi Mandiri')
        ->assertJsonPath('data.is_government', false)
        ->assertJsonPath('data.inacbg_id', null)
        ->assertJsonPath('data.code', 'MANDIRI')
        ->assertJsonPath('data.type', 'PRIVATE');

    $this->assertDatabaseHas('ref_jenis_asuransi', [
        'id' => $id,
        'id_inacbg' => '',
        'kode' => 'MANDIRI',
        'type' => 'PRIVATE',
    ]);

    $this->patchJson(route('v1.master-data.guarantors.status', $route), ['is_active' => false])
        ->assertOk()
        ->assertJsonPath('data.is_active', false);

    $this->getJson(route('v1.master-data.guarantors.index', [
        'is_active' => 'false',
        'is_government' => 'false',
        'type' => 'PRIVATE',
        'search' => 'MANDIRI',
        'per_page' => 5,
    ]))
        ->assertOk()
        ->assertJsonPath('meta.total', 1)
        ->assertJsonPath('data.0.id', $id);

    $this->getJson(route('v1.master-data.guarantors.index', ['is_active' => 'true']))
        ->assertOk()
        ->assertJsonCount(0, 'data');

    $this->deleteJson(route('v1.master-data.guarantors.destroy', $route))->assertNoContent();
    $this->getJson(route('v1.master-data.guarantors.show', $route))->assertNotFound();
    $this->getJson(route('v1.master-data.guarantors.index'))->assertOk()->assertJsonCount(0, 'data');
    $this->assertDatabaseHas('ref_jenis_asuransi', [
        'id' => $id,
        'status' => 0,
        'id_user' => $this->staff->id,
    ]);
    expect(DB::table('ref_jenis_asuransi')->where('id', $id)->value('deleted_at'))->not->toBe(DeletedMarker::ZERO);

    $nextId = $this->postJson(route('v1.master-data.guarantors.store'), [
        'name' => 'Asuransi Mandiri',
        'is_government' => false,
        'inacbg_id' => null,
    ])
        ->assertCreated()
        ->json('data.id');
    expect($nextId)->not->toBe($id);
});

it('memvalidasi batas kolom, karakter latin1, keunikan nama dan kode, serta opsi lookup aktif', function () {
    Auth::signIn($this->staff, menus: [Guarantor::MENU_LINK]);

    $this->postJson(route('v1.master-data.guarantors.store'), [])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['name', 'is_government']);

    $this->postJson(route('v1.master-data.guarantors.store'), [
        'name' => str_repeat('A', 51),
        'is_government' => true,
        'inacbg_id' => str_repeat('1', 11),
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['name', 'inacbg_id']);

    $this->postJson(route('v1.master-data.guarantors.store'), [
        'name' => 'Asuransi 🏥',
        'is_government' => true,
        'inacbg_id' => '3',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('name');

    $this->postJson(route('v1.master-data.guarantors.store'), [
        'name' => 'BPJS Kesehatan',
        'is_government' => true,
        'inacbg_id' => '3',
        'code' => 'JKN',
    ])->assertCreated();

    $this->postJson(route('v1.master-data.guarantors.store'), [
        'name' => 'bpjs kesehatan',
        'is_government' => true,
        'inacbg_id' => '3',
        'code' => 'jkn',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['name', 'code']);

    Guarantor::create(['jenis_asuransi' => 'Nonaktif', 'pemerintah' => false, 'id_inacbg' => '', 'status' => 0]);
    Guarantor::create(['jenis_asuransi' => 'Terhapus', 'pemerintah' => false, 'id_inacbg' => '', 'status' => 1])->delete();

    $this->getJson(route('v1.lookups.guarantors'))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.name', 'BPJS Kesehatan')
        ->assertJsonPath('data.0.code', 'JKN');

    $this->getJson(route('v1.lookups.guarantors', ['search' => 'JKN']))
        ->assertOk()
        ->assertJsonCount(1, 'data');

    $this->getJson(route('v1.master-data.guarantors.index', ['per_page' => 500]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('per_page');
});

it('menolak arsip jika jenis asuransi masih dipakai pada ref_pasien atau trx_admisi', function () {
    Auth::signIn($this->staff, menus: [Guarantor::MENU_LINK]);
    $guarantor = Guarantor::create([
        'jenis_asuransi' => 'BPJS PBI',
        'pemerintah' => true,
        'id_inacbg' => '3',
        'status' => 1,
    ]);

    if (! Schema::hasTable('ref_pasien')) {
        Schema::create('ref_pasien', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('id_jenis_asuransi')->nullable();
            $table->dateTime('deleted_at')->nullable();
        });
    } elseif (! Schema::hasColumn('ref_pasien', 'id_jenis_asuransi')) {
        Schema::table('ref_pasien', function (Blueprint $table) {
            $table->integer('id_jenis_asuransi')->nullable();
        });
    }

    if (! Schema::hasTable('trx_admisi')) {
        Schema::create('trx_admisi', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('id_pasien')->default(1);
            $table->integer('id_jenis_asuransi')->nullable();
            $table->dateTime('deleted_at')->nullable();
        });
    } elseif (! Schema::hasColumn('trx_admisi', 'id_jenis_asuransi')) {
        Schema::table('trx_admisi', function (Blueprint $table) {
            $table->integer('id_jenis_asuransi')->nullable();
        });
    }

    $patientId = DB::table('ref_pasien')->insertGetId([
        'id_jenis_asuransi' => $guarantor->id,
        'deleted_at' => DeletedMarker::ZERO,
    ]);

    $this->deleteJson(route('v1.master-data.guarantors.destroy', $guarantor))
        ->assertUnprocessable()
        ->assertJsonPath('message', 'Jenis asuransi masih digunakan pada data pasien atau admisi.');

    DB::table('ref_pasien')->where('id', $patientId)->update(['deleted_at' => now()->toDateTimeString()]);

    $admissionId = DB::table('trx_admisi')->insertGetId([
        'id_pasien' => 1,
        'id_jenis_asuransi' => $guarantor->id,
        'deleted_at' => null,
    ]);

    $this->deleteJson(route('v1.master-data.guarantors.destroy', $guarantor))
        ->assertUnprocessable()
        ->assertJsonPath('message', 'Jenis asuransi masih digunakan pada data pasien atau admisi.');

    DB::table('trx_admisi')->where('id', $admissionId)->update(['deleted_at' => now()->toDateTimeString()]);

    $this->deleteJson(route('v1.master-data.guarantors.destroy', $guarantor))->assertNoContent();
    $this->assertDatabaseHas('ref_jenis_asuransi', ['id' => $guarantor->id, 'status' => 0]);
});

it('preserves existing inacbg_id when omitted on patch and clears it when explicitly blanked', function (): void {
    Auth::signIn($this->staff, menus: [Guarantor::MENU_LINK]);

    $createResponse = $this->postJson(route('v1.master-data.guarantors.store'), [
        'name' => 'Asuransi Uji Patch',
        'is_government' => true,
        'inacbg_id' => '03',
    ])->assertCreated()
        ->assertJsonPath('data.inacbg_id', '03');

    $guarantorId = $createResponse->json('data.id');

    $this->patchJson(route('v1.master-data.guarantors.update', $guarantorId), [
        'name' => 'Asuransi Uji Patch Diubah',
    ])->assertOk()
        ->assertJsonPath('data.name', 'Asuransi Uji Patch Diubah')
        ->assertJsonPath('data.is_government', true)
        ->assertJsonPath('data.inacbg_id', '03');

    $this->assertDatabaseHas('ref_jenis_asuransi', [
        'id' => $guarantorId,
        'jenis_asuransi' => 'Asuransi Uji Patch Diubah',
        'pemerintah' => 1,
        'id_inacbg' => '03',
    ]);

    $this->patchJson(route('v1.master-data.guarantors.update', $guarantorId), [
        'inacbg_id' => null,
    ])->assertOk()
        ->assertJsonPath('data.inacbg_id', null);

    $this->assertDatabaseHas('ref_jenis_asuransi', [
        'id' => $guarantorId,
        'id_inacbg' => '',
    ]);
});
