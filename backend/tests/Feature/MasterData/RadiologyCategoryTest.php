<?php

use App\Models\MasterData\District;
use App\Models\MasterData\RadiologyCategory;
use App\Models\User;
use App\Support\Editor;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Support\Auth;

beforeEach(function () {
    $this->staff = User::factory()->create();
});

it('mengatur izin CRUD Kategori Rad dan akses baca lookup bagi pemilik serta modul pemakai', function () {
    $this->getJson(route('v1.master-data.radiology-categories.index'))->assertUnauthorized();
    $this->postJson(route('v1.master-data.radiology-categories.store'), [])->assertUnauthorized();
    $this->getJson(route('v1.lookups.radiology-categories'))->assertUnauthorized();

    Auth::signIn(User::factory()->create(), menus: [District::MENU_LINK]);
    $this->getJson(route('v1.master-data.radiology-categories.index'))->assertForbidden();
    $this->postJson(route('v1.master-data.radiology-categories.store'), [])->assertForbidden();
    $this->getJson(route('v1.lookups.radiology-categories'))->assertForbidden();

    $category = Editor::actAs($this->staff->id, fn (): RadiologyCategory => RadiologyCategory::create([
        'nama' => 'Radiografi Konvensional',
        'deskripsi' => 'Pemeriksaan rontgen konvensional',
        'status' => '1',
        'loinc_code' => '24606-6',
        'loinc_url' => 'https://loinc.org/24606-6/',
        'snomed_code' => '363680008',
        'snomed_url' => 'https://snomed.info/id/363680008',
    ]));

    Auth::signIn($this->staff, menus: [RadiologyCategory::MENU_LINK]);
    $this->getJson(route('v1.master-data.radiology-categories.index'))->assertOk()->assertJsonCount(1, 'data');
    $this->getJson(route('v1.master-data.radiology-categories.show', $category))->assertOk();
    $this->getJson(route('v1.lookups.radiology-categories'))->assertOk()->assertJsonCount(1, 'data');

    Auth::signIn(User::factory()->create(), menus: ['masterdata/grup_rad/']);
    $this->getJson(route('v1.lookups.radiology-categories'))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.name', 'Radiografi Konvensional')
        ->assertJsonPath('data.0.is_active', true);

    $this->getJson(route('v1.master-data.radiology-categories.index'))->assertForbidden();
    $this->getJson(route('v1.master-data.radiology-categories.show', $category))->assertForbidden();
    $this->postJson(route('v1.master-data.radiology-categories.store'), ['name' => 'Baru'])->assertForbidden();
    $this->putJson(route('v1.master-data.radiology-categories.update', $category), ['name' => 'Ubah'])->assertForbidden();
    $this->patchJson(route('v1.master-data.radiology-categories.update', $category), ['name' => 'Ubah'])->assertForbidden();
    $this->patchJson(route('v1.master-data.radiology-categories.status', $category), ['is_active' => false])->assertForbidden();
    $this->deleteJson(route('v1.master-data.radiology-categories.destroy', $category))->assertForbidden();
});

it('menambah, membaca, memperbarui penuh/parsial, memfilter, mengurutkan, dan mengubah status kategori rad', function () {
    Auth::signIn($this->staff, menus: [RadiologyCategory::MENU_LINK]);

    $created = $this->postJson(route('v1.master-data.radiology-categories.store'), [
        'name' => ' Radiografi Konvensional 🩻 ',
        'description' => ' Pemeriksaan foto rontgen umum ',
        'loinc_code' => ' 24606-6 ',
        'loinc_url' => ' https://loinc.org/24606-6/ ',
        'snomed_code' => ' 363680008 ',
        'snomed_url' => ' https://snomed.info/id/363680008 ',
    ])
        ->assertCreated()
        ->assertJsonPath('data.name', 'Radiografi Konvensional 🩻')
        ->assertJsonPath('data.description', 'Pemeriksaan foto rontgen umum')
        ->assertJsonPath('data.loinc_code', '24606-6')
        ->assertJsonPath('data.loinc_url', 'https://loinc.org/24606-6/')
        ->assertJsonPath('data.snomed_code', '363680008')
        ->assertJsonPath('data.snomed_url', 'https://snomed.info/id/363680008')
        ->assertJsonPath('data.is_active', true)
        ->assertJsonPath('data.status', '1');

    $categoryId = $created->json('data.id');

    $this->assertDatabaseHas('ref_kategori_rad', [
        'id' => $categoryId,
        'nama' => 'Radiografi Konvensional 🩻',
        'deskripsi' => 'Pemeriksaan foto rontgen umum',
        'status' => '1',
        'deleted_at' => null,
        'id_user' => $this->staff->id,
    ]);
    expect(DB::table('ref_kategori_rad')->where('id', $categoryId)->value('created_at'))
        ->not->toBeNull();

    // Tambah minimal hanya nama (kolom opsional bernilai null)
    $minimalId = $this->postJson(route('v1.master-data.radiology-categories.store'), [
        'name' => 'CT Scan',
    ])
        ->assertCreated()
        ->assertJsonPath('data.description', null)
        ->assertJsonPath('data.loinc_code', null)
        ->json('data.id');

    // PATCH parsial tidak menghapus field lain
    $this->patchJson(route('v1.master-data.radiology-categories.update', $categoryId), [
        'name' => 'Radiografi Digital',
    ])
        ->assertOk()
        ->assertJsonPath('data.name', 'Radiografi Digital')
        ->assertJsonPath('data.description', 'Pemeriksaan foto rontgen umum')
        ->assertJsonPath('data.loinc_code', '24606-6')
        ->assertJsonPath('data.snomed_url', 'https://snomed.info/id/363680008');

    // Toggle status nonaktif tidak mengarsipkan baris
    $this->patchJson(route('v1.master-data.radiology-categories.status', $categoryId), ['is_active' => false])
        ->assertOk()
        ->assertJsonPath('data.is_active', false)
        ->assertJsonPath('data.status', '0');

    // Filter status serta pencarian + sorting aman
    $this->getJson(route('v1.master-data.radiology-categories.index', [
        'is_active' => 'false',
        'search' => '24606-6',
    ]))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $categoryId);

    $this->getJson(route('v1.master-data.radiology-categories.index', [
        'is_active' => 'true',
        'sort' => 'name',
        'direction' => 'desc',
    ]))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $minimalId);
});

it('memvalidasi batas kolom, URL LOINC/SNOMED, keunikan nama, dan opsi lookup berpaginasi', function () {
    Auth::signIn($this->staff, menus: [RadiologyCategory::MENU_LINK]);

    $this->postJson(route('v1.master-data.radiology-categories.store'), [
        'name' => str_repeat('N', 256),
        'loinc_code' => str_repeat('L', 256),
        'loinc_url' => 'bukan-url',
        'snomed_code' => str_repeat('S', 256),
        'snomed_url' => 'ftp://example.com/resource',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['name', 'loinc_code', 'loinc_url', 'snomed_code', 'snomed_url']);

    $first = $this->postJson(route('v1.master-data.radiology-categories.store'), [
        'name' => 'Ultrasonografi',
    ])->assertCreated();
    $firstId = $first->json('data.id');

    $this->postJson(route('v1.master-data.radiology-categories.store'), [
        'name' => 'ultrasonografi',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['name']);

    // Update baris sendiri tanpa mengubah nama tetap berhasil dan mengosongkan kolom opsional via null
    $this->putJson(route('v1.master-data.radiology-categories.update', $firstId), [
        'name' => 'Ultrasonografi',
        'description' => null,
        'loinc_code' => null,
        'loinc_url' => null,
        'snomed_code' => null,
        'snomed_url' => null,
        'is_active' => true,
    ])
        ->assertOk()
        ->assertJsonPath('data.description', null);

    Editor::actAs($this->staff->id, fn (): RadiologyCategory => RadiologyCategory::create([
        'nama' => 'MRI',
        'status' => '1',
    ]));
    Editor::actAs($this->staff->id, fn (): RadiologyCategory => RadiologyCategory::create([
        'nama' => 'Mammografi',
        'status' => '1',
    ]));
    $inactive = Editor::actAs($this->staff->id, fn (): RadiologyCategory => RadiologyCategory::create([
        'nama' => 'Kategori Nonaktif',
        'status' => '0',
    ]));

    // Lookup paginasi dan filter
    $this->getJson(route('v1.lookups.radiology-categories', ['per_page' => 2]))
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('meta.total', 3)
        ->assertJsonPath('meta.last_page', 2);

    $this->getJson(route('v1.lookups.radiology-categories', ['is_active' => 'true', 'ids' => (string) $inactive->id]))
        ->assertOk()
        ->assertJsonCount(4, 'data')
        ->assertJsonFragment(['id' => $inactive->id, 'is_active' => false]);

    $this->getJson(route('v1.lookups.radiology-categories', ['search' => 'Mamm']))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.name', 'Mammografi');

    // Setelah arsip, nama boleh dipakai ulang
    $this->deleteJson(route('v1.master-data.radiology-categories.destroy', $firstId))->assertNoContent();
    $this->getJson(route('v1.master-data.radiology-categories.show', $firstId))->assertNotFound();

    $this->postJson(route('v1.master-data.radiology-categories.store'), [
        'name' => 'Ultrasonografi',
    ])->assertCreated();
});

it('menolak arsip kategori rad jika masih dipakai grup rad, menjaga query daftar konstan, dan membolehkan arsip setelah referensi terarsip', function () {
    Auth::signIn($this->staff, menus: [RadiologyCategory::MENU_LINK]);

    for ($i = 1; $i <= 5; $i++) {
        Editor::actAs($this->staff->id, fn (): RadiologyCategory => RadiologyCategory::create([
            'nama' => sprintf('Kategori Rad %02d', $i),
            'status' => '1',
        ]));
    }

    $countQueries = function (int $perPage): int {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->getJson(route('v1.master-data.radiology-categories.index', ['per_page' => $perPage]))->assertOk();
        $count = count(DB::getQueryLog());
        DB::disableQueryLog();

        return $count;
    };

    expect($countQueries(2))->toBe($countQueries(10));

    $category = RadiologyCategory::query()->firstOrFail();

    $createdGroupTable = ! Schema::hasTable('ref_grup_rad');
    if ($createdGroupTable) {
        Schema::create('ref_grup_rad', function (Blueprint $table): void {
            $table->integer('id', true);
            $table->integer('id_kategori_rad')->nullable();
            $table->string('nama')->nullable();
            $table->integer('status')->default(1);
            $table->dateTime('created_at')->useCurrent();
            $table->dateTime('updated_at')->nullable();
            $table->dateTime('deleted_at')->nullable();
        });
    }

    $now = now()->format('Y-m-d H:i:s');
    $groupId = DB::table('ref_grup_rad')->insertGetId([
        'id_kategori_rad' => $category->id,
        'nama' => 'Rontgen Thorax Standar',
        'status' => 1,
        'created_at' => $now,
        'updated_at' => $now,
        'deleted_at' => null,
    ]);

    try {
        // Grup aktif maupun nonaktif (deleted_at masih NULL) menahan arsip kategori
        $this->deleteJson(route('v1.master-data.radiology-categories.destroy', $category))
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Kategori radiologi masih digunakan oleh grup radiologi. Gunakan fitur nonaktifkan status.');

        DB::table('ref_grup_rad')->where('id', $groupId)->update(['status' => 0]);
        $this->deleteJson(route('v1.master-data.radiology-categories.destroy', $category))
            ->assertUnprocessable();

        DB::table('ref_grup_rad')->where('id', $groupId)->update(['deleted_at' => $now]);

        $this->deleteJson(route('v1.master-data.radiology-categories.destroy', $category))->assertNoContent();
        expect(RadiologyCategory::query()->find($category->id))->toBeNull()
            ->and(RadiologyCategory::query()->withDeleted()->find($category->id)?->status)->toBe('0');
    } finally {
        if ($createdGroupTable) {
            Schema::dropIfExists('ref_grup_rad');
        }
    }
});
