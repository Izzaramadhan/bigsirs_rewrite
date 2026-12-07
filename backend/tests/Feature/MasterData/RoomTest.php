<?php

use App\Enums\ActiveFlag;
use App\Enums\DeletedMarker;
use App\Models\MasterData\Building;
use App\Models\MasterData\Floor;
use App\Models\MasterData\Room;
use App\Models\MasterData\RoomClass;
use App\Models\MasterData\Ward;
use App\Models\User;
use App\Support\Editor;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Support\Auth;

function createRoomHierarchy(
    string $buildingName = 'Gedung Utama',
    string $floorName = 'Lantai 1',
    string $wardName = 'Bangsal Melati',
): array {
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

    $ward = Ward::create([
        'id_lantai' => $floor->id,
        'kode' => null,
        'nama' => $wardName,
        'deskripsi' => 'Deskripsi bangsal',
        'status' => ActiveFlag::Active,
    ]);

    return [$building, $floor, $ward];
}

function createRoomClassRecord(array $attributes = []): RoomClass
{
    return RoomClass::create([
        'kode' => null,
        'nama' => 'Kelas '.uniqid(),
        'deskripsi' => 'Deskripsi kelas',
        'status' => ActiveFlag::Active,
        ...$attributes,
    ]);
}

function createRoomRecord(int $wardId, ?int $roomClassId = null, array $attributes = []): Room
{
    return Room::create([
        'id_bangsal' => $wardId,
        'id_kelas' => $roomClassId,
        'kode' => null,
        'nama' => 'Kamar Uji '.uniqid(),
        'deskripsi' => 'Deskripsi kamar uji',
        'status' => ActiveFlag::Active,
        ...$attributes,
    ]);
}

function ensureBedAndRuangTablesExist(): void
{
    if (! Schema::hasTable('ref_bed')) {
        Schema::create('ref_bed', function (Blueprint $table) {
            $table->bigInteger('id', true);
            $table->integer('id_kamar')->nullable();
            $table->string('nama', 100)->nullable();
            $table->text('deskripsi')->nullable();
            $table->enum('tersedia', ['kosong', 'terpakai'])->nullable()->default('kosong');
            $table->enum('status', ['0', '1'])->default('1');
            $table->dateTime('deleted_at')->default(DeletedMarker::ZERO);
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

it('mengatur izin CRUD Kamar, quick-create Kelas, rangkaian lookup Data Bed, dan lookup Kamar berdasarkan izin menu', function () {
    [$building, $floor, $ward, $roomClass, $room] = Editor::actAs($this->staff->id, function (): array {
        [$b, $f, $w] = createRoomHierarchy();
        $rc = createRoomClassRecord(['kode' => 'VIP', 'nama' => 'VIP']);
        $r = createRoomRecord($w->id, $rc->id, ['kode' => 'KMR-01', 'nama' => 'Kamar Melati 1']);

        return [$b, $f, $w, $rc, $r];
    });

    // Tamu -> 401
    $this->getJson(route('v1.master-data.rooms.index'))->assertUnauthorized();
    $this->postJson(route('v1.master-data.rooms.store'), [
        'ward_id' => $ward->id,
        'room_class_id' => $roomClass->id,
        'name' => 'Kamar Baru',
    ])->assertUnauthorized();
    $this->getJson(route('v1.master-data.room-classes.options'))->assertUnauthorized();
    $this->postJson(route('v1.master-data.room-classes.store'), ['name' => 'Kelas Baru'])->assertUnauthorized();
    $this->getJson(route('v1.lookups.room-classes'))->assertUnauthorized();
    $this->getJson(route('v1.lookups.rooms'))->assertUnauthorized();

    // Grup tanpa izin Data Bed -> 403 di CRUD Kamar, Kelas quick-create, & seluruh lookup Data Bed
    Auth::signIn($this->staff, menus: ['masterdata/poliklinik/']);
    $this->getJson(route('v1.master-data.rooms.index'))->assertForbidden();
    $this->getJson(route('v1.master-data.rooms.show', $room))->assertForbidden();
    $this->postJson(route('v1.master-data.rooms.store'), [
        'ward_id' => $ward->id,
        'room_class_id' => $roomClass->id,
        'name' => 'Kamar Baru',
    ])->assertForbidden();
    $this->putJson(route('v1.master-data.rooms.update', $room), [
        'ward_id' => $ward->id,
        'room_class_id' => $roomClass->id,
        'name' => 'Kamar Edit',
    ])->assertForbidden();
    $this->patchJson(route('v1.master-data.rooms.status', $room), ['is_active' => false])->assertForbidden();
    $this->deleteJson(route('v1.master-data.rooms.destroy', $room))->assertForbidden();
    $this->getJson(route('v1.master-data.room-classes.options'))->assertForbidden();
    $this->postJson(route('v1.master-data.room-classes.store'), ['name' => 'Kelas Baru'])->assertForbidden();
    $this->getJson(route('v1.lookups.room-classes'))->assertForbidden();
    $this->getJson(route('v1.lookups.rooms'))->assertForbidden();

    // Grup pemilik menu Kamar -> boleh lookup Gedung/Lantai/Bangsal/Kelas/Kamar, quick-create Kelas, & CRUD Kamar; tetap 403 di CRUD Bangsal
    Auth::signIn(User::factory()->create(), menus: [Room::MENU_LINK]);
    $this->getJson(route('v1.lookups.buildings'))->assertOk();
    $this->getJson(route('v1.lookups.floors', ['building_id' => $building->id]))->assertOk();
    $this->getJson(route('v1.lookups.wards', ['floor_id' => $floor->id]))->assertOk();
    $this->getJson(route('v1.lookups.room-classes'))->assertOk();
    $this->getJson(route('v1.master-data.room-classes.options'))->assertOk();
    $this->getJson(route('v1.lookups.rooms'))->assertOk();
    $this->getJson(route('v1.master-data.rooms.index'))->assertOk();
    $this->postJson(route('v1.master-data.wards.store'), ['floor_id' => $floor->id, 'name' => 'Bangsal Illegal'])->assertForbidden();

    // Grup pemilik menu Kelas -> boleh lookup & quick-create Kelas, tetap 403 di CRUD Kamar
    Auth::signIn(User::factory()->create(), menus: [RoomClass::MENU_LINK]);
    $this->getJson(route('v1.lookups.room-classes'))->assertOk();
    $this->getJson(route('v1.master-data.room-classes.options'))->assertOk();
    $this->getJson(route('v1.master-data.rooms.index'))->assertForbidden();

    // Grup pemakai lookup Kamar (Bed) -> boleh baca lookup Kamar, tetap 403 di CRUD Kamar & lookup Gedung/Lantai/Bangsal/Kelas
    Auth::signIn(User::factory()->create(), menus: ['masterdata/bed/']);
    $this->getJson(route('v1.lookups.rooms'))->assertOk();
    $this->getJson(route('v1.lookups.wards'))->assertForbidden();
    $this->getJson(route('v1.lookups.room-classes'))->assertForbidden();
    $this->getJson(route('v1.master-data.rooms.index'))->assertForbidden();
    $this->getJson(route('v1.master-data.rooms.show', $room))->assertForbidden();
    $this->postJson(route('v1.master-data.rooms.store'), [
        'ward_id' => $ward->id,
        'room_class_id' => $roomClass->id,
        'name' => 'Kamar Illegal',
    ])->assertForbidden();
});

describe('Master Data Kamar', function () {
    beforeEach(fn () => Auth::signIn($this->staff, menus: [Room::MENU_LINK]));

    it('menambah, membaca, memperbarui penuh/parsial, memfilter, mengurutkan, mengganti status, dan quick-create kelas', function () {
        [$teratai, $terataiL1, $wardTeratai] = Editor::actAs(
            $this->staff->id,
            fn (): array => createRoomHierarchy('Gedung Teratai', 'Lantai 1', 'Bangsal Melati'),
        );
        [$mawar, $mawarL1, $wardMawar] = Editor::actAs(
            $this->staff->id,
            fn (): array => createRoomHierarchy('Gedung Mawar', 'Lantai 2', 'Bangsal Anggrek'),
        );
        [$vip, $kelas1] = Editor::actAs($this->staff->id, fn (): array => [
            createRoomClassRecord(['kode' => 'VIP', 'nama' => 'VIP']),
            createRoomClassRecord(['kode' => 'KLS-1', 'nama' => 'Kelas 1']),
        ]);

        // Dua bangsal berbeda boleh punya nama kamar yang sama ('Kamar 01')
        $createFirst = $this->postJson(route('v1.master-data.rooms.store'), [
            'ward_id' => $wardTeratai->id,
            'room_class_id' => $vip->id,
            'code' => '  KMR-01  ',
            'name' => '  Kamar 01  ',
            'description' => '  VIP Teratai 100%  ',
        ]);

        $createFirst->assertCreated()
            ->assertJsonPath('data.ward_id', $wardTeratai->id)
            ->assertJsonPath('data.ward.id', $wardTeratai->id)
            ->assertJsonPath('data.ward.floor.id', $terataiL1->id)
            ->assertJsonPath('data.ward.floor.building.name', 'Gedung Teratai')
            ->assertJsonPath('data.ward_display_name', 'Bangsal Melati (Lantai 1 - Gedung Teratai)')
            ->assertJsonPath('data.room_class_id', $vip->id)
            ->assertJsonPath('data.class_id', $vip->id)
            ->assertJsonPath('data.room_class.name', 'VIP')
            ->assertJsonPath('data.class.name', 'VIP')
            ->assertJsonPath('data.display_name', 'Kamar 01 - Bangsal Melati - VIP')
            ->assertJsonPath('data.room_table_display_name', 'Kamar 01 - Bangsal Melati')
            ->assertJsonPath('data.code', 'KMR-01')
            ->assertJsonPath('data.name', 'Kamar 01')
            ->assertJsonPath('data.description', 'VIP Teratai 100%')
            ->assertJsonPath('data.is_active', true);

        $firstId = (int) $createFirst->json('data.id');
        $rawFirst = DB::table('ref_kamar')->where('id', $firstId)->first();
        expect($rawFirst)->not->toBeNull()
            ->and($rawFirst->kode)->toBe('KMR-01')
            ->and((int) $rawFirst->id_user)->toBe($this->staff->id)
            ->and($rawFirst->deleted_at)->toBe(DeletedMarker::ZERO);

        // Mendukung alias class_id, kode opsional (null), dan is_active=false
        $createSecond = $this->postJson(route('v1.master-data.rooms.store'), [
            'ward_id' => $wardMawar->id,
            'class_id' => $kelas1->id,
            'name' => 'Kamar 01',
            'is_active' => false,
        ])->assertCreated()
            ->assertJsonPath('data.code', null)
            ->assertJsonPath('data.room_class.name', 'Kelas 1')
            ->assertJsonPath('data.ward_display_name', 'Bangsal Anggrek (Lantai 2 - Gedung Mawar)')
            ->assertJsonPath('data.is_active', false);

        $secondId = (int) $createSecond->json('data.id');

        // Quick-create kelas baru dari modal kamar & duplikat kelas -> 422
        $createClass = $this->postJson(route('v1.master-data.room-classes.store'), [
            'name' => '  Kelas   VVIP  ',
        ])->assertCreated()
            ->assertJsonPath('data.name', 'Kelas VVIP')
            ->assertJsonPath('data.is_active', true);

        $this->postJson(route('v1.master-data.room-classes.store'), [
            'name' => 'kelas vvip',
        ])->assertUnprocessable()->assertJsonValidationErrors(['name']);

        $this->getJson(route('v1.master-data.room-classes.options', ['search' => 'VVIP']))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', (int) $createClass->json('data.id'));

        // Pencarian dengan escape '%', pencarian relasional gedung/bangsal/kelas
        $this->getJson(route('v1.master-data.rooms.index', [
            'search' => '100%',
            'is_active' => 'true',
        ]))->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id', $firstId);

        $this->getJson(route('v1.master-data.rooms.index', [
            'search' => 'Mawar',
        ]))->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id', $secondId);

        $this->getJson(route('v1.master-data.rooms.index', [
            'search' => 'Kelas 1',
        ]))->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id', $secondId);

        // Filter building_id, floor_id, ward_id, room_class_id + sort legacy
        $this->getJson(route('v1.master-data.rooms.index', [
            'building_id' => $mawar->id,
            'floor_id' => $mawarL1->id,
            'ward_id' => $wardMawar->id,
            'room_class_id' => $kelas1->id,
            'is_active' => 'false',
            'sort_by' => 'name',
            'sort_desc' => '1',
        ]))->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id', $secondId);

        // Show
        $this->getJson(route('v1.master-data.rooms.show', $firstId))
            ->assertOk()
            ->assertJsonPath('data.name', 'Kamar 01')
            ->assertJsonPath('data.ward.floor.building.name', 'Gedung Teratai')
            ->assertJsonPath('data.room_class.name', 'VIP');

        // PATCH parsial menjaga deskripsi & kolom integrasi BPJS/SIRS/bed count tetap utuh
        DB::table('ref_kamar')->where('id', $firstId)->update([
            'status_update_aplicares' => 1,
            'total_bed' => 4,
            'total_bed_terpakai' => 2,
            'total_bed_kosong' => 2,
            'status_update_sirs' => 1,
        ]);

        $this->patchJson(route('v1.master-data.rooms.update', $firstId), [
            'name' => 'Kamar 01 VIP Revisi',
        ])->assertOk()
            ->assertJsonPath('data.name', 'Kamar 01 VIP Revisi')
            ->assertJsonPath('data.description', 'VIP Teratai 100%')
            ->assertJsonPath('data.code', 'KMR-01');

        $rawUpdated = DB::table('ref_kamar')->where('id', $firstId)->first();
        expect((int) $rawUpdated->status_update_aplicares)->toBe(1)
            ->and((int) $rawUpdated->total_bed)->toBe(4)
            ->and((int) $rawUpdated->total_bed_terpakai)->toBe(2)
            ->and((int) $rawUpdated->total_bed_kosong)->toBe(2)
            ->and((int) $rawUpdated->status_update_sirs)->toBe(1);

        // PUT mengosongkan kode dan deskripsi
        $this->putJson(route('v1.master-data.rooms.update', $firstId), [
            'ward_id' => $wardTeratai->id,
            'room_class_id' => $vip->id,
            'code' => '',
            'name' => 'Kamar 01 VIP',
            'description' => '   ',
        ])->assertOk()
            ->assertJsonPath('data.code', null)
            ->assertJsonPath('data.description', null);

        // Toggle status
        $this->patchJson(route('v1.master-data.rooms.status', $firstId), ['is_active' => false])
            ->assertOk()
            ->assertJsonPath('data.is_active', false);

        // Tetap bisa edit nama walau bangsal & kelas sebelumnya sekarang nonaktif (selama induk tidak diganti)
        $wardTeratai->update(['status' => ActiveFlag::Inactive]);
        $vip->update(['status' => ActiveFlag::Inactive]);
        $this->patchJson(route('v1.master-data.rooms.update', $firstId), ['name' => 'Kamar 01 Tetap'])
            ->assertOk()
            ->assertJsonPath('data.name', 'Kamar 01 Tetap');
    });

    it('menolak induk nonaktif, duplikat nama per bangsal, kode duplikat global, dan karakter non-latin1', function () {
        [, , $wardA] = Editor::actAs($this->staff->id, fn (): array => createRoomHierarchy('Gedung A', 'Lantai 1', 'Bangsal A'));
        [, , $wardB] = Editor::actAs($this->staff->id, fn (): array => createRoomHierarchy('Gedung B', 'Lantai 1', 'Bangsal B'));
        [$activeClass, $inactiveClass] = Editor::actAs($this->staff->id, fn (): array => [
            createRoomClassRecord(['kode' => 'KLS-1', 'nama' => 'Kelas 1']),
            createRoomClassRecord(['kode' => 'KLS-0', 'nama' => 'Kelas Nonaktif', 'status' => ActiveFlag::Inactive]),
        ]);

        $inactiveWard = Editor::actAs($this->staff->id, fn (): Ward => Ward::create([
            'id_lantai' => $wardA->id_lantai,
            'nama' => 'Bangsal Nonaktif',
            'status' => ActiveFlag::Inactive,
        ]));
        $deletedWard = Editor::actAs($this->staff->id, function () use ($wardA): Ward {
            $w = Ward::create([
                'id_lantai' => $wardA->id_lantai,
                'nama' => 'Bangsal Arsip',
                'status' => ActiveFlag::Active,
            ]);
            $w->delete();

            return $w;
        });

        // Bangsal & kelas nonaktif atau terhapus -> 422
        $this->postJson(route('v1.master-data.rooms.store'), [
            'ward_id' => $inactiveWard->id,
            'room_class_id' => $activeClass->id,
            'name' => 'Kamar 1',
        ])->assertUnprocessable()->assertJsonValidationErrors(['ward_id']);

        $this->postJson(route('v1.master-data.rooms.store'), [
            'ward_id' => $deletedWard->id,
            'room_class_id' => $activeClass->id,
            'name' => 'Kamar 1',
        ])->assertUnprocessable()->assertJsonValidationErrors(['ward_id']);

        $this->postJson(route('v1.master-data.rooms.store'), [
            'ward_id' => $wardA->id,
            'room_class_id' => $inactiveClass->id,
            'name' => 'Kamar 1',
        ])->assertUnprocessable()->assertJsonValidationErrors(['room_class_id']);

        Editor::actAs($this->staff->id, fn (): Room => createRoomRecord($wardA->id, $activeClass->id, [
            'kode' => 'KMR-001',
            'nama' => 'Kamar Anggrek',
        ]));

        // Duplikat nama case-insensitive pada bangsal sama -> 422
        $this->postJson(route('v1.master-data.rooms.store'), [
            'ward_id' => $wardA->id,
            'room_class_id' => $activeClass->id,
            'name' => 'kamar anggrek',
        ])->assertUnprocessable()->assertJsonValidationErrors(['name']);

        // Duplikat kode lintas bangsal (case-insensitive) -> 422
        $this->postJson(route('v1.master-data.rooms.store'), [
            'ward_id' => $wardB->id,
            'room_class_id' => $activeClass->id,
            'code' => 'kmr-001',
            'name' => 'Kamar Lain',
        ])->assertUnprocessable()->assertJsonValidationErrors(['code']);

        // Karakter di luar latin1 & panjang maksimum -> 422
        $this->postJson(route('v1.master-data.rooms.store'), [
            'ward_id' => $wardA->id,
            'room_class_id' => $activeClass->id,
            'code' => 'KODE-LEBIH-10',
            'name' => 'Kamar 🏥',
            'description' => 'Catatan emoji 🩺',
        ])->assertUnprocessable()->assertJsonValidationErrors(['code', 'name', 'description']);

        $this->postJson(route('v1.master-data.room-classes.store'), [
            'name' => str_repeat('A', 51),
        ])->assertUnprocessable()->assertJsonValidationErrors(['name']);
    });

    it('menghindari query N+1, menolak parameter list tidak valid, dan melindungi referensi bed/ruang saat arsip atau pindah bangsal', function () {
        ensureBedAndRuangTablesExist();

        [, , $wardA] = Editor::actAs($this->staff->id, fn (): array => createRoomHierarchy('Gedung 1', 'Lantai 1', 'Bangsal A'));
        [, , $wardB] = Editor::actAs($this->staff->id, fn (): array => createRoomHierarchy('Gedung 2', 'Lantai 1', 'Bangsal B'));
        $roomClass = Editor::actAs($this->staff->id, fn (): RoomClass => createRoomClassRecord(['nama' => 'Kelas 1']));

        Editor::actAs($this->staff->id, function () use ($wardA, $roomClass): void {
            for ($i = 1; $i <= 5; $i++) {
                createRoomRecord($wardA->id, $roomClass->id, ['nama' => "Kamar Index {$i}"]);
            }
        });

        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->getJson(route('v1.master-data.rooms.index', ['per_page' => 2]))->assertOk();
        $queriesSmall = count(DB::getQueryLog());

        DB::flushQueryLog();
        $this->getJson(route('v1.master-data.rooms.index', ['per_page' => 5]))->assertOk();
        $queriesLarge = count(DB::getQueryLog());
        DB::disableQueryLog();

        expect($queriesLarge)->toBe($queriesSmall);

        // Parameter list tidak valid -> 422
        $this->getJson(route('v1.master-data.rooms.index', ['per_page' => -1, 'sort' => 'invalid']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['per_page', 'sort']);

        $room = Editor::actAs($this->staff->id, fn (): Room => createRoomRecord($wardA->id, $roomClass->id, [
            'kode' => 'KMR-REF',
            'nama' => 'Kamar Terpakai',
        ]));

        $bedId = DB::table('ref_bed')->insertGetId([
            'id_kamar' => $room->id,
            'nama' => 'Bed 1',
            'status' => '1',
            'deleted_at' => DeletedMarker::ZERO,
        ]);

        // Terhalang ref_bed aktif -> tolak pindah bangsal & tolak arsip
        $this->putJson(route('v1.master-data.rooms.update', $room), [
            'ward_id' => $wardB->id,
            'room_class_id' => $roomClass->id,
            'name' => 'Kamar Terpakai',
        ])->assertUnprocessable()->assertJsonValidationErrors(['ward_id']);

        $this->deleteJson(route('v1.master-data.rooms.destroy', $room))
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Kamar masih digunakan pada data bed atau ruang. Gunakan kamar lain atau arsipkan bed terkait terlebih dahulu.');

        // Arsipkan ref_bed, tapi masih ada ref_ruang aktif (deleted_at NULL) -> tetap tolak hapus, pindah bangsal, dan ganti kelas
        DB::table('ref_bed')->where('id', $bedId)->update(['deleted_at' => '2026-12-07 10:00:00']);
        $otherClass = Editor::actAs($this->staff->id, fn (): RoomClass => createRoomClassRecord(['nama' => 'Kelas Baru']));
        $ruangId = DB::table('ref_ruang')->insertGetId([
            'id_bangsal' => $wardA->id,
            'id_kamar' => $room->id,
            'id_kelas' => $roomClass->id,
            'nama' => 'Ruang 1',
            'deleted_at' => null,
            'status' => 1,
            'id_user' => $this->staff->id,
        ]);

        $this->putJson(route('v1.master-data.rooms.update', $room), [
            'ward_id' => $wardA->id,
            'room_class_id' => $otherClass->id,
            'name' => 'Kamar Terpakai',
        ])->assertUnprocessable()->assertJsonValidationErrors(['room_class_id']);

        $this->deleteJson(route('v1.master-data.rooms.destroy', $room))->assertUnprocessable();

        // Arsipkan ref_ruang -> ganti kelas, pindah bangsal & arsip kamar berhasil
        DB::table('ref_ruang')->where('id_ruang', $ruangId)->update(['deleted_at' => '2026-12-07 10:05:00']);

        $this->putJson(route('v1.master-data.rooms.update', $room), [
            'ward_id' => $wardB->id,
            'room_class_id' => $otherClass->id,
            'name' => 'Kamar Terpakai',
        ])->assertOk()
            ->assertJsonPath('data.ward_id', $wardB->id)
            ->assertJsonPath('data.room_class_id', $otherClass->id);

        $this->deleteJson(route('v1.master-data.rooms.destroy', $room))->assertNoContent();

        expect(Room::query()->find($room->id))->toBeNull();
        $archived = Room::query()->withDeleted()->findOrFail($room->id);
        expect($archived->status)->toBe(ActiveFlag::Inactive)
            ->and($archived->isDeleted())->toBeTrue();
    });

    it('menyediakan lookup kamar aktif dengan konteks bangsal-kelas, filter berjenjang, paginasi, dan id terpilih', function () {
        [$teratai, $terataiL1, $wardTeratai] = Editor::actAs(
            $this->staff->id,
            fn (): array => createRoomHierarchy('Gedung Teratai', 'Lantai 1', 'Bangsal Melati'),
        );
        [$mawar, $mawarL1, $wardMawar] = Editor::actAs(
            $this->staff->id,
            fn (): array => createRoomHierarchy('Gedung Mawar', 'Lantai 2', 'Bangsal Anggrek'),
        );
        [$vip, $kelas1] = Editor::actAs($this->staff->id, fn (): array => [
            createRoomClassRecord(['kode' => 'VIP', 'nama' => 'VIP']),
            createRoomClassRecord(['kode' => 'KLS-1', 'nama' => 'Kelas 1']),
        ]);

        $activeA = Editor::actAs($this->staff->id, fn (): Room => createRoomRecord($wardTeratai->id, $vip->id, ['nama' => 'Kamar Alpha']));
        $activeB = Editor::actAs($this->staff->id, fn (): Room => createRoomRecord($wardMawar->id, $kelas1->id, ['nama' => 'Kamar Beta']));
        $inactive = Editor::actAs($this->staff->id, fn (): Room => createRoomRecord($wardTeratai->id, $vip->id, [
            'nama' => 'Kamar Nonaktif',
            'status' => ActiveFlag::Inactive,
        ]));
        $archived = Editor::actAs($this->staff->id, function () use ($wardTeratai, $vip): Room {
            $r = createRoomRecord($wardTeratai->id, $vip->id, ['nama' => 'Kamar Arsip']);
            $r->delete();

            return $r;
        });

        $this->getJson(route('v1.lookups.rooms'))
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.display_name', 'Kamar Alpha - Bangsal Melati - VIP')
            ->assertJsonPath('data.0.room_table_display_name', 'Kamar Alpha - Bangsal Melati')
            ->assertJsonPath('data.1.display_name', 'Kamar Beta - Bangsal Anggrek - Kelas 1');

        // Filter ward_id, building_id, floor_id, room_class_id
        $this->getJson(route('v1.lookups.rooms', ['ward_id' => $wardMawar->id]))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $activeB->id);

        $this->getJson(route('v1.lookups.rooms', [
            'building_id' => $teratai->id,
            'floor_id' => $terataiL1->id,
            'room_class_id' => $vip->id,
        ]))->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $activeA->id);

        // Paginasi halaman 2
        $this->getJson(route('v1.lookups.rooms', ['per_page' => 1, 'page' => 2]))
            ->assertOk()
            ->assertJsonPath('meta.total', 2)
            ->assertJsonPath('meta.last_page', 2)
            ->assertJsonPath('data.0.id', $activeB->id);

        // ids menyertakan kamar nonaktif terpilih tetapi mengecualikan yang terarsip
        $res = $this->getJson(route('v1.lookups.rooms', ['ids' => $inactive->id.','.$archived->id]))
            ->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonFragment(['id' => $inactive->id, 'is_active' => false]);

        expect(collect($res->json('data'))->pluck('id')->all())->not->toContain($archived->id);
    });
});
