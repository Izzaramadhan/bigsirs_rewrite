<?php

use App\Models\MasterData\District;
use App\Models\MasterData\MedicineUnit;
use App\Models\User;
use App\Support\Editor;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Support\Auth;

beforeEach(function () {
    $this->staff = User::factory()->create();
});

it('mengatur izin CRUD Satuan Obat dan akses baca lookup bagi pemilik serta modul pemakai', function () {
    $this->getJson(route('v1.master-data.medicine-units.index'))->assertUnauthorized();
    $this->postJson(route('v1.master-data.medicine-units.store'), [])->assertUnauthorized();
    $this->getJson(route('v1.lookups.medicine-units'))->assertUnauthorized();

    Auth::signIn(User::factory()->create(), menus: [District::MENU_LINK]);
    $this->getJson(route('v1.master-data.medicine-units.index'))->assertForbidden();
    $this->postJson(route('v1.master-data.medicine-units.store'), [])->assertForbidden();
    $this->getJson(route('v1.lookups.medicine-units'))->assertForbidden();

    $unit = Editor::actAs($this->staff->id, fn (): MedicineUnit => MedicineUnit::create([
        'nama' => 'Tablet',
        'deskripsi' => 'Bentuk sediaan tablet',
        'status' => '1',
    ]));

    Auth::signIn($this->staff, menus: [MedicineUnit::MENU_LINK]);
    $this->getJson(route('v1.master-data.medicine-units.index'))->assertOk()->assertJsonCount(1, 'data');
    $this->getJson(route('v1.master-data.medicine-units.show', $unit))->assertOk();
    $this->getJson(route('v1.lookups.medicine-units'))->assertOk()->assertJsonCount(1, 'data');

    Auth::signIn(User::factory()->create(), menus: ['masterdata/obat/']);
    $this->getJson(route('v1.lookups.medicine-units'))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.name', 'Tablet')
        ->assertJsonPath('data.0.is_active', true);

    $this->getJson(route('v1.master-data.medicine-units.index'))->assertForbidden();
    $this->getJson(route('v1.master-data.medicine-units.show', $unit))->assertForbidden();
    $this->postJson(route('v1.master-data.medicine-units.store'), ['name' => 'Baru'])->assertForbidden();
    $this->putJson(route('v1.master-data.medicine-units.update', $unit), ['name' => 'Ubah'])->assertForbidden();
    $this->patchJson(route('v1.master-data.medicine-units.update', $unit), ['name' => 'Ubah'])->assertForbidden();
    $this->patchJson(route('v1.master-data.medicine-units.status', $unit), ['is_active' => false])->assertForbidden();
    $this->deleteJson(route('v1.master-data.medicine-units.destroy', $unit))->assertForbidden();
});

it('menambah, membaca, memperbarui penuh/parsial, memfilter, mengurutkan, dan mengubah status satuan obat', function () {
    Auth::signIn($this->staff, menus: [MedicineUnit::MENU_LINK]);

    $created = $this->postJson(route('v1.master-data.medicine-units.store'), [
        'name' => ' Tablet ',
        'description' => ' Sediaan tablet salut selaput ',
    ])
        ->assertCreated()
        ->assertJsonPath('data.name', 'Tablet')
        ->assertJsonPath('data.description', 'Sediaan tablet salut selaput')
        ->assertJsonPath('data.is_active', true)
        ->assertJsonPath('data.status', '1');

    $unitId = $created->json('data.id');

    $this->assertDatabaseHas('ref_satuan_obat', [
        'id' => $unitId,
        'nama' => 'Tablet',
        'deskripsi' => 'Sediaan tablet salut selaput',
        'status' => '1',
        'deleted_at' => null,
        'id_user' => $this->staff->id,
    ]);

    // Tambah minimal hanya nama + status Nonaktif
    $minimalId = $this->postJson(route('v1.master-data.medicine-units.store'), [
        'name' => 'Ampul Khusus',
        'is_active' => false,
    ])
        ->assertCreated()
        ->assertJsonPath('data.description', null)
        ->assertJsonPath('data.is_active', false)
        ->assertJsonPath('data.status', '0')
        ->json('data.id');

    // PATCH parsial tidak menghapus field lain
    $this->patchJson(route('v1.master-data.medicine-units.update', $unitId), [
        'name' => 'Tablet Salut',
    ])
        ->assertOk()
        ->assertJsonPath('data.name', 'Tablet Salut')
        ->assertJsonPath('data.description', 'Sediaan tablet salut selaput')
        ->assertJsonPath('data.is_active', true);

    // Toggle status via endpoint status
    $this->patchJson(route('v1.master-data.medicine-units.status', $unitId), ['is_active' => false])
        ->assertOk()
        ->assertJsonPath('data.is_active', false)
        ->assertJsonPath('data.status', '0');

    $this->patchJson(route('v1.master-data.medicine-units.status', $unitId), ['is_active' => true])
        ->assertOk()
        ->assertJsonPath('data.is_active', true);

    // Pencarian literal wildcard '%', filter status, dan sorting
    $percentId = $this->postJson(route('v1.master-data.medicine-units.store'), [
        'name' => 'Larutan 100%',
    ])->assertCreated()->json('data.id');

    $this->getJson(route('v1.master-data.medicine-units.index', [
        'search' => '100%',
    ]))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $percentId);

    $this->getJson(route('v1.master-data.medicine-units.index', [
        'is_active' => 'false',
    ]))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $minimalId);
});

it('memvalidasi batas kolom, keunikan nama, penggunaan ulang setelah arsip, dan opsi lookup berpaginasi', function () {
    Auth::signIn($this->staff, menus: [MedicineUnit::MENU_LINK]);

    $this->postJson(route('v1.master-data.medicine-units.store'), [
        'name' => str_repeat('S', 256),
        'description' => str_repeat('D', 1001),
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['name', 'description']);

    $first = $this->postJson(route('v1.master-data.medicine-units.store'), [
        'name' => 'Kapsul',
        'description' => 'Sediaan kapsul keras 💊',
    ])->assertCreated();
    $firstId = $first->json('data.id');

    $this->postJson(route('v1.master-data.medicine-units.store'), [
        'name' => 'kapsul',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['name']);

    // Update baris sendiri tanpa mengubah nama berhasil dan mengosongkan description via null
    $this->putJson(route('v1.master-data.medicine-units.update', $firstId), [
        'name' => 'Kapsul',
        'description' => null,
        'is_active' => true,
    ])
        ->assertOk()
        ->assertJsonPath('data.description', null);

    Editor::actAs($this->staff->id, fn (): MedicineUnit => MedicineUnit::create([
        'nama' => 'Botol',
        'status' => '1',
    ]));
    Editor::actAs($this->staff->id, fn (): MedicineUnit => MedicineUnit::create([
        'nama' => 'Sirup',
        'status' => '1',
    ]));
    $inactive = Editor::actAs($this->staff->id, fn (): MedicineUnit => MedicineUnit::create([
        'nama' => 'Satuan Nonaktif',
        'status' => '0',
    ]));

    $this->getJson(route('v1.lookups.medicine-units', ['per_page' => 2]))
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('meta.total', 3)
        ->assertJsonPath('meta.last_page', 2);

    $this->getJson(route('v1.lookups.medicine-units', ['is_active' => 'true', 'ids' => (string) $inactive->id]))
        ->assertOk()
        ->assertJsonCount(4, 'data')
        ->assertJsonFragment(['id' => $inactive->id, 'is_active' => false]);

    $this->getJson(route('v1.lookups.medicine-units', ['search' => 'Sir']))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.name', 'Sirup');

    // Setelah arsip, nama dapat dipakai ulang
    $this->deleteJson(route('v1.master-data.medicine-units.destroy', $firstId))->assertNoContent();
    $this->getJson(route('v1.master-data.medicine-units.show', $firstId))->assertNotFound();

    $this->postJson(route('v1.master-data.medicine-units.store'), [
        'name' => 'Kapsul',
    ])->assertCreated();
});

it('menjaga query daftar konstan dan menolak arsip jika satuan obat masih dipakai data obat', function () {
    Auth::signIn($this->staff, menus: [MedicineUnit::MENU_LINK]);

    for ($i = 1; $i <= 5; $i++) {
        Editor::actAs($this->staff->id, fn (): MedicineUnit => MedicineUnit::create([
            'nama' => sprintf('Satuan Obat %02d', $i),
            'status' => '1',
        ]));
    }

    $countQueries = function (int $perPage): int {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->getJson(route('v1.master-data.medicine-units.index', ['per_page' => $perPage]))->assertOk();
        $count = count(DB::getQueryLog());
        DB::disableQueryLog();

        return $count;
    };

    expect($countQueries(2))->toBe($countQueries(10));

    $unit = MedicineUnit::query()->firstOrFail();

    $createdMedicineTable = ! Schema::hasTable('ref_obat');
    if ($createdMedicineTable) {
        Schema::create('ref_obat', function (Blueprint $table): void {
            $table->integer('id', true);
            $table->integer('id_satuan_obat')->nullable();
            $table->string('nama')->nullable();
            $table->enum('status', ['0', '1'])->default('1');
            $table->dateTime('created_at')->useCurrent();
            $table->dateTime('updated_at')->nullable();
            $table->dateTime('deleted_at')->nullable();
        });
    }

    $createdOriTable = ! Schema::hasTable('ref_obat_ori');
    if ($createdOriTable) {
        Schema::create('ref_obat_ori', function (Blueprint $table): void {
            $table->integer('id', true);
            $table->integer('id_satuan_obat')->nullable();
            $table->string('nama')->nullable();
            $table->enum('status', ['0', '1'])->default('1');
            $table->dateTime('created_at')->useCurrent();
            $table->dateTime('updated_at')->nullable();
            $table->dateTime('deleted_at')->nullable();
        });
    }

    $now = now()->format('Y-m-d H:i:s');
    $medicineId = DB::table('ref_obat')->insertGetId([
        'id_satuan_obat' => $unit->id,
        'nama' => 'Amoxicillin 500mg',
        'status' => '1',
        'created_at' => $now,
        'updated_at' => $now,
        'deleted_at' => null,
    ]);
    $oriId = DB::table('ref_obat_ori')->insertGetId([
        'id_satuan_obat' => $unit->id,
        'nama' => 'Amoxicillin Ori',
        'status' => '1',
        'created_at' => $now,
        'updated_at' => $now,
        'deleted_at' => null,
    ]);

    try {
        $this->deleteJson(route('v1.master-data.medicine-units.destroy', $unit))
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Satuan obat masih digunakan oleh data obat. Gunakan data satuan lain atau arsipkan obat terkait terlebih dahulu.');

        DB::table('ref_obat')->where('id', $medicineId)->update(['status' => '0']);
        $this->deleteJson(route('v1.master-data.medicine-units.destroy', $unit))
            ->assertUnprocessable();

        DB::table('ref_obat')->where('id', $medicineId)->update(['deleted_at' => $now]);
        $this->deleteJson(route('v1.master-data.medicine-units.destroy', $unit))
            ->assertUnprocessable();

        DB::table('ref_obat_ori')->where('id', $oriId)->update(['deleted_at' => $now]);

        $this->deleteJson(route('v1.master-data.medicine-units.destroy', $unit))->assertNoContent();
        expect(MedicineUnit::query()->find($unit->id))->toBeNull()
            ->and(MedicineUnit::query()->withDeleted()->find($unit->id)?->status)->toBe('0');
    } finally {
        if ($createdMedicineTable) {
            Schema::dropIfExists('ref_obat');
        }
        if ($createdOriTable) {
            Schema::dropIfExists('ref_obat_ori');
        }
    }
});
