<?php

use App\Enums\ActiveFlag;
use App\Enums\DeletedMarker;
use App\Models\MasterData\Building;
use App\Models\MasterData\Floor;
use App\Models\User;
use App\Support\Editor;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Support\Auth;

function createFloorBuildingRecord(array $attributes = []): Building
{
    return Building::create([
        'nama' => 'Gedung Uji '.uniqid(),
        'deskripsi' => 'Deskripsi gedung uji',
        'status' => ActiveFlag::Active,
        ...$attributes,
    ]);
}

function createFloorRecord(int $buildingId, array $attributes = []): Floor
{
    return Floor::create([
        'id_gedung' => $buildingId,
        'nama' => 'Lantai Uji '.uniqid(),
        'deskripsi' => 'Deskripsi lantai uji',
        'status' => ActiveFlag::Active,
        ...$attributes,
    ]);
}

function ensureWardTableExists(): void
{
    if (Schema::hasTable('ref_bangsal')) {
        return;
    }

    Schema::create('ref_bangsal', function (Blueprint $table) {
        $table->bigInteger('id', true);
        $table->bigInteger('id_lantai')->nullable();
        $table->string('kode', 10)->nullable();
        $table->string('nama', 100)->nullable();
        $table->text('deskripsi')->nullable();
        $table->enum('status', ['0', '1'])->default('1');
        $table->dateTime('created_at')->useCurrent();
        $table->dateTime('updated_at')->default(DeletedMarker::ZERO);
        $table->dateTime('deleted_at')->default(DeletedMarker::ZERO);
        $table->integer('id_user')->nullable();
    });
}

beforeEach(function () {
    $this->staff = User::factory()->create();
});

it('mengatur izin CRUD Lantai, lookup gedung, dan lookup lantai berdasarkan izin menu', function () {
    [$building, $floor] = Editor::actAs($this->staff->id, function (): array {
        $b = createFloorBuildingRecord(['nama' => 'Gedung Utama']);
        $f = createFloorRecord($b->id, ['nama' => 'Lantai 1']);

        return [$b, $f];
    });

    // Tamu -> 401
    $this->getJson(route('v1.master-data.floors.index'))->assertUnauthorized();
    $this->postJson(route('v1.master-data.floors.store'), ['building_id' => $building->id, 'name' => 'Lantai Baru'])->assertUnauthorized();
    $this->getJson(route('v1.lookups.buildings'))->assertUnauthorized();
    $this->getJson(route('v1.lookups.floors'))->assertUnauthorized();

    // Grup tanpa izin Lantai, Gedung, maupun Bangsal -> 403 di CRUD & semua lookup terkait
    Auth::signIn($this->staff, menus: ['masterdata/poliklinik/']);
    $this->getJson(route('v1.master-data.floors.index'))->assertForbidden();
    $this->getJson(route('v1.master-data.floors.show', $floor))->assertForbidden();
    $this->postJson(route('v1.master-data.floors.store'), ['building_id' => $building->id, 'name' => 'Lantai Baru'])->assertForbidden();
    $this->putJson(route('v1.master-data.floors.update', $floor), ['building_id' => $building->id, 'name' => 'Lantai Edit'])->assertForbidden();
    $this->patchJson(route('v1.master-data.floors.status', $floor), ['is_active' => false])->assertForbidden();
    $this->deleteJson(route('v1.master-data.floors.destroy', $floor))->assertForbidden();
    $this->getJson(route('v1.lookups.buildings'))->assertForbidden();
    $this->getJson(route('v1.lookups.floors'))->assertForbidden();

    // Grup pemilik menu Lantai -> bisa lookup gedung + lookup lantai + CRUD lantai, tetap 403 pada CRUD gedung
    Auth::signIn(User::factory()->create(), menus: [Floor::MENU_LINK]);
    $this->getJson(route('v1.lookups.buildings'))->assertOk();
    $this->getJson(route('v1.lookups.floors'))->assertOk();
    $this->getJson(route('v1.master-data.floors.index'))->assertOk();
    $this->postJson(route('v1.master-data.buildings.store'), ['name' => 'Gedung Illegal'])->assertForbidden();

    // Grup pemakai lookup Lantai (Bangsal) -> boleh baca rangkaian lookup gedung & lantai, tetap 403 di CRUD lantai & CRUD gedung
    Auth::signIn(User::factory()->create(), menus: ['masterdata/bangsal/']);
    $this->getJson(route('v1.lookups.buildings'))->assertOk();
    $this->getJson(route('v1.lookups.floors'))->assertOk();
    $this->postJson(route('v1.master-data.buildings.store'), ['name' => 'Gedung Illegal'])->assertForbidden();
    $this->getJson(route('v1.master-data.floors.index'))->assertForbidden();
    $this->getJson(route('v1.master-data.floors.show', $floor))->assertForbidden();
    $this->postJson(route('v1.master-data.floors.store'), ['building_id' => $building->id, 'name' => 'Lantai Baru'])->assertForbidden();
    $this->putJson(route('v1.master-data.floors.update', $floor), ['building_id' => $building->id, 'name' => 'Lantai Edit'])->assertForbidden();
    $this->patchJson(route('v1.master-data.floors.status', $floor), ['is_active' => false])->assertForbidden();
    $this->deleteJson(route('v1.master-data.floors.destroy', $floor))->assertForbidden();
});

describe('Master Data Lantai', function () {
    beforeEach(fn () => Auth::signIn($this->staff, menus: [Floor::MENU_LINK]));

    it('menambah, membaca, memperbarui penuh/parsial, memfilter, mengurutkan, dan mengganti status lantai', function () {
        $utama = createFloorBuildingRecord(['nama' => 'Gedung Utama']);
        $paviliun = createFloorBuildingRecord(['nama' => 'Gedung Paviliun']);

        // Dua gedung berbeda boleh punya nama lantai yang sama ('Lantai 1')
        $createFirst = $this->postJson(route('v1.master-data.floors.store'), [
            'building_id' => $utama->id,
            'name' => '  Lantai 1  ',
            'description' => '  Lantai Poliklinik 100%  ',
        ]);

        $createFirst->assertCreated()
            ->assertJsonPath('data.building_id', $utama->id)
            ->assertJsonPath('data.building.id', $utama->id)
            ->assertJsonPath('data.building.name', 'Gedung Utama')
            ->assertJsonPath('data.display_name', 'Lantai 1 - Gedung Utama')
            ->assertJsonPath('data.name', 'Lantai 1')
            ->assertJsonPath('data.description', 'Lantai Poliklinik 100%')
            ->assertJsonPath('data.is_active', true)
            ->assertJsonPath('data.status', '1');

        $firstId = (int) $createFirst->json('data.id');
        $rawFirst = DB::table('ref_lantai')->where('id', $firstId)->first();
        expect($rawFirst)->not->toBeNull()
            ->and((int) $rawFirst->id_user)->toBe($this->staff->id)
            ->and($rawFirst->deleted_at)->toBe(DeletedMarker::ZERO);

        $createSecond = $this->postJson(route('v1.master-data.floors.store'), [
            'building_id' => $paviliun->id,
            'name' => 'Lantai 1',
            'is_active' => false,
        ])->assertCreated()
            ->assertJsonPath('data.building.name', 'Gedung Paviliun')
            ->assertJsonPath('data.display_name', 'Lantai 1 - Gedung Paviliun')
            ->assertJsonPath('data.is_active', false);

        $secondId = (int) $createSecond->json('data.id');

        // Pencarian dengan escape '%' dan pencarian berdasarkan nama gedung
        $this->getJson(route('v1.master-data.floors.index', [
            'search' => '100%',
            'is_active' => 'true',
        ]))->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id', $firstId);

        $this->getJson(route('v1.master-data.floors.index', [
            'search' => 'Paviliun',
        ]))->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id', $secondId);

        // Filter building_id + is_active=false + sort legacy
        $this->getJson(route('v1.master-data.floors.index', [
            'building_id' => $paviliun->id,
            'is_active' => 'false',
            'sort_by' => 'name',
            'sort_desc' => '1',
        ]))->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id', $secondId);

        // Show
        $this->getJson(route('v1.master-data.floors.show', $firstId))
            ->assertOk()
            ->assertJsonPath('data.name', 'Lantai 1')
            ->assertJsonPath('data.building.name', 'Gedung Utama');

        // PATCH parsial mengubah nama tanpa menghilangkan deskripsi
        $this->patchJson(route('v1.master-data.floors.update', $firstId), [
            'name' => 'Lantai 1 Revisi',
        ])->assertOk()
            ->assertJsonPath('data.name', 'Lantai 1 Revisi')
            ->assertJsonPath('data.description', 'Lantai Poliklinik 100%');

        // PUT penuh dengan editor baru & mengosongkan deskripsi ke null
        $anotherStaff = User::factory()->create();
        Auth::signIn($anotherStaff, menus: [Floor::MENU_LINK]);
        $this->putJson(route('v1.master-data.floors.update', $firstId), [
            'building_id' => $utama->id,
            'name' => 'Lantai 1 Utama',
            'description' => '   ',
        ])->assertOk()
            ->assertJsonPath('data.name', 'Lantai 1 Utama')
            ->assertJsonPath('data.description', null);

        $updatedRaw = DB::table('ref_lantai')->where('id', $firstId)->first();
        expect((int) $updatedRaw->id_user)->toBe($anotherStaff->id);

        // Toggle status via endpoint status
        $this->patchJson(route('v1.master-data.floors.status', $firstId), [
            'is_active' => false,
        ])->assertOk()
            ->assertJsonPath('data.is_active', false)
            ->assertJsonPath('data.status', '0');
    });

    it('memvalidasi batas kolom, karakter latin1, keunikan nama per gedung, gedung aktif, dan pemakaian ulang nama arsip', function () {
        $building = createFloorBuildingRecord(['nama' => 'Gedung Bedah']);
        $inactiveBuilding = createFloorBuildingRecord(['nama' => 'Gedung Lama', 'status' => ActiveFlag::Inactive]);
        $archivedBuilding = createFloorBuildingRecord(['nama' => 'Gedung Arsip']);
        $archivedBuilding->delete();

        $existing = createFloorRecord($building->id, ['nama' => 'Lantai Dasar']);

        // Wajib, max length, dan non-latin1
        $this->postJson(route('v1.master-data.floors.store'), [
            'building_id' => $building->id,
            'name' => '   ',
        ])->assertUnprocessable()->assertJsonValidationErrors(['name']);

        $this->postJson(route('v1.master-data.floors.store'), [
            'building_id' => $building->id,
            'name' => str_repeat('L', 101),
        ])->assertUnprocessable()->assertJsonValidationErrors(['name']);

        $this->postJson(route('v1.master-data.floors.store'), [
            'building_id' => $building->id,
            'name' => 'Lantai 🏥',
            'description' => 'Ruang 東京',
        ])->assertUnprocessable()->assertJsonValidationErrors(['name', 'description']);

        // Gedung nonaktif atau terarsip ditolak 422
        $this->postJson(route('v1.master-data.floors.store'), [
            'building_id' => $inactiveBuilding->id,
            'name' => 'Lantai 1',
        ])->assertUnprocessable()->assertJsonValidationErrors(['building_id']);

        $this->postJson(route('v1.master-data.floors.store'), [
            'building_id' => $archivedBuilding->id,
            'name' => 'Lantai 1',
        ])->assertUnprocessable()->assertJsonValidationErrors(['building_id']);

        // Duplikat nama case-insensitive di gedung yang sama ditolak 422
        $this->postJson(route('v1.master-data.floors.store'), [
            'building_id' => $building->id,
            'name' => 'lantai dasar',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['name'])
            ->assertJsonPath('errors.name.0', 'Nama lantai sudah digunakan pada gedung yang dipilih.');

        // Gedung yang sudah terlanjur nonaktif tetap boleh dipertahankan saat edit nama lantai
        $floorWithOldBuilding = createFloorRecord($inactiveBuilding->id, ['nama' => 'Lantai Lama']);
        $this->putJson(route('v1.master-data.floors.update', $floorWithOldBuilding), [
            'building_id' => $inactiveBuilding->id,
            'name' => 'Lantai Lama Revisi',
        ])->assertOk()
            ->assertJsonPath('data.name', 'Lantai Lama Revisi');

        // Arsipkan lantai lama -> namanya boleh dipakai lagi di gedung yang sama
        $existing->delete();
        $this->postJson(route('v1.master-data.floors.store'), [
            'building_id' => $building->id,
            'name' => 'Lantai Dasar',
        ])->assertCreated()
            ->assertJsonPath('data.name', 'Lantai Dasar');
    });

    it('menolak arsip atau pemindahan gedung jika masih dipakai bangsal aktif dan menjaga jumlah query konstan', function () {
        ensureWardTableExists();

        $buildingA = createFloorBuildingRecord(['nama' => 'Gedung A']);
        $buildingB = createFloorBuildingRecord(['nama' => 'Gedung B']);

        foreach (range(1, 12) as $index) {
            createFloorRecord($buildingA->id, ['nama' => sprintf('Lantai Uji %02d', $index)]);
        }

        // Jumlah query daftar konstan antara per_page=5 dan per_page=30 (eager load building)
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->getJson(route('v1.master-data.floors.index', ['per_page' => 5]))->assertOk();
        $queriesSmall = count(DB::getQueryLog());

        DB::flushQueryLog();
        $this->getJson(route('v1.master-data.floors.index', ['per_page' => 30]))->assertOk();
        $queriesLarge = count(DB::getQueryLog());
        DB::disableQueryLog();

        expect($queriesLarge)->toBe($queriesSmall);

        // Parameter list tidak valid -> 422
        $this->getJson(route('v1.master-data.floors.index', ['per_page' => -1, 'sort' => 'invalid']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['per_page', 'sort']);

        $floor = createFloorRecord($buildingA->id, ['nama' => 'Lantai Bedah']);
        $wardId = DB::table('ref_bangsal')->insertGetId([
            'id_lantai' => $floor->id,
            'nama' => 'Bangsal Melati',
            'status' => '1',
            'deleted_at' => DeletedMarker::ZERO,
            'id_user' => $this->staff->id,
        ]);

        // Masih dipakai ref_bangsal aktif -> tolak pindah gedung & tolak arsip
        $this->putJson(route('v1.master-data.floors.update', $floor), [
            'building_id' => $buildingB->id,
            'name' => 'Lantai Bedah',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['building_id']);

        $this->deleteJson(route('v1.master-data.floors.destroy', $floor))
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Lantai masih digunakan pada data bangsal. Gunakan lantai lain atau arsipkan bangsal terkait terlebih dahulu.');
        expect(Floor::query()->find($floor->id))->not->toBeNull();

        // Arsipkan bangsal -> pindah gedung berhasil & arsip lantai berhasil (204)
        DB::table('ref_bangsal')->where('id', $wardId)->update(['deleted_at' => '2026-12-07 10:00:00']);

        $this->putJson(route('v1.master-data.floors.update', $floor), [
            'building_id' => $buildingB->id,
            'name' => 'Lantai Bedah',
        ])->assertOk()
            ->assertJsonPath('data.building_id', $buildingB->id);

        $this->deleteJson(route('v1.master-data.floors.destroy', $floor))->assertNoContent();

        expect(Floor::query()->find($floor->id))->toBeNull();
        $archived = Floor::query()->withDeleted()->findOrFail($floor->id);
        expect($archived->status)->toBe(ActiveFlag::Inactive)
            ->and($archived->isDeleted())->toBeTrue();
    });

    it('menyediakan lookup lantai aktif dengan konteks gedung, filter building_id, paginasi, dan penyertaan id terpilih', function () {
        $utama = createFloorBuildingRecord(['nama' => 'Gedung Utama']);
        $paviliun = createFloorBuildingRecord(['nama' => 'Gedung Paviliun']);

        $activeA = createFloorRecord($utama->id, ['nama' => 'Lantai 1']);
        $activeB = createFloorRecord($paviliun->id, ['nama' => 'Lantai 1']);
        $inactive = createFloorRecord($utama->id, ['nama' => 'Lantai Nonaktif', 'status' => ActiveFlag::Inactive]);
        $archived = createFloorRecord($utama->id, ['nama' => 'Lantai Arsip']);
        $archived->delete();

        // Default hanya data aktif dengan display_name pembeda gedung
        $this->getJson(route('v1.lookups.floors'))
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.display_name', 'Lantai 1 - Gedung Utama')
            ->assertJsonPath('data.1.display_name', 'Lantai 1 - Gedung Paviliun');

        // Filter building_id & paginasi halaman berikutnya
        $this->getJson(route('v1.lookups.floors', ['building_id' => $paviliun->id]))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $activeB->id);

        $this->getJson(route('v1.lookups.floors', ['per_page' => 1, 'page' => 2]))
            ->assertOk()
            ->assertJsonPath('meta.total', 2)
            ->assertJsonPath('meta.last_page', 2)
            ->assertJsonPath('data.0.id', $activeB->id);

        // ids menyertakan lantai nonaktif terpilih tetapi tetap mengecualikan yang terarsip
        $this->getJson(route('v1.lookups.floors', ['ids' => $inactive->id.','.$archived->id]))
            ->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonFragment(['id' => $inactive->id, 'is_active' => false])
            ->assertJsonMissing(['id' => $archived->id]);

        // Search berdasarkan nama gedung
        $this->getJson(route('v1.lookups.floors', ['search' => 'Paviliun']))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $activeB->id);
    });
});
