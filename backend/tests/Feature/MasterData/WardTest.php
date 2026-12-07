<?php

use App\Enums\ActiveFlag;
use App\Enums\DeletedMarker;
use App\Models\MasterData\Building;
use App\Models\MasterData\Floor;
use App\Models\MasterData\Ward;
use App\Models\User;
use App\Support\Editor;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Support\Auth;

function createWardHierarchy(string $buildingName = 'Gedung Utama', string $floorName = 'Lantai 1'): array
{
    $building = Building::create([
        'nama' => $buildingName,
        'deskripsi' => 'Deskripsi gedung',
        'status' => ActiveFlag::Active,
    ]);

    $floor = Floor::create([
        'id_gedung' => $building->id,
        'nama' => $floorName,
        'deskripsi' => 'Deskripsi lantai',
        'status' => ActiveFlag::Active,
    ]);

    return [$building, $floor];
}

function createWardRecord(int $floorId, array $attributes = []): Ward
{
    return Ward::create([
        'id_lantai' => $floorId,
        'kode' => null,
        'nama' => 'Bangsal Uji '.uniqid(),
        'deskripsi' => 'Deskripsi bangsal uji',
        'status' => ActiveFlag::Active,
        ...$attributes,
    ]);
}

function ensureRoomAndRuangTablesExist(): void
{
    if (! Schema::hasTable('ref_kamar')) {
        Schema::create('ref_kamar', function (Blueprint $table) {
            $table->bigInteger('id', true);
            $table->string('kode', 10)->nullable();
            $table->bigInteger('id_bangsal')->nullable();
            $table->integer('id_kelas')->nullable();
            $table->string('nama', 100)->nullable();
            $table->enum('status', ['0', '1'])->default('1');
            $table->dateTime('deleted_at');
            $table->integer('id_user')->nullable();
        });
    }

    if (! Schema::hasTable('ref_ruang')) {
        Schema::create('ref_ruang', function (Blueprint $table) {
            $table->integer('id_ruang', true);
            $table->bigInteger('id_bangsal');
            $table->bigInteger('id_kamar');
            $table->integer('id_kelas');
            $table->string('nama');
            $table->dateTime('deleted_at')->nullable();
            $table->smallInteger('status')->default(1);
            $table->smallInteger('id_user');
        });
    }
}

beforeEach(function () {
    $this->staff = User::factory()->create();
});

it('mengatur izin CRUD Bangsal, rangkaian lookup Gedung -> Lantai, dan lookup Bangsal berdasarkan izin menu', function () {
    [$building, $floor, $ward] = Editor::actAs($this->staff->id, function (): array {
        [$b, $f] = createWardHierarchy();
        $w = createWardRecord($f->id, ['nama' => 'Bangsal Melati']);

        return [$b, $f, $w];
    });

    // Tamu -> 401
    $this->getJson(route('v1.master-data.wards.index'))->assertUnauthorized();
    $this->postJson(route('v1.master-data.wards.store'), ['floor_id' => $floor->id, 'name' => 'Bangsal Baru'])->assertUnauthorized();
    $this->getJson(route('v1.lookups.buildings'))->assertUnauthorized();
    $this->getJson(route('v1.lookups.floors'))->assertUnauthorized();
    $this->getJson(route('v1.lookups.wards'))->assertUnauthorized();

    // Grup tanpa izin Bangsal maupun Kamar -> 403 di CRUD Bangsal & semua lookup Data Bed
    Auth::signIn($this->staff, menus: ['masterdata/poliklinik/']);
    $this->getJson(route('v1.master-data.wards.index'))->assertForbidden();
    $this->getJson(route('v1.master-data.wards.show', $ward))->assertForbidden();
    $this->postJson(route('v1.master-data.wards.store'), ['floor_id' => $floor->id, 'name' => 'Bangsal Baru'])->assertForbidden();
    $this->putJson(route('v1.master-data.wards.update', $ward), ['floor_id' => $floor->id, 'name' => 'Bangsal Edit'])->assertForbidden();
    $this->patchJson(route('v1.master-data.wards.status', $ward), ['is_active' => false])->assertForbidden();
    $this->deleteJson(route('v1.master-data.wards.destroy', $ward))->assertForbidden();
    $this->getJson(route('v1.lookups.buildings'))->assertForbidden();
    $this->getJson(route('v1.lookups.floors'))->assertForbidden();
    $this->getJson(route('v1.lookups.wards'))->assertForbidden();

    // Grup pemilik menu Bangsal -> boleh baca lookup Gedung, Lantai, Bangsal & CRUD Bangsal, tetap 403 di CRUD Gedung & CRUD Lantai
    Auth::signIn(User::factory()->create(), menus: [Ward::MENU_LINK]);
    $this->getJson(route('v1.lookups.buildings'))->assertOk();
    $this->getJson(route('v1.lookups.floors', ['building_id' => $building->id]))->assertOk();
    $this->getJson(route('v1.lookups.wards'))->assertOk();
    $this->getJson(route('v1.master-data.wards.index'))->assertOk();
    $this->postJson(route('v1.master-data.buildings.store'), ['name' => 'Gedung Illegal'])->assertForbidden();
    $this->postJson(route('v1.master-data.floors.store'), ['building_id' => $building->id, 'name' => 'Lantai Illegal'])->assertForbidden();

    // Grup pemakai lookup Bangsal (Kamar) -> boleh baca lookup Gedung, Lantai & Bangsal, tetap 403 di CRUD Bangsal
    Auth::signIn(User::factory()->create(), menus: ['masterdata/kamar/']);
    $this->getJson(route('v1.lookups.wards'))->assertOk();
    $this->getJson(route('v1.lookups.floors'))->assertOk();
    $this->getJson(route('v1.lookups.buildings'))->assertOk();
    $this->getJson(route('v1.master-data.wards.index'))->assertForbidden();
    $this->getJson(route('v1.master-data.wards.show', $ward))->assertForbidden();
    $this->postJson(route('v1.master-data.wards.store'), ['floor_id' => $floor->id, 'name' => 'Bangsal Baru'])->assertForbidden();
    $this->putJson(route('v1.master-data.wards.update', $ward), ['floor_id' => $floor->id, 'name' => 'Bangsal Edit'])->assertForbidden();
    $this->patchJson(route('v1.master-data.wards.status', $ward), ['is_active' => false])->assertForbidden();
    $this->deleteJson(route('v1.master-data.wards.destroy', $ward))->assertForbidden();
});

describe('Master Data Bangsal', function () {
    beforeEach(fn () => Auth::signIn($this->staff, menus: [Ward::MENU_LINK]));

    it('menambah, membaca, memperbarui penuh/parsial, memfilter, mengurutkan, dan mengganti status bangsal', function () {
        [$teratai, $terataiL1] = createWardHierarchy('Gedung Teratai', 'Lantai 1');
        [$mawar, $mawarL1] = createWardHierarchy('Gedung Mawar', 'Lantai 1');

        // Dua lantai berbeda boleh memiliki nama bangsal yang sama ('Bangsal Melati')
        $createFirst = $this->postJson(route('v1.master-data.wards.store'), [
            'floor_id' => $terataiL1->id,
            'code' => '  001  ',
            'name' => '  Bangsal Melati  ',
            'description' => '  Perawatan 100% Teratai  ',
        ]);

        $createFirst->assertCreated()
            ->assertJsonPath('data.floor_id', $terataiL1->id)
            ->assertJsonPath('data.floor.id', $terataiL1->id)
            ->assertJsonPath('data.floor.building.name', 'Gedung Teratai')
            ->assertJsonPath('data.floor_display_name', 'Lantai 1 - Gedung Teratai')
            ->assertJsonPath('data.ward_display_name', 'Bangsal Melati (Lantai 1 - Gedung Teratai)')
            ->assertJsonPath('data.code', '001')
            ->assertJsonPath('data.name', 'Bangsal Melati')
            ->assertJsonPath('data.description', 'Perawatan 100% Teratai')
            ->assertJsonPath('data.is_active', true);

        $firstId = (int) $createFirst->json('data.id');
        $rawFirst = DB::table('ref_bangsal')->where('id', $firstId)->first();
        expect($rawFirst)->not->toBeNull()
            ->and($rawFirst->kode)->toBe('001')
            ->and((int) $rawFirst->id_user)->toBe($this->staff->id)
            ->and($rawFirst->deleted_at)->toBe(DeletedMarker::ZERO);

        $createSecond = $this->postJson(route('v1.master-data.wards.store'), [
            'floor_id' => $mawarL1->id,
            'name' => 'Bangsal Melati',
            'is_active' => false,
        ])->assertCreated()
            ->assertJsonPath('data.floor_display_name', 'Lantai 1 - Gedung Mawar')
            ->assertJsonPath('data.code', null)
            ->assertJsonPath('data.is_active', false);

        $secondId = (int) $createSecond->json('data.id');

        // Search escape '%' & pencarian berdasarkan nama gedung
        $this->getJson(route('v1.master-data.wards.index', [
            'search' => '100%',
            'is_active' => 'true',
        ]))->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id', $firstId);

        $this->getJson(route('v1.master-data.wards.index', [
            'search' => 'Mawar',
        ]))->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id', $secondId);

        // Filter building_id + floor_id + is_active
        $this->getJson(route('v1.master-data.wards.index', [
            'building_id' => $mawar->id,
            'floor_id' => $mawarL1->id,
            'is_active' => 'false',
            'sort_by' => 'name',
            'sort_desc' => '1',
        ]))->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id', $secondId);

        // Show
        $this->getJson(route('v1.master-data.wards.show', $firstId))
            ->assertOk()
            ->assertJsonPath('data.name', 'Bangsal Melati')
            ->assertJsonPath('data.floor.building.name', 'Gedung Teratai');

        // PATCH parsial mengubah nama tanpa menghilangkan kode dan deskripsi
        $this->patchJson(route('v1.master-data.wards.update', $firstId), [
            'name' => 'Bangsal Melati Utama',
        ])->assertOk()
            ->assertJsonPath('data.name', 'Bangsal Melati Utama')
            ->assertJsonPath('data.code', '001')
            ->assertJsonPath('data.description', 'Perawatan 100% Teratai');

        // PUT penuh dengan editor baru & mengosongkan deskripsi ke null
        $anotherStaff = User::factory()->create();
        Auth::signIn($anotherStaff, menus: [Ward::MENU_LINK]);
        $this->putJson(route('v1.master-data.wards.update', $firstId), [
            'floor_id' => $terataiL1->id,
            'name' => 'Bangsal Melati Revisi',
            'description' => '   ',
        ])->assertOk()
            ->assertJsonPath('data.name', 'Bangsal Melati Revisi')
            ->assertJsonPath('data.description', null);

        $updatedRaw = DB::table('ref_bangsal')->where('id', $firstId)->first();
        expect((int) $updatedRaw->id_user)->toBe($anotherStaff->id);

        // Toggle status via endpoint status
        $this->patchJson(route('v1.master-data.wards.status', $firstId), [
            'is_active' => false,
        ])->assertOk()
            ->assertJsonPath('data.is_active', false)
            ->assertJsonPath('data.status', '0');
    });

    it('memvalidasi batas kolom, karakter latin1, keunikan kode dan nama per lantai, lantai aktif, dan pemakaian ulang arsip', function () {
        [$building, $floor] = createWardHierarchy('Gedung Utama', 'Lantai 1');
        $inactiveFloor = Floor::create([
            'id_gedung' => $building->id,
            'nama' => 'Lantai Nonaktif',
            'status' => ActiveFlag::Inactive,
        ]);
        $archivedFloor = Floor::create([
            'id_gedung' => $building->id,
            'nama' => 'Lantai Arsip',
            'status' => ActiveFlag::Active,
        ]);
        $archivedFloor->delete();

        $existing = createWardRecord($floor->id, ['kode' => 'BGS-01', 'nama' => 'Bangsal Mawar']);

        // Wajib, max length (kode 10, nama 100), dan non-latin1
        $this->postJson(route('v1.master-data.wards.store'), [
            'floor_id' => $floor->id,
            'name' => '   ',
        ])->assertUnprocessable()->assertJsonValidationErrors(['name']);

        $this->postJson(route('v1.master-data.wards.store'), [
            'floor_id' => $floor->id,
            'code' => str_repeat('C', 11),
            'name' => str_repeat('B', 101),
        ])->assertUnprocessable()->assertJsonValidationErrors(['code', 'name']);

        $this->postJson(route('v1.master-data.wards.store'), [
            'floor_id' => $floor->id,
            'name' => 'Bangsal 🏥',
            'description' => 'Unit 東京',
        ])->assertUnprocessable()->assertJsonValidationErrors(['name', 'description']);

        // Lantai nonaktif / terarsip ditolak 422
        $this->postJson(route('v1.master-data.wards.store'), [
            'floor_id' => $inactiveFloor->id,
            'name' => 'Bangsal Baru',
        ])->assertUnprocessable()->assertJsonValidationErrors(['floor_id']);

        $this->postJson(route('v1.master-data.wards.store'), [
            'floor_id' => $archivedFloor->id,
            'name' => 'Bangsal Baru',
        ])->assertUnprocessable()->assertJsonValidationErrors(['floor_id']);

        // Duplikat kode & nama case-insensitive pada lantai yang sama ditolak 422
        $this->postJson(route('v1.master-data.wards.store'), [
            'floor_id' => $floor->id,
            'code' => 'bgs-01',
            'name' => 'Bangsal Lain',
        ])->assertUnprocessable()->assertJsonValidationErrors(['code']);

        $this->postJson(route('v1.master-data.wards.store'), [
            'floor_id' => $floor->id,
            'name' => 'bangsal mawar',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['name'])
            ->assertJsonPath('errors.name.0', 'Nama bangsal sudah digunakan pada lantai yang dipilih.');

        // Mempertahankan lantai lama saat edit nama tetap diizinkan walau lantai dinonaktifkan belakangan
        $wardOldFloor = createWardRecord($inactiveFloor->id, ['nama' => 'Bangsal Lama']);
        $this->putJson(route('v1.master-data.wards.update', $wardOldFloor), [
            'floor_id' => $inactiveFloor->id,
            'name' => 'Bangsal Lama Revisi',
        ])->assertOk()
            ->assertJsonPath('data.name', 'Bangsal Lama Revisi');

        // Arsipkan bangsal lama -> kode & namanya boleh dipakai lagi
        $existing->delete();
        $this->postJson(route('v1.master-data.wards.store'), [
            'floor_id' => $floor->id,
            'code' => 'BGS-01',
            'name' => 'Bangsal Mawar',
        ])->assertCreated()
            ->assertJsonPath('data.code', 'BGS-01')
            ->assertJsonPath('data.name', 'Bangsal Mawar');
    });

    it('menolak arsip atau pindah lantai jika masih dipakai kamar atau ruang aktif dan menjaga jumlah query konstan', function () {
        ensureRoomAndRuangTablesExist();

        [$building, $floorA] = createWardHierarchy('Gedung A', 'Lantai 1');
        $floorB = Floor::create(['id_gedung' => $building->id, 'nama' => 'Lantai 2', 'status' => ActiveFlag::Active]);

        foreach (range(1, 12) as $index) {
            createWardRecord($floorA->id, ['nama' => sprintf('Bangsal Uji %02d', $index)]);
        }

        // Jumlah query daftar konstan antara per_page=5 dan per_page=30
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->getJson(route('v1.master-data.wards.index', ['per_page' => 5]))->assertOk();
        $queriesSmall = count(DB::getQueryLog());

        DB::flushQueryLog();
        $this->getJson(route('v1.master-data.wards.index', ['per_page' => 30]))->assertOk();
        $queriesLarge = count(DB::getQueryLog());
        DB::disableQueryLog();

        expect($queriesLarge)->toBe($queriesSmall);

        // Parameter list tidak valid -> 422
        $this->getJson(route('v1.master-data.wards.index', ['per_page' => -1, 'sort' => 'invalid']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['per_page', 'sort']);

        $ward = createWardRecord($floorA->id, ['nama' => 'Bangsal Bedah']);
        $roomId = DB::table('ref_kamar')->insertGetId([
            'id_bangsal' => $ward->id,
            'nama' => 'Kamar 1',
            'status' => '1',
            'deleted_at' => DeletedMarker::ZERO,
            'id_user' => $this->staff->id,
        ]);

        // Terhalang ref_kamar aktif -> tolak pindah lantai & tolak arsip
        $this->putJson(route('v1.master-data.wards.update', $ward), [
            'floor_id' => $floorB->id,
            'name' => 'Bangsal Bedah',
        ])->assertUnprocessable()->assertJsonValidationErrors(['floor_id']);

        $this->deleteJson(route('v1.master-data.wards.destroy', $ward))
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Bangsal masih digunakan pada data kamar atau ruang. Gunakan bangsal lain atau arsipkan kamar terkait terlebih dahulu.');

        // Arsipkan ref_kamar, tapi masih ada ref_ruang aktif (deleted_at NULL) -> tetap tolak
        DB::table('ref_kamar')->where('id', $roomId)->update(['deleted_at' => '2026-12-07 10:00:00']);
        $ruangId = DB::table('ref_ruang')->insertGetId([
            'id_bangsal' => $ward->id,
            'id_kamar' => $roomId,
            'id_kelas' => 1,
            'nama' => 'Ruang 1',
            'deleted_at' => null,
            'status' => 1,
            'id_user' => $this->staff->id,
        ]);

        $this->deleteJson(route('v1.master-data.wards.destroy', $ward))->assertUnprocessable();

        // Arsipkan ref_ruang -> pindah lantai & arsip bangsal berhasil
        DB::table('ref_ruang')->where('id_ruang', $ruangId)->update(['deleted_at' => '2026-12-07 10:05:00']);

        $this->putJson(route('v1.master-data.wards.update', $ward), [
            'floor_id' => $floorB->id,
            'name' => 'Bangsal Bedah',
        ])->assertOk()
            ->assertJsonPath('data.floor_id', $floorB->id);

        $this->deleteJson(route('v1.master-data.wards.destroy', $ward))->assertNoContent();

        expect(Ward::query()->find($ward->id))->toBeNull();
        $archived = Ward::query()->withDeleted()->findOrFail($ward->id);
        expect($archived->status)->toBe(ActiveFlag::Inactive)
            ->and($archived->isDeleted())->toBeTrue();
    });

    it('menyediakan lookup bangsal aktif dengan konteks lantai-gedung, filter induk, paginasi, dan id terpilih', function () {
        [$teratai, $terataiL1] = createWardHierarchy('Gedung Teratai', 'Lantai 1');
        [$mawar, $mawarL1] = createWardHierarchy('Gedung Mawar', 'Lantai 1');

        $activeA = createWardRecord($terataiL1->id, ['nama' => 'Bangsal Melati']);
        $activeB = createWardRecord($mawarL1->id, ['nama' => 'Bangsal Melati']);
        $inactive = createWardRecord($terataiL1->id, ['nama' => 'Bangsal Nonaktif', 'status' => ActiveFlag::Inactive]);
        $archived = createWardRecord($terataiL1->id, ['nama' => 'Bangsal Arsip']);
        $archived->delete();

        $this->getJson(route('v1.lookups.wards'))
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.ward_display_name', 'Bangsal Melati (Lantai 1 - Gedung Teratai)')
            ->assertJsonPath('data.1.ward_display_name', 'Bangsal Melati (Lantai 1 - Gedung Mawar)');

        // Filter floor_id & building_id
        $this->getJson(route('v1.lookups.wards', ['floor_id' => $mawarL1->id]))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $activeB->id);

        $this->getJson(route('v1.lookups.wards', ['building_id' => $teratai->id]))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $activeA->id);

        // Paginasi halaman 2
        $this->getJson(route('v1.lookups.wards', ['per_page' => 1, 'page' => 2]))
            ->assertOk()
            ->assertJsonPath('meta.total', 2)
            ->assertJsonPath('meta.last_page', 2)
            ->assertJsonPath('data.0.id', $activeB->id);

        // ids menyertakan bangsal nonaktif terpilih tetapi mengecualikan yang terarsip
        $res = $this->getJson(route('v1.lookups.wards', ['ids' => $inactive->id.','.$archived->id]))
            ->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonFragment(['id' => $inactive->id, 'is_active' => false]);

        expect(collect($res->json('data'))->pluck('id')->all())->not->toContain($archived->id);
    });
});
