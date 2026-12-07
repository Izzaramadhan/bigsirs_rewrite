<?php

use App\Models\MasterData\District;
use App\Models\MasterData\MedicineCategory;
use App\Models\User;
use App\Support\Editor;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Support\Auth;

beforeEach(function () {
    $this->staff = User::factory()->create();
});

it('mengatur izin CRUD Kategori Obat dan akses baca lookup bagi pemilik serta modul pemakai', function () {
    $this->getJson(route('v1.master-data.medicine-categories.index'))->assertUnauthorized();
    $this->postJson(route('v1.master-data.medicine-categories.store'), [])->assertUnauthorized();
    $this->getJson(route('v1.lookups.medicine-categories'))->assertUnauthorized();

    Auth::signIn(User::factory()->create(), menus: [District::MENU_LINK]);
    $this->getJson(route('v1.master-data.medicine-categories.index'))->assertForbidden();
    $this->postJson(route('v1.master-data.medicine-categories.store'), [])->assertForbidden();
    $this->getJson(route('v1.lookups.medicine-categories'))->assertForbidden();

    $category = Editor::actAs($this->staff->id, fn (): MedicineCategory => MedicineCategory::create([
        'nama' => 'Analgesik',
        'deskripsi' => 'Obat pereda nyeri',
        'status' => '1',
    ]));

    Auth::signIn($this->staff, menus: [MedicineCategory::MENU_LINK]);
    $this->getJson(route('v1.master-data.medicine-categories.index'))->assertOk()->assertJsonCount(1, 'data');
    $this->getJson(route('v1.master-data.medicine-categories.show', $category))->assertOk();
    $this->getJson(route('v1.lookups.medicine-categories'))->assertOk()->assertJsonCount(1, 'data');

    Auth::signIn(User::factory()->create(), menus: ['masterdata/obat/']);
    $this->getJson(route('v1.lookups.medicine-categories'))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.name', 'Analgesik')
        ->assertJsonPath('data.0.is_active', true);

    $this->getJson(route('v1.master-data.medicine-categories.index'))->assertForbidden();
    $this->getJson(route('v1.master-data.medicine-categories.show', $category))->assertForbidden();
    $this->postJson(route('v1.master-data.medicine-categories.store'), ['name' => 'Baru'])->assertForbidden();
    $this->putJson(route('v1.master-data.medicine-categories.update', $category), ['name' => 'Ubah'])->assertForbidden();
    $this->patchJson(route('v1.master-data.medicine-categories.update', $category), ['name' => 'Ubah'])->assertForbidden();
    $this->patchJson(route('v1.master-data.medicine-categories.status', $category), ['is_active' => false])->assertForbidden();
    $this->deleteJson(route('v1.master-data.medicine-categories.destroy', $category))->assertForbidden();
});

it('menambah, membaca, memperbarui penuh/parsial, memfilter, mengurutkan, dan mengubah status kategori obat', function () {
    Auth::signIn($this->staff, menus: [MedicineCategory::MENU_LINK]);

    $created = $this->postJson(route('v1.master-data.medicine-categories.store'), [
        'name' => ' Analgesik ',
        'description' => ' Obat pereda nyeri & demam ',
    ])
        ->assertCreated()
        ->assertJsonPath('data.name', 'Analgesik')
        ->assertJsonPath('data.description', 'Obat pereda nyeri & demam')
        ->assertJsonPath('data.is_active', true)
        ->assertJsonPath('data.status', '1');

    $categoryId = $created->json('data.id');

    $this->assertDatabaseHas('ref_kategori_obat', [
        'id' => $categoryId,
        'nama' => 'Analgesik',
        'deskripsi' => 'Obat pereda nyeri & demam',
        'status' => '1',
        'deleted_at' => null,
        'id_user' => $this->staff->id,
    ]);

    // Tambah minimal hanya nama + status Nonaktif
    $minimalId = $this->postJson(route('v1.master-data.medicine-categories.store'), [
        'name' => 'Antasida Khusus',
        'is_active' => false,
    ])
        ->assertCreated()
        ->assertJsonPath('data.description', null)
        ->assertJsonPath('data.is_active', false)
        ->assertJsonPath('data.status', '0')
        ->json('data.id');

    // PATCH parsial tidak menghapus field lain
    $this->patchJson(route('v1.master-data.medicine-categories.update', $categoryId), [
        'name' => 'Analgesik Forte',
    ])
        ->assertOk()
        ->assertJsonPath('data.name', 'Analgesik Forte')
        ->assertJsonPath('data.description', 'Obat pereda nyeri & demam')
        ->assertJsonPath('data.is_active', true);

    // Toggle status via endpoint status
    $this->patchJson(route('v1.master-data.medicine-categories.status', $categoryId), ['is_active' => false])
        ->assertOk()
        ->assertJsonPath('data.is_active', false)
        ->assertJsonPath('data.status', '0');

    $this->patchJson(route('v1.master-data.medicine-categories.status', $categoryId), ['is_active' => true])
        ->assertOk()
        ->assertJsonPath('data.is_active', true);

    // Pencarian literal wildcard '%', filter status, dan sorting
    $percentId = $this->postJson(route('v1.master-data.medicine-categories.store'), [
        'name' => '100% Herbal',
    ])->assertCreated()->json('data.id');

    $this->getJson(route('v1.master-data.medicine-categories.index', [
        'search' => '100%',
    ]))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $percentId);

    $this->getJson(route('v1.master-data.medicine-categories.index', [
        'is_active' => 'false',
    ]))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $minimalId);
});

it('memvalidasi batas kolom, keunikan nama, penggunaan ulang setelah arsip, dan opsi lookup berpaginasi', function () {
    Auth::signIn($this->staff, menus: [MedicineCategory::MENU_LINK]);

    $this->postJson(route('v1.master-data.medicine-categories.store'), [
        'name' => str_repeat('K', 256),
        'description' => str_repeat('D', 1001),
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['name', 'description']);

    $first = $this->postJson(route('v1.master-data.medicine-categories.store'), [
        'name' => 'Antibiotik',
        'description' => 'Obat infeksi 💊',
    ])->assertCreated();
    $firstId = $first->json('data.id');

    $this->postJson(route('v1.master-data.medicine-categories.store'), [
        'name' => 'antibiotik',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['name']);

    // Update baris sendiri tanpa mengubah nama berhasil dan mengosongkan description via null
    $this->putJson(route('v1.master-data.medicine-categories.update', $firstId), [
        'name' => 'Antibiotik',
        'description' => null,
        'is_active' => true,
    ])
        ->assertOk()
        ->assertJsonPath('data.description', null);

    Editor::actAs($this->staff->id, fn (): MedicineCategory => MedicineCategory::create([
        'nama' => 'Vitamin',
        'status' => '1',
    ]));
    Editor::actAs($this->staff->id, fn (): MedicineCategory => MedicineCategory::create([
        'nama' => 'Antivirus',
        'status' => '1',
    ]));
    $inactive = Editor::actAs($this->staff->id, fn (): MedicineCategory => MedicineCategory::create([
        'nama' => 'Kategori Nonaktif',
        'status' => '0',
    ]));

    $this->getJson(route('v1.lookups.medicine-categories', ['per_page' => 2]))
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('meta.total', 3)
        ->assertJsonPath('meta.last_page', 2);

    $this->getJson(route('v1.lookups.medicine-categories', ['is_active' => 'true', 'ids' => (string) $inactive->id]))
        ->assertOk()
        ->assertJsonCount(4, 'data')
        ->assertJsonFragment(['id' => $inactive->id, 'is_active' => false]);

    $this->getJson(route('v1.lookups.medicine-categories', ['search' => 'Antivi']))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.name', 'Antivirus');

    // Setelah arsip, nama dapat dipakai ulang
    $this->deleteJson(route('v1.master-data.medicine-categories.destroy', $firstId))->assertNoContent();
    $this->getJson(route('v1.master-data.medicine-categories.show', $firstId))->assertNotFound();

    $this->postJson(route('v1.master-data.medicine-categories.store'), [
        'name' => 'Antibiotik',
    ])->assertCreated();
});

it('menjaga query daftar konstan dan menolak arsip jika kategori obat masih dipakai data obat', function () {
    Auth::signIn($this->staff, menus: [MedicineCategory::MENU_LINK]);

    for ($i = 1; $i <= 5; $i++) {
        Editor::actAs($this->staff->id, fn (): MedicineCategory => MedicineCategory::create([
            'nama' => sprintf('Kategori Obat %02d', $i),
            'status' => '1',
        ]));
    }

    $countQueries = function (int $perPage): int {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->getJson(route('v1.master-data.medicine-categories.index', ['per_page' => $perPage]))->assertOk();
        $count = count(DB::getQueryLog());
        DB::disableQueryLog();

        return $count;
    };

    expect($countQueries(2))->toBe($countQueries(10));

    $category = MedicineCategory::query()->firstOrFail();

    $createdMedicineTable = ! Schema::hasTable('ref_obat');
    if ($createdMedicineTable) {
        Schema::create('ref_obat', function (Blueprint $table): void {
            $table->integer('id', true);
            $table->integer('id_kategori_obat')->nullable();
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
            $table->integer('id_kategori_obat')->nullable();
            $table->string('nama')->nullable();
            $table->enum('status', ['0', '1'])->default('1');
            $table->dateTime('created_at')->useCurrent();
            $table->dateTime('updated_at')->nullable();
            $table->dateTime('deleted_at')->nullable();
        });
    }

    $now = now()->format('Y-m-d H:i:s');
    $medicineId = DB::table('ref_obat')->insertGetId([
        'id_kategori_obat' => $category->id,
        'nama' => 'Paracetamol 500mg',
        'status' => '1',
        'created_at' => $now,
        'updated_at' => $now,
        'deleted_at' => null,
    ]);
    $oriId = DB::table('ref_obat_ori')->insertGetId([
        'id_kategori_obat' => $category->id,
        'nama' => 'Paracetamol Ori',
        'status' => '1',
        'created_at' => $now,
        'updated_at' => $now,
        'deleted_at' => null,
    ]);

    try {
        $this->deleteJson(route('v1.master-data.medicine-categories.destroy', $category))
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Kategori obat masih digunakan oleh data obat. Gunakan data kategori lain atau arsipkan obat terkait terlebih dahulu.');

        DB::table('ref_obat')->where('id', $medicineId)->update(['status' => '0']);
        $this->deleteJson(route('v1.master-data.medicine-categories.destroy', $category))
            ->assertUnprocessable();

        DB::table('ref_obat')->where('id', $medicineId)->update(['deleted_at' => $now]);
        $this->deleteJson(route('v1.master-data.medicine-categories.destroy', $category))
            ->assertUnprocessable();

        DB::table('ref_obat_ori')->where('id', $oriId)->update(['deleted_at' => $now]);

        $this->deleteJson(route('v1.master-data.medicine-categories.destroy', $category))->assertNoContent();
        expect(MedicineCategory::query()->find($category->id))->toBeNull()
            ->and(MedicineCategory::query()->withDeleted()->find($category->id)?->status)->toBe('0');
    } finally {
        if ($createdMedicineTable) {
            Schema::dropIfExists('ref_obat');
        }
        if ($createdOriTable) {
            Schema::dropIfExists('ref_obat_ori');
        }
    }
});
