<?php

use App\Models\MasterData\District;
use App\Models\MasterData\LaboratoryCategory;
use App\Models\User;
use App\Support\Editor;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Support\Auth;

beforeEach(function () {
    $this->staff = User::factory()->create();
});

it('mengatur izin CRUD Kategori Lab dan akses baca lookup bagi pemilik serta modul pemakai', function () {
    $this->getJson(route('v1.master-data.laboratory-categories.index'))->assertUnauthorized();
    $this->postJson(route('v1.master-data.laboratory-categories.store'), [])->assertUnauthorized();
    $this->getJson(route('v1.lookups.laboratory-categories'))->assertUnauthorized();

    Auth::signIn(User::factory()->create(), menus: [District::MENU_LINK]);
    $this->getJson(route('v1.master-data.laboratory-categories.index'))->assertForbidden();
    $this->postJson(route('v1.master-data.laboratory-categories.store'), [])->assertForbidden();
    $this->getJson(route('v1.lookups.laboratory-categories'))->assertForbidden();

    $category = Editor::actAs($this->staff->id, fn (): LaboratoryCategory => LaboratoryCategory::create([
        'nama' => 'Hematologi Rutin',
        'deskripsi' => 'Pemeriksaan darah lengkap',
        'tipe' => 'lab klinik',
        'status' => '1',
        'loinc_code' => '58410-2',
        'loinc_url' => 'https://loinc.org/58410-2/',
        'snomed_code' => '252275004',
        'snomed_url' => 'https://snomed.info/id/252275004',
    ]));

    Auth::signIn($this->staff, menus: [LaboratoryCategory::MENU_LINK]);
    $this->getJson(route('v1.master-data.laboratory-categories.index'))->assertOk()->assertJsonCount(1, 'data');
    $this->getJson(route('v1.master-data.laboratory-categories.show', $category))->assertOk();
    $this->getJson(route('v1.lookups.laboratory-categories'))->assertOk()->assertJsonCount(1, 'data');

    Auth::signIn(User::factory()->create(), menus: ['masterdata/grup_lab/']);
    $this->getJson(route('v1.lookups.laboratory-categories'))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.name', 'Hematologi Rutin')
        ->assertJsonPath('data.0.type', 'lab klinik');

    $this->getJson(route('v1.master-data.laboratory-categories.index'))->assertForbidden();
    $this->getJson(route('v1.master-data.laboratory-categories.show', $category))->assertForbidden();
    $this->postJson(route('v1.master-data.laboratory-categories.store'), ['name' => 'Baru'])->assertForbidden();
    $this->putJson(route('v1.master-data.laboratory-categories.update', $category), ['name' => 'Ubah'])->assertForbidden();
    $this->patchJson(route('v1.master-data.laboratory-categories.update', $category), ['name' => 'Ubah'])->assertForbidden();
    $this->patchJson(route('v1.master-data.laboratory-categories.status', $category), ['is_active' => false])->assertForbidden();
    $this->deleteJson(route('v1.master-data.laboratory-categories.destroy', $category))->assertForbidden();
});

it('menambah, membaca, memperbarui penuh/parsial, memfilter, mengurutkan, dan mengubah status kategori lab', function () {
    Auth::signIn($this->staff, menus: [LaboratoryCategory::MENU_LINK]);

    $created = $this->postJson(route('v1.master-data.laboratory-categories.store'), [
        'name' => ' Hematologi Rutin 🧪 ',
        'description' => ' Pemeriksaan darah lengkap ',
        'type' => 'lab klinik',
        'loinc_code' => ' 58410-2 ',
        'loinc_url' => ' https://loinc.org/58410-2/ ',
        'snomed_code' => ' 252275004 ',
        'snomed_url' => ' https://snomed.info/id/252275004 ',
    ])
        ->assertCreated()
        ->assertJsonPath('data.name', 'Hematologi Rutin 🧪')
        ->assertJsonPath('data.description', 'Pemeriksaan darah lengkap')
        ->assertJsonPath('data.type', 'lab klinik')
        ->assertJsonPath('data.loinc_code', '58410-2')
        ->assertJsonPath('data.loinc_url', 'https://loinc.org/58410-2/')
        ->assertJsonPath('data.snomed_code', '252275004')
        ->assertJsonPath('data.snomed_url', 'https://snomed.info/id/252275004')
        ->assertJsonPath('data.is_active', true)
        ->assertJsonPath('data.status', '1');

    $categoryId = $created->json('data.id');

    $this->assertDatabaseHas('ref_kategori_lab', [
        'id' => $categoryId,
        'nama' => 'Hematologi Rutin 🧪',
        'deskripsi' => 'Pemeriksaan darah lengkap',
        'tipe' => 'lab klinik',
        'status' => '1',
        'deleted_at' => null,
        'id_user' => $this->staff->id,
    ]);
    expect(DB::table('ref_kategori_lab')->where('id', $categoryId)->value('created_at'))
        ->not->toBeNull();

    // Tambah minimal hanya nama (kolom opsional bernilai null)
    $minimalId = $this->postJson(route('v1.master-data.laboratory-categories.store'), [
        'name' => 'Lab Gigi Radiograf',
        'type' => 'lab gigi',
    ])
        ->assertCreated()
        ->assertJsonPath('data.description', null)
        ->assertJsonPath('data.type', 'lab gigi')
        ->assertJsonPath('data.loinc_code', null)
        ->json('data.id');

    // PATCH parsial tidak menghapus field lain
    $this->patchJson(route('v1.master-data.laboratory-categories.update', $categoryId), [
        'name' => 'Hematologi Lanjutan',
    ])
        ->assertOk()
        ->assertJsonPath('data.name', 'Hematologi Lanjutan')
        ->assertJsonPath('data.description', 'Pemeriksaan darah lengkap')
        ->assertJsonPath('data.type', 'lab klinik')
        ->assertJsonPath('data.loinc_code', '58410-2')
        ->assertJsonPath('data.snomed_url', 'https://snomed.info/id/252275004');

    // Toggle status nonaktif tidak mengarsipkan baris
    $this->patchJson(route('v1.master-data.laboratory-categories.status', $categoryId), ['is_active' => false])
        ->assertOk()
        ->assertJsonPath('data.is_active', false)
        ->assertJsonPath('data.status', '0');

    // Filter status & tipe serta pencarian + sorting aman
    $this->getJson(route('v1.master-data.laboratory-categories.index', [
        'is_active' => 'false',
        'type' => 'lab klinik',
        'search' => '58410-2',
    ]))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $categoryId);

    $this->getJson(route('v1.master-data.laboratory-categories.index', [
        'is_active' => 'true',
        'type' => 'lab gigi',
        'sort' => 'name',
        'direction' => 'desc',
    ]))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $minimalId);
});

it('memvalidasi batas kolom, tipe enum, URL LOINC/SNOMED, keunikan nama, dan opsi lookup berpaginasi', function () {
    Auth::signIn($this->staff, menus: [LaboratoryCategory::MENU_LINK]);

    $this->postJson(route('v1.master-data.laboratory-categories.store'), [
        'name' => str_repeat('N', 256),
        'type' => 'lab mikrobakteri',
        'loinc_code' => str_repeat('L', 256),
        'loinc_url' => 'bukan-url',
        'snomed_code' => str_repeat('S', 256),
        'snomed_url' => 'ftp://example.com/resource',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['name', 'type', 'loinc_code', 'loinc_url', 'snomed_code', 'snomed_url']);

    $first = $this->postJson(route('v1.master-data.laboratory-categories.store'), [
        'name' => 'Kimia Darah',
        'type' => 'lab klinik',
    ])->assertCreated();
    $firstId = $first->json('data.id');

    $this->postJson(route('v1.master-data.laboratory-categories.store'), [
        'name' => 'kimia darah',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['name']);

    // Update baris sendiri tanpa mengubah nama tetap berhasil dan mengosongkan kolom opsional via null
    $this->putJson(route('v1.master-data.laboratory-categories.update', $firstId), [
        'name' => 'Kimia Darah',
        'type' => null,
        'description' => null,
        'loinc_code' => null,
        'loinc_url' => null,
        'snomed_code' => null,
        'snomed_url' => null,
        'is_active' => true,
    ])
        ->assertOk()
        ->assertJsonPath('data.type', null);

    Editor::actAs($this->staff->id, fn (): LaboratoryCategory => LaboratoryCategory::create([
        'nama' => 'Mikrobiologi',
        'tipe' => 'lab klinik',
        'status' => '1',
    ]));
    Editor::actAs($this->staff->id, fn (): LaboratoryCategory => LaboratoryCategory::create([
        'nama' => 'Patologi Gigi',
        'tipe' => 'lab gigi',
        'status' => '1',
    ]));
    $inactive = Editor::actAs($this->staff->id, fn (): LaboratoryCategory => LaboratoryCategory::create([
        'nama' => 'Kategori Nonaktif',
        'tipe' => 'lab klinik',
        'status' => '0',
    ]));

    // Lookup paginasi dan filter
    $this->getJson(route('v1.lookups.laboratory-categories', ['per_page' => 2]))
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('meta.total', 3)
        ->assertJsonPath('meta.last_page', 2);

    $this->getJson(route('v1.lookups.laboratory-categories', ['type' => 'lab gigi']))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.name', 'Patologi Gigi');

    $this->getJson(route('v1.lookups.laboratory-categories', ['is_active' => 'true', 'ids' => (string) $inactive->id]))
        ->assertOk()
        ->assertJsonCount(4, 'data')
        ->assertJsonFragment(['id' => $inactive->id, 'is_active' => false]);

    $this->getJson(route('v1.lookups.laboratory-categories', ['search' => 'Mikro']))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.name', 'Mikrobiologi');

    // Setelah arsip, nama boleh dipakai ulang
    $this->deleteJson(route('v1.master-data.laboratory-categories.destroy', $firstId))->assertNoContent();
    $this->getJson(route('v1.master-data.laboratory-categories.show', $firstId))->assertNotFound();

    $this->postJson(route('v1.master-data.laboratory-categories.store'), [
        'name' => 'Kimia Darah',
    ])->assertCreated();
});

it('menolak arsip kategori lab jika masih dipakai grup atau master lab, menjaga query daftar konstan, dan membolehkan arsip setelah referensi terarsip', function () {
    Auth::signIn($this->staff, menus: [LaboratoryCategory::MENU_LINK]);

    for ($i = 1; $i <= 5; $i++) {
        Editor::actAs($this->staff->id, fn (): LaboratoryCategory => LaboratoryCategory::create([
            'nama' => sprintf('Kategori Lab %02d', $i),
            'tipe' => 'lab klinik',
            'status' => '1',
        ]));
    }

    $countQueries = function (int $perPage): int {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->getJson(route('v1.master-data.laboratory-categories.index', ['per_page' => $perPage]))->assertOk();
        $count = count(DB::getQueryLog());
        DB::disableQueryLog();

        return $count;
    };

    expect($countQueries(2))->toBe($countQueries(10));

    $category = LaboratoryCategory::query()->firstOrFail();

    $createdGroupTable = ! Schema::hasTable('ref_grup_lab');
    if ($createdGroupTable) {
        Schema::create('ref_grup_lab', function (Blueprint $table): void {
            $table->integer('id', true);
            $table->integer('id_kategori_lab')->nullable();
            $table->string('nama', 50)->nullable();
            $table->enum('status', ['0', '1', '2'])->default('1');
            $table->dateTime('created_at')->nullable()->useCurrent();
            $table->dateTime('updated_at')->nullable();
            $table->dateTime('deleted_at')->nullable();
        });
    }

    $createdLabTable = ! Schema::hasTable('ref_lab');
    if ($createdLabTable) {
        Schema::create('ref_lab', function (Blueprint $table): void {
            $table->integer('id', true);
            $table->integer('id_kategori_lab')->nullable();
            $table->string('nama')->nullable();
            $table->integer('status')->nullable();
            $table->dateTime('created_at')->nullable()->useCurrent();
            $table->dateTime('updated_at')->nullable();
            $table->dateTime('deleted_at')->nullable();
        });
    }

    $now = now()->format('Y-m-d H:i:s');
    $groupId = DB::table('ref_grup_lab')->insertGetId([
        'id_kategori_lab' => $category->id,
        'nama' => 'Paket Hematologi',
        'status' => '1',
        'created_at' => $now,
        'updated_at' => $now,
        'deleted_at' => null,
    ]);

    try {
        // Grup aktif maupun nonaktif (deleted_at masih NULL) menahan arsip kategori
        $this->deleteJson(route('v1.master-data.laboratory-categories.destroy', $category))
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Kategori lab masih digunakan oleh grup atau master lab. Gunakan fitur nonaktifkan status.');

        DB::table('ref_grup_lab')->where('id', $groupId)->update(['status' => '0']);
        $this->deleteJson(route('v1.master-data.laboratory-categories.destroy', $category))
            ->assertUnprocessable();

        // Setelah ref_grup_lab diarsip, jika masih ada ref_lab aktif, arsip tetap ditolak
        DB::table('ref_grup_lab')->where('id', $groupId)->update(['deleted_at' => $now]);

        $labId = DB::table('ref_lab')->insertGetId([
            'id_kategori_lab' => $category->id,
            'nama' => 'Master Lab Referensi',
            'status' => 1,
            'created_at' => $now,
            'updated_at' => $now,
            'deleted_at' => null,
        ]);

        $this->deleteJson(route('v1.master-data.laboratory-categories.destroy', $category))
            ->assertUnprocessable();

        DB::table('ref_lab')->where('id', $labId)->update(['deleted_at' => $now]);

        $this->deleteJson(route('v1.master-data.laboratory-categories.destroy', $category))->assertNoContent();
        expect(LaboratoryCategory::query()->find($category->id))->toBeNull()
            ->and(LaboratoryCategory::query()->withDeleted()->find($category->id)?->status)->toBe('0');
    } finally {
        if ($createdGroupTable) {
            Schema::dropIfExists('ref_grup_lab');
        }
        if ($createdLabTable) {
            Schema::dropIfExists('ref_lab');
        }
    }
});
