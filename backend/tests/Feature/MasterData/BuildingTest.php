<?php

use App\Enums\ActiveFlag;
use App\Enums\DeletedMarker;
use App\Models\MasterData\Building;
use App\Models\User;
use App\Support\Editor;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Support\Auth;

function buildingPayload(array $overrides = []): array
{
    return [
        'name' => 'Gedung Teratai',
        'description' => 'Gedung Rawat Jalan Utama',
        ...$overrides,
    ];
}

function createBuildingRecord(array $attributes = []): Building
{
    return Building::create([
        'nama' => 'Gedung Contoh '.uniqid(),
        'deskripsi' => 'Deskripsi gedung contoh',
        'status' => ActiveFlag::Active,
        ...$attributes,
    ]);
}

function ensureFloorTableExists(): void
{
    if (Schema::hasTable('ref_lantai')) {
        return;
    }

    Schema::create('ref_lantai', function (Blueprint $table) {
        $table->bigInteger('id', true);
        $table->bigInteger('id_gedung')->nullable();
        $table->string('nama', 100)->nullable();
        $table->text('deskripsi')->nullable();
        $table->enum('status', ['1', '0'])->default('1');
        $table->dateTime('created_at')->useCurrent();
        $table->dateTime('updated_at')->default(DeletedMarker::ZERO);
        $table->dateTime('deleted_at')->default(DeletedMarker::ZERO);
        $table->integer('id_user')->nullable();
    });
}

beforeEach(function () {
    $this->staff = User::factory()->create();
});

it('mengatur izin CRUD Gedung dan endpoint lookup berdasarkan izin menu', function () {
    $building = Editor::actAs($this->staff->id, fn () => createBuildingRecord());

    // Tamu -> 401
    $this->getJson(route('v1.master-data.buildings.index'))->assertUnauthorized();
    $this->postJson(route('v1.master-data.buildings.store'), buildingPayload())->assertUnauthorized();
    $this->getJson(route('v1.lookups.buildings'))->assertUnauthorized();

    // Grup tanpa izin Gedung maupun Lantai -> 403 di CRUD dan lookup
    Auth::signIn($this->staff, menus: ['masterdata/poliklinik/']);
    $this->getJson(route('v1.master-data.buildings.index'))->assertForbidden();
    $this->getJson(route('v1.master-data.buildings.show', $building))->assertForbidden();
    $this->postJson(route('v1.master-data.buildings.store'), buildingPayload())->assertForbidden();
    $this->putJson(route('v1.master-data.buildings.update', $building), buildingPayload())->assertForbidden();
    $this->patchJson(route('v1.master-data.buildings.status', $building), ['is_active' => false])->assertForbidden();
    $this->deleteJson(route('v1.master-data.buildings.destroy', $building))->assertForbidden();
    $this->getJson(route('v1.lookups.buildings'))->assertForbidden();

    // Grup pemakai lookup (Lantai) -> boleh baca lookup, tetap 403 di CRUD Gedung
    Auth::signIn(User::factory()->create(), menus: ['masterdata/lantai/']);
    $this->getJson(route('v1.lookups.buildings'))->assertOk();
    $this->getJson(route('v1.master-data.buildings.index'))->assertForbidden();
    $this->getJson(route('v1.master-data.buildings.show', $building))->assertForbidden();
    $this->postJson(route('v1.master-data.buildings.store'), buildingPayload())->assertForbidden();
    $this->putJson(route('v1.master-data.buildings.update', $building), buildingPayload())->assertForbidden();
    $this->patchJson(route('v1.master-data.buildings.status', $building), ['is_active' => false])->assertForbidden();
    $this->deleteJson(route('v1.master-data.buildings.destroy', $building))->assertForbidden();
});

describe('Master Data Gedung', function () {
    beforeEach(fn () => Auth::signIn($this->staff, menus: [Building::MENU_LINK]));

    it('menambah, membaca, memperbarui penuh/parsial, memfilter, mengurutkan, dan mengganti status gedung', function () {
        $createResponse = $this->postJson(route('v1.master-data.buildings.store'), [
            'name' => '  Gedung Teratai  ',
            'description' => '  Gedung Poliklinik 100%  ',
        ]);

        $createResponse->assertCreated()
            ->assertJsonPath('data.name', 'Gedung Teratai')
            ->assertJsonPath('data.description', 'Gedung Poliklinik 100%')
            ->assertJsonPath('data.is_active', true)
            ->assertJsonPath('data.status', '1');

        $createdId = (int) $createResponse->json('data.id');
        $rawCreated = DB::table('ref_gedung')->where('id', $createdId)->first();
        expect($rawCreated)->not->toBeNull()
            ->and((int) $rawCreated->id_user)->toBe($this->staff->id)
            ->and($rawCreated->deleted_at)->toBe(DeletedMarker::ZERO);

        $second = createBuildingRecord([
            'nama' => 'Gedung Anggrek',
            'deskripsi' => 'Unit Rawat Inap',
            'status' => ActiveFlag::Inactive,
        ]);

        // List + search escaping '%'
        $this->getJson(route('v1.master-data.buildings.index', [
            'search' => '100%',
            'is_active' => 'true',
            'sort' => 'name',
            'direction' => 'asc',
        ]))->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id', $createdId);

        // Filter nonaktif & sort legacy params
        $this->getJson(route('v1.master-data.buildings.index', [
            'is_active' => 'false',
            'sort_by' => 'name',
            'sort_desc' => '1',
        ]))->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id', $second->id);

        // Show
        $this->getJson(route('v1.master-data.buildings.show', $createdId))
            ->assertOk()
            ->assertJsonPath('data.name', 'Gedung Teratai');

        // PATCH parsial mengubah nama tanpa menghilangkan deskripsi
        $this->patchJson(route('v1.master-data.buildings.update', $createdId), [
            'name' => 'Gedung Teratai Baru',
        ])->assertOk()
            ->assertJsonPath('data.name', 'Gedung Teratai Baru')
            ->assertJsonPath('data.description', 'Gedung Poliklinik 100%');

        // PUT penuh mengosongkan deskripsi ke null & catat editor baru
        $anotherStaff = User::factory()->create();
        Auth::signIn($anotherStaff, menus: [Building::MENU_LINK]);
        $this->putJson(route('v1.master-data.buildings.update', $createdId), [
            'name' => 'Gedung Teratai Utama',
            'description' => '   ',
        ])->assertOk()
            ->assertJsonPath('data.name', 'Gedung Teratai Utama')
            ->assertJsonPath('data.description', null);

        $updatedRaw = DB::table('ref_gedung')->where('id', $createdId)->first();
        expect((int) $updatedRaw->id_user)->toBe($anotherStaff->id);

        // Toggle status via endpoint status
        $this->patchJson(route('v1.master-data.buildings.status', $createdId), [
            'is_active' => false,
        ])->assertOk()
            ->assertJsonPath('data.is_active', false)
            ->assertJsonPath('data.status', '0');
    });

    it('memvalidasi batas kolom, karakter latin1, keunikan nama case-insensitive, dan pemakaian ulang nama arsip', function () {
        $existing = createBuildingRecord(['nama' => 'Gedung Mawar']);

        // Wajib, max length, dan non-latin1
        $this->postJson(route('v1.master-data.buildings.store'), [
            'name' => '   ',
        ])->assertUnprocessable()->assertJsonValidationErrors(['name']);

        $this->postJson(route('v1.master-data.buildings.store'), [
            'name' => str_repeat('G', 101),
        ])->assertUnprocessable()->assertJsonValidationErrors(['name']);

        $this->postJson(route('v1.master-data.buildings.store'), [
            'name' => 'Gedung 🏥',
            'description' => 'Unit 東京',
        ])->assertUnprocessable()->assertJsonValidationErrors(['name', 'description']);

        // Duplikat nama berbeda huruf kapital ditolak 422
        $this->postJson(route('v1.master-data.buildings.store'), [
            'name' => 'gedung mawar',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['name'])
            ->assertJsonPath('errors.name.0', 'Nama gedung sudah digunakan.');

        // Arsipkan gedung lama, lalu namanya boleh dipakai lagi
        $existing->delete();
        $this->postJson(route('v1.master-data.buildings.store'), [
            'name' => 'Gedung Mawar',
        ])->assertCreated()
            ->assertJsonPath('data.name', 'Gedung Mawar');
    });

    it('menolak arsip jika masih dipakai lantai aktif, mengarsipkan bersih saat bebas dependensi, dan menjaga jumlah query konstan', function () {
        ensureFloorTableExists();

        foreach (range(1, 12) as $index) {
            createBuildingRecord(['nama' => sprintf('Gedung Uji %02d', $index)]);
        }

        // Jumlah query daftar konstan antara per_page=5 dan per_page=30
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->getJson(route('v1.master-data.buildings.index', ['per_page' => 5]))->assertOk();
        $queriesSmall = count(DB::getQueryLog());

        DB::flushQueryLog();
        $this->getJson(route('v1.master-data.buildings.index', ['per_page' => 30]))->assertOk();
        $queriesLarge = count(DB::getQueryLog());
        DB::disableQueryLog();

        expect($queriesLarge)->toBe($queriesSmall);

        // Parameter list tidak valid -> 422
        $this->getJson(route('v1.master-data.buildings.index', ['per_page' => -1, 'sort' => 'invalid']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['per_page', 'sort']);

        $building = createBuildingRecord(['nama' => 'Gedung Bedah']);
        $floorId = DB::table('ref_lantai')->insertGetId([
            'id_gedung' => $building->id,
            'nama' => 'Lantai 1',
            'status' => '1',
            'deleted_at' => DeletedMarker::ZERO,
            'id_user' => $this->staff->id,
        ]);

        // Masih dipakai ref_lantai aktif -> 422
        $this->deleteJson(route('v1.master-data.buildings.destroy', $building))
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Gedung masih digunakan pada data lantai. Gunakan gedung lain atau arsipkan lantai terkait terlebih dahulu.');
        expect(Building::query()->find($building->id))->not->toBeNull();

        // Arsipkan lantai -> hapus gedung berhasil (204), status jadi '0' & soft deleted
        DB::table('ref_lantai')->where('id', $floorId)->update(['deleted_at' => '2026-12-07 10:00:00']);
        $this->deleteJson(route('v1.master-data.buildings.destroy', $building))->assertNoContent();

        expect(Building::query()->find($building->id))->toBeNull();
        $archived = Building::query()->withDeleted()->findOrFail($building->id);
        expect($archived->status)->toBe(ActiveFlag::Inactive)
            ->and($archived->isDeleted())->toBeTrue();
    });

    it('menyediakan lookup gedung aktif dengan pencarian, paginasi, dan penyertaan id terpilih', function () {
        $activeA = createBuildingRecord(['nama' => 'Gedung A']);
        $activeB = createBuildingRecord(['nama' => 'Gedung B', 'deskripsi' => 'Paviliun Bedah']);
        $inactive = createBuildingRecord(['nama' => 'Gedung Nonaktif', 'status' => ActiveFlag::Inactive]);
        $archived = createBuildingRecord(['nama' => 'Gedung Arsip']);
        $archived->delete();

        // Default hanya data aktif
        $this->getJson(route('v1.lookups.buildings'))
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $activeA->id)
            ->assertJsonPath('data.1.id', $activeB->id);

        // Search + paginasi halaman berikutnya
        $this->getJson(route('v1.lookups.buildings', ['per_page' => 1, 'page' => 2]))
            ->assertOk()
            ->assertJsonPath('meta.total', 2)
            ->assertJsonPath('meta.last_page', 2)
            ->assertJsonPath('data.0.id', $activeB->id);

        // ids menyertakan record nonaktif terpilih tetapi tidak pernah menyertakan record terarsip
        $this->getJson(route('v1.lookups.buildings', ['ids' => $inactive->id.','.$archived->id]))
            ->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonFragment(['id' => $inactive->id, 'is_active' => false])
            ->assertJsonMissing(['id' => $archived->id]);

        // Search dengan karakter wildcard di-escape
        $this->getJson(route('v1.lookups.buildings', ['search' => 'Paviliun']))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $activeB->id);
    });
});
