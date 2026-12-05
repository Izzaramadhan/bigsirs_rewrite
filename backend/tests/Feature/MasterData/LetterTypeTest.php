<?php

use App\Enums\ActiveFlag;
use App\Models\MasterData\District;
use App\Models\MasterData\LetterType;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\Support\Auth;

beforeEach(function () {
    $this->staff = User::factory()->create();
});

it('melindungi CRUD dan lookup surat-surat berdasarkan izin menu pemilik', function () {
    $this->getJson(route('v1.master-data.letter-types.index'))->assertUnauthorized();
    $this->getJson(route('v1.lookups.letter-types'))->assertUnauthorized();

    Auth::signIn($this->staff, menus: [District::MENU_LINK]);
    $this->getJson(route('v1.master-data.letter-types.index'))->assertForbidden();
    $this->getJson(route('v1.lookups.letter-types'))->assertForbidden();
    $this->postJson(route('v1.master-data.letter-types.store'), ['name' => 'Surat Sehat'])->assertForbidden();

    $letterType = LetterType::create([
        'nama' => 'Surat Sehat',
        'deskripsi' => 'Keterangan sehat',
        'resource' => 'surat_sehat.php',
        'status' => ActiveFlag::Active,
    ]);
    $this->putJson(route('v1.master-data.letter-types.update', $letterType), ['name' => 'Surat Sehat 2'])->assertForbidden();
    $this->patchJson(route('v1.master-data.letter-types.status', $letterType), ['is_active' => false])->assertForbidden();
    $this->deleteJson(route('v1.master-data.letter-types.destroy', $letterType))->assertForbidden();
});

it('menambah, membaca, mengubah, memfilter, dan mengarsipkan surat-surat dengan audit SIMRS', function () {
    Auth::signIn($this->staff, menus: [LetterType::MENU_LINK]);

    $id = $this->postJson(route('v1.master-data.letter-types.store'), [
        'name' => ' Surat Sehat ',
        'description' => ' Surat dokter untuk keperluan tertentu ',
        'legacy_resource' => ' surat_sehat.php ',
    ])
        ->assertCreated()
        ->assertJsonPath('data.name', 'Surat Sehat')
        ->assertJsonPath('data.description', 'Surat dokter untuk keperluan tertentu')
        ->assertJsonPath('data.legacy_resource', 'surat_sehat.php')
        ->assertJsonPath('data.is_active', true)
        ->json('data.id');

    $route = ['letter_type' => $id];
    $this->assertDatabaseHas('ref_jenis_surat', [
        'id' => $id,
        'nama' => 'Surat Sehat',
        'deskripsi' => 'Surat dokter untuk keperluan tertentu',
        'resource' => 'surat_sehat.php',
        'status' => ActiveFlag::Active->value,
        'id_user' => $this->staff->id,
        'deleted_at' => null,
    ]);

    $this->getJson(route('v1.master-data.letter-types.show', $route))
        ->assertOk()
        ->assertJsonPath('data.name', 'Surat Sehat')
        ->assertJsonPath('data.legacy_resource', 'surat_sehat.php');

    $this->putJson(route('v1.master-data.letter-types.update', $route), [
        'name' => 'Surat Keterangan Sehat',
        'description' => null,
        'legacy_resource' => '',
    ])
        ->assertOk()
        ->assertJsonPath('data.name', 'Surat Keterangan Sehat')
        ->assertJsonPath('data.description', null)
        ->assertJsonPath('data.legacy_resource', null);

    $this->patchJson(route('v1.master-data.letter-types.status', $route), ['is_active' => false])
        ->assertOk()
        ->assertJsonPath('data.is_active', false);

    $this->getJson(route('v1.master-data.letter-types.index', [
        'is_active' => 'false',
        'search' => 'Keterangan',
        'per_page' => 5,
    ]))
        ->assertOk()
        ->assertJsonPath('meta.total', 1)
        ->assertJsonPath('data.0.id', $id);

    $this->getJson(route('v1.master-data.letter-types.index', ['is_active' => 'true']))
        ->assertOk()
        ->assertJsonCount(0, 'data');

    $this->deleteJson(route('v1.master-data.letter-types.destroy', $route))->assertNoContent();
    $this->getJson(route('v1.master-data.letter-types.show', $route))->assertNotFound();
    $this->getJson(route('v1.master-data.letter-types.index'))->assertOk()->assertJsonCount(0, 'data');
    $this->assertDatabaseHas('ref_jenis_surat', [
        'id' => $id,
        'status' => ActiveFlag::Inactive->value,
        'id_user' => $this->staff->id,
    ]);
    expect(DB::table('ref_jenis_surat')->where('id', $id)->value('deleted_at'))->not->toBeNull();

    // Baris yang sudah diarsipkan boleh dibuat ulang dengan nama sama.
    $nextId = $this->postJson(route('v1.master-data.letter-types.store'), ['name' => 'Surat Keterangan Sehat'])
        ->assertCreated()
        ->json('data.id');
    expect($nextId)->not->toBe($id);
});

it('memvalidasi batas kolom, karakter latin1, keunikan nama, paginasi konstan, dan lookup aktif', function () {
    Auth::signIn($this->staff, menus: [LetterType::MENU_LINK]);

    $this->postJson(route('v1.master-data.letter-types.store'), ['name' => ''])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('name');

    $this->postJson(route('v1.master-data.letter-types.store'), [
        'name' => str_repeat('A', 51),
        'description' => str_repeat('B', 256),
        'legacy_resource' => str_repeat('C', 256),
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['name', 'description', 'legacy_resource']);

    $this->postJson(route('v1.master-data.letter-types.store'), [
        'name' => 'Surat 📄',
        'description' => 'Catatan 📝',
        'legacy_resource' => 'surat_📄.php',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['name', 'description', 'legacy_resource']);

    $this->postJson(route('v1.master-data.letter-types.store'), [
        'name' => 'Surat Sakit',
        'description' => 'Keterangan sakit',
        'legacy_resource' => 'surat_sakit.php',
    ])->assertCreated();

    $this->postJson(route('v1.master-data.letter-types.store'), ['name' => 'surat sakit'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('name');

    LetterType::create(['nama' => 'Surat Nonaktif', 'deskripsi' => 'Nonaktif', 'status' => ActiveFlag::Inactive]);
    LetterType::create(['nama' => 'Surat Terhapus', 'deskripsi' => 'Arsip', 'status' => ActiveFlag::Active])->delete();

    DB::flushQueryLog();
    DB::enableQueryLog();
    $this->getJson(route('v1.master-data.letter-types.index', ['sort' => 'name', 'direction' => 'asc']))
        ->assertOk()
        ->assertJsonCount(2, 'data');
    expect(count(DB::getQueryLog()))->toBeLessThanOrEqual(8);
    DB::disableQueryLog();

    $this->getJson(route('v1.lookups.letter-types'))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.name', 'Surat Sakit');

    $this->getJson(route('v1.lookups.letter-types', ['search' => 'sakit']))
        ->assertOk()
        ->assertJsonCount(1, 'data');

    $this->getJson(route('v1.master-data.letter-types.index', ['per_page' => 500]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('per_page');
});
