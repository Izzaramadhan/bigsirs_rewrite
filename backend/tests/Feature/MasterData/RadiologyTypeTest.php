<?php

use App\Enums\DeletedMarker;
use App\Models\MasterData\District;
use App\Models\MasterData\RadiologyType;
use App\Models\User;
use App\Support\Editor;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Support\Auth;

beforeEach(function () {
    $this->staff = User::factory()->create();
});

it('mengatur izin CRUD Tipe Rad dan akses baca lookup bagi pemilik serta modul pemakai', function () {
    $this->getJson(route('v1.master-data.radiology-types.index'))->assertUnauthorized();
    $this->postJson(route('v1.master-data.radiology-types.store'), [])->assertUnauthorized();
    $this->getJson(route('v1.lookups.radiology-types'))->assertUnauthorized();

    Auth::signIn(User::factory()->create(), menus: [District::MENU_LINK]);
    $this->getJson(route('v1.master-data.radiology-types.index'))->assertForbidden();
    $this->postJson(route('v1.master-data.radiology-types.store'), [])->assertForbidden();
    $this->getJson(route('v1.lookups.radiology-types'))->assertForbidden();

    $type = Editor::actAs($this->staff->id, fn (): RadiologyType => RadiologyType::create([
        'nama' => 'Foto Polos',
        'deskripsi' => 'Pemeriksaan radiografi polos',
        'status' => 1,
    ]));

    Auth::signIn($this->staff, menus: [RadiologyType::MENU_LINK]);
    $this->getJson(route('v1.master-data.radiology-types.index'))->assertOk()->assertJsonCount(1, 'data');
    $this->getJson(route('v1.master-data.radiology-types.show', $type))->assertOk();
    $this->getJson(route('v1.lookups.radiology-types'))->assertOk()->assertJsonCount(1, 'data');

    Auth::signIn(User::factory()->create(), menus: ['masterdata/grup_rad/']);
    $this->getJson(route('v1.lookups.radiology-types'))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.name', 'Foto Polos')
        ->assertJsonPath('data.0.is_active', true);

    $this->getJson(route('v1.master-data.radiology-types.index'))->assertForbidden();
    $this->getJson(route('v1.master-data.radiology-types.show', $type))->assertForbidden();
    $this->postJson(route('v1.master-data.radiology-types.store'), ['name' => 'Baru'])->assertForbidden();
    $this->putJson(route('v1.master-data.radiology-types.update', $type), ['name' => 'Ubah'])->assertForbidden();
    $this->patchJson(route('v1.master-data.radiology-types.update', $type), ['name' => 'Ubah'])->assertForbidden();
    $this->patchJson(route('v1.master-data.radiology-types.status', $type), ['is_active' => false])->assertForbidden();
    $this->deleteJson(route('v1.master-data.radiology-types.destroy', $type))->assertForbidden();
});

it('menambah, membaca, memperbarui penuh/parsial, memfilter, mengurutkan, dan mengubah status tipe rad dengan penanda tanggal nol', function () {
    Auth::signIn($this->staff, menus: [RadiologyType::MENU_LINK]);

    $created = $this->postJson(route('v1.master-data.radiology-types.store'), [
        'name' => ' Foto Polos ',
        'description' => ' Pemeriksaan rontgen tanpa kontras ',
    ])
        ->assertCreated()
        ->assertJsonPath('data.name', 'Foto Polos')
        ->assertJsonPath('data.description', 'Pemeriksaan rontgen tanpa kontras')
        ->assertJsonPath('data.is_active', true)
        ->assertJsonPath('data.status', 1);

    $typeId = $created->json('data.id');

    $this->assertDatabaseHas('ref_tipe_rad', [
        'id' => $typeId,
        'nama' => 'Foto Polos',
        'deskripsi' => 'Pemeriksaan rontgen tanpa kontras',
        'status' => 1,
        'deleted_at' => DeletedMarker::ZERO,
        'id_user' => $this->staff->id,
    ]);

    // Tambah minimal hanya nama + status Nonaktif
    $minimalId = $this->postJson(route('v1.master-data.radiology-types.store'), [
        'name' => 'Kontras Khusus',
        'is_active' => false,
    ])
        ->assertCreated()
        ->assertJsonPath('data.description', null)
        ->assertJsonPath('data.is_active', false)
        ->assertJsonPath('data.status', 0)
        ->json('data.id');

    // PATCH parsial tidak menghapus field lain
    $this->patchJson(route('v1.master-data.radiology-types.update', $typeId), [
        'name' => 'Foto Polos Digital',
    ])
        ->assertOk()
        ->assertJsonPath('data.name', 'Foto Polos Digital')
        ->assertJsonPath('data.description', 'Pemeriksaan rontgen tanpa kontras')
        ->assertJsonPath('data.is_active', true);

    // Toggle status via endpoint status
    $this->patchJson(route('v1.master-data.radiology-types.status', $typeId), ['is_active' => false])
        ->assertOk()
        ->assertJsonPath('data.is_active', false)
        ->assertJsonPath('data.status', 0);

    $this->patchJson(route('v1.master-data.radiology-types.status', $typeId), ['is_active' => true])
        ->assertOk()
        ->assertJsonPath('data.is_active', true);

    // Pencarian literal wildcard '%' & sorting
    $percentId = $this->postJson(route('v1.master-data.radiology-types.store'), [
        'name' => '100% Khusus',
    ])->assertCreated()->json('data.id');

    $this->getJson(route('v1.master-data.radiology-types.index', [
        'search' => '100%',
    ]))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $percentId);

    $this->getJson(route('v1.master-data.radiology-types.index', [
        'is_active' => 'false',
    ]))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $minimalId);
});

it('memvalidasi batas kolom varchar(255), karakter latin1, keunikan nama, dan opsi lookup berpaginasi', function () {
    Auth::signIn($this->staff, menus: [RadiologyType::MENU_LINK]);

    $this->postJson(route('v1.master-data.radiology-types.store'), [
        'name' => str_repeat('T', 256),
        'description' => str_repeat('D', 256),
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['name', 'description']);

    // Karakter non-latin1 (emoji) ditolak cleanly dengan 422 sebelum menyentuh MySQL latin1
    $this->postJson(route('v1.master-data.radiology-types.store'), [
        'name' => 'Tipe Emoji 🩻',
        'description' => 'Deskripsi ✅',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['name', 'description']);

    $first = $this->postJson(route('v1.master-data.radiology-types.store'), [
        'name' => 'Intervensi',
        'description' => 'Tindakan intervensi',
    ])->assertCreated();
    $firstId = $first->json('data.id');

    $this->postJson(route('v1.master-data.radiology-types.store'), [
        'name' => 'intervensi',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['name']);

    // Update baris sendiri tanpa mengubah nama berhasil dan mengosongkan description via null
    $this->putJson(route('v1.master-data.radiology-types.update', $firstId), [
        'name' => 'Intervensi',
        'description' => null,
        'is_active' => true,
    ])
        ->assertOk()
        ->assertJsonPath('data.description', null);

    Editor::actAs($this->staff->id, fn (): RadiologyType => RadiologyType::create([
        'nama' => 'Fluoroscopi',
        'status' => 1,
    ]));
    Editor::actAs($this->staff->id, fn (): RadiologyType => RadiologyType::create([
        'nama' => 'Angiografi',
        'status' => 1,
    ]));
    $inactive = Editor::actAs($this->staff->id, fn (): RadiologyType => RadiologyType::create([
        'nama' => 'Tipe Nonaktif',
        'status' => 0,
    ]));

    $this->getJson(route('v1.lookups.radiology-types', ['per_page' => 2]))
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('meta.total', 3)
        ->assertJsonPath('meta.last_page', 2);

    $this->getJson(route('v1.lookups.radiology-types', ['is_active' => 'true', 'ids' => (string) $inactive->id]))
        ->assertOk()
        ->assertJsonCount(4, 'data')
        ->assertJsonFragment(['id' => $inactive->id, 'is_active' => false]);

    $this->getJson(route('v1.lookups.radiology-types', ['search' => 'Angio']))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.name', 'Angiografi');

    // Setelah arsip, nama dapat dipakai ulang
    $this->deleteJson(route('v1.master-data.radiology-types.destroy', $firstId))->assertNoContent();
    $this->getJson(route('v1.master-data.radiology-types.show', $firstId))->assertNotFound();

    $this->postJson(route('v1.master-data.radiology-types.store'), [
        'name' => 'Intervensi',
    ])->assertCreated();
});

it('menolak arsip tipe rad jika masih dipakai grup rad, menjaga query daftar konstan, dan membolehkan arsip setelah referensi terarsip', function () {
    Auth::signIn($this->staff, menus: [RadiologyType::MENU_LINK]);

    for ($i = 1; $i <= 5; $i++) {
        Editor::actAs($this->staff->id, fn (): RadiologyType => RadiologyType::create([
            'nama' => sprintf('Tipe Rad %02d', $i),
            'status' => 1,
        ]));
    }

    $countQueries = function (int $perPage): int {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->getJson(route('v1.master-data.radiology-types.index', ['per_page' => $perPage]))->assertOk();
        $count = count(DB::getQueryLog());
        DB::disableQueryLog();

        return $count;
    };

    expect($countQueries(2))->toBe($countQueries(10));

    $type = RadiologyType::query()->firstOrFail();

    $createdGroupTable = ! Schema::hasTable('ref_grup_rad');
    if ($createdGroupTable) {
        Schema::create('ref_grup_rad', function (Blueprint $table): void {
            $table->integer('id', true);
            $table->integer('id_tipe_rad')->nullable();
            $table->string('nama')->nullable();
            $table->integer('status')->default(1);
            $table->dateTime('created_at')->useCurrent();
            $table->dateTime('updated_at')->nullable();
            $table->dateTime('deleted_at')->nullable();
        });
    }

    $now = now()->format('Y-m-d H:i:s');
    $groupId = DB::table('ref_grup_rad')->insertGetId([
        'id_tipe_rad' => $type->id,
        'nama' => 'Rontgen Thorax Standar',
        'status' => 1,
        'created_at' => $now,
        'updated_at' => $now,
        'deleted_at' => null,
    ]);

    try {
        $this->deleteJson(route('v1.master-data.radiology-types.destroy', $type))
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Tipe radiologi masih digunakan oleh grup radiologi. Gunakan fitur nonaktifkan status.');

        DB::table('ref_grup_rad')->where('id', $groupId)->update(['status' => 0]);
        $this->deleteJson(route('v1.master-data.radiology-types.destroy', $type))
            ->assertUnprocessable();

        DB::table('ref_grup_rad')->where('id', $groupId)->update(['deleted_at' => $now]);

        $this->deleteJson(route('v1.master-data.radiology-types.destroy', $type))->assertNoContent();
        expect(RadiologyType::query()->find($type->id))->toBeNull()
            ->and(RadiologyType::query()->withDeleted()->find($type->id)?->status)->toBe(0);
    } finally {
        if ($createdGroupTable) {
            Schema::dropIfExists('ref_grup_rad');
        }
    }
});
