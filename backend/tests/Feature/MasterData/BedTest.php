<?php

use App\Enums\ActiveFlag;
use App\Enums\DeletedMarker;
use App\Models\MasterData\Bed;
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

function createBedHierarchy(
    string $buildingName = 'Gedung Utama',
    string $floorName = 'Lantai 1',
    string $wardName = 'Bangsal Melati',
    string $roomName = 'Kamar Melati 1',
    string $className = 'VIP',
    ?string $roomCode = null,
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

    $roomClass = RoomClass::create([
        'kode' => null,
        'nama' => $className,
        'deskripsi' => 'Deskripsi kelas',
        'status' => ActiveFlag::Active,
    ]);

    $room = Room::create([
        'id_bangsal' => $ward->id,
        'id_kelas' => $roomClass->id,
        'kode' => $roomCode,
        'nama' => $roomName,
        'deskripsi' => 'Deskripsi kamar',
        'status' => ActiveFlag::Active,
    ]);

    return [$building, $floor, $ward, $roomClass, $room];
}

function createBedRecord(int $roomId, array $attributes = []): Bed
{
    return Bed::create([
        'id_kamar' => $roomId,
        'nama' => 'Bed '.uniqid(),
        'deskripsi' => 'Deskripsi bed uji',
        'status' => ActiveFlag::Active,
        ...$attributes,
    ]);
}

function ensureBedTransactionTablesExist(): void
{
    if (! Schema::hasTable('trx_bed')) {
        Schema::create('trx_bed', function (Blueprint $table) {
            $table->integer('id', true);
            $table->integer('id_visit')->nullable();
            $table->integer('id_bed');
            $table->dateTime('waktu_masuk_ranap')->nullable()->default(DeletedMarker::ZERO);
            $table->dateTime('waktu_keluar_ranap')->nullable()->default(DeletedMarker::ZERO);
            $table->enum('cek_ranap', ['Proses', 'Ranap', 'Keluar', 'Administrasi'])->nullable()->default('Proses');
            $table->string('cara_tiba', 100);
            $table->string('macam_kasus_trauma', 100);
            $table->enum('status', ['0', '1'])->default('1');
            $table->dateTime('deleted_at')->default(DeletedMarker::ZERO);
            $table->integer('id_user')->nullable();
        });
    }

    if (! Schema::hasTable('trx_assesment_pra_operasi')) {
        Schema::create('trx_assesment_pra_operasi', function (Blueprint $table) {
            $table->integer('id', true);
            $table->integer('id_bed')->nullable();
            $table->integer('status')->nullable()->default(1);
            $table->dateTime('deleted_at')->nullable();
        });
    }

    if (! Schema::hasTable('trx_jadwal_operasi')) {
        Schema::create('trx_jadwal_operasi', function (Blueprint $table) {
            $table->integer('id', true);
            $table->integer('id_bed')->nullable();
            $table->integer('status')->nullable()->default(1);
            $table->dateTime('deleted_at')->nullable();
        });
    }

    if (! Schema::hasTable('trx_pengawasan_pemulihan')) {
        Schema::create('trx_pengawasan_pemulihan', function (Blueprint $table) {
            $table->integer('id', true);
            $table->integer('id_bed')->nullable();
            $table->integer('status')->nullable()->default(1);
            $table->dateTime('deleted_at')->nullable();
        });
    }
}

beforeEach(function () {
    $this->staff = User::factory()->create();
});

it('mengatur izin CRUD Bed, lookup Kamar, dan lookup Bed berdasarkan izin menu', function () {
    [$building, $floor, $ward, $roomClass, $room, $bed] = Editor::actAs($this->staff->id, function (): array {
        [$b, $f, $w, $rc, $r] = createBedHierarchy();
        $bed = createBedRecord($r->id, ['nama' => 'Bed 01']);

        return [$b, $f, $w, $rc, $r, $bed];
    });

    // Tamu -> 401
    $this->getJson(route('v1.master-data.beds.index'))->assertUnauthorized();
    $this->postJson(route('v1.master-data.beds.store'), ['room_id' => $room->id, 'name' => 'Bed Baru'])->assertUnauthorized();
    $this->getJson(route('v1.lookups.beds'))->assertUnauthorized();

    // Grup tanpa izin Bed maupun Kamar -> 403 di CRUD Bed & lookup Bed
    Auth::signIn($this->staff, menus: ['masterdata/poliklinik/']);
    $this->getJson(route('v1.master-data.beds.index'))->assertForbidden();
    $this->getJson(route('v1.master-data.beds.show', $bed))->assertForbidden();
    $this->postJson(route('v1.master-data.beds.store'), ['room_id' => $room->id, 'name' => 'Bed Baru'])->assertForbidden();
    $this->putJson(route('v1.master-data.beds.update', $bed), ['room_id' => $room->id, 'name' => 'Bed Edit'])->assertForbidden();
    $this->patchJson(route('v1.master-data.beds.status', $bed), ['is_active' => false])->assertForbidden();
    $this->deleteJson(route('v1.master-data.beds.destroy', $bed))->assertForbidden();
    $this->getJson(route('v1.lookups.beds'))->assertForbidden();

    // Grup pemilik menu Kamar -> bisa lookup Kamar, tetap 403 di CRUD Bed & lookup Bed
    Auth::signIn(User::factory()->create(), menus: [Room::MENU_LINK]);
    $this->getJson(route('v1.lookups.rooms'))->assertOk();
    $this->getJson(route('v1.lookups.beds'))->assertForbidden();
    $this->getJson(route('v1.master-data.beds.index'))->assertForbidden();
    $this->postJson(route('v1.master-data.beds.store'), ['room_id' => $room->id, 'name' => 'Bed Illegal'])->assertForbidden();

    // Grup pemilik menu Bed -> boleh lookup Kamar, CRUD Bed, dan lookup Bed; tetap 403 di CRUD Kamar & lookup lain
    Auth::signIn(User::factory()->create(), menus: [Bed::MENU_LINK]);
    $this->getJson(route('v1.lookups.rooms'))->assertOk();
    $this->getJson(route('v1.lookups.beds'))->assertOk();
    $this->getJson(route('v1.master-data.beds.index'))->assertOk();
    $this->getJson(route('v1.lookups.wards'))->assertForbidden();
    $this->getJson(route('v1.lookups.room-classes'))->assertForbidden();
    $this->postJson(route('v1.master-data.rooms.store'), [
        'ward_id' => $ward->id,
        'room_class_id' => $roomClass->id,
        'name' => 'Kamar Illegal',
    ])->assertForbidden();
});

describe('Master Data Bed', function () {
    beforeEach(fn () => Auth::signIn($this->staff, menus: [Bed::MENU_LINK]));

    it('membuat bed dengan nama yang sama di kamar berbeda dan mencatat audit', function () {
        [, , , , $roomTeratai] = Editor::actAs(
            $this->staff->id,
            fn (): array => createBedHierarchy('Gedung Teratai', 'Lantai 1', 'Bangsal Melati', 'Kamar 01', 'VIP', 'KMR-01'),
        );
        [, , , , $roomMawar] = Editor::actAs(
            $this->staff->id,
            fn (): array => createBedHierarchy('Gedung Mawar', 'Lantai 2', 'Bangsal Anggrek', 'Kamar 02', 'Kelas 1', 'KMR-02'),
        );

        // Dua kamar berbeda boleh memiliki nama bed yang sama ('Bed 01')
        $createFirst = $this->postJson(route('v1.master-data.beds.store'), [
            'room_id' => $roomTeratai->id,
            'name' => '  Bed 01  ',
            'description' => '  Bed VIP 100% dekat jendela  ',
        ]);

        $createFirst->assertCreated()
            ->assertJsonPath('data.room_id', $roomTeratai->id)
            ->assertJsonPath('data.room.id', $roomTeratai->id)
            ->assertJsonPath('data.room.ward.name', 'Bangsal Melati')
            ->assertJsonPath('data.room.room_class.name', 'VIP')
            ->assertJsonPath('data.room.class.name', 'VIP')
            ->assertJsonPath('data.room_table_display_name', 'Kamar 01 - Bangsal Melati')
            ->assertJsonPath('data.display_name', 'Bed 01 (Kamar 01 - Bangsal Melati)')
            ->assertJsonPath('data.name', 'Bed 01')
            ->assertJsonPath('data.description', 'Bed VIP 100% dekat jendela')
            ->assertJsonPath('data.availability', 'kosong')
            ->assertJsonPath('data.is_active', true);

        $firstId = (int) $createFirst->json('data.id');
        $rawFirst = DB::table('ref_bed')->where('id', $firstId)->first();
        expect($rawFirst)->not->toBeNull()
            ->and($rawFirst->tersedia)->toBe('kosong')
            ->and((int) $rawFirst->id_user)->toBe($this->staff->id)
            ->and($rawFirst->deleted_at)->toBe(DeletedMarker::ZERO);

        $this->postJson(route('v1.master-data.beds.store'), [
            'room_id' => $roomMawar->id,
            'name' => 'Bed 01',
            'is_active' => false,
        ])->assertCreated()
            ->assertJsonPath('data.room_table_display_name', 'Kamar 02 - Bangsal Anggrek')
            ->assertJsonPath('data.room.room_class.name', 'Kelas 1')
            ->assertJsonPath('data.description', null)
            ->assertJsonPath('data.is_active', false);
    });

    it('menampilkan detail dan hierarki kamar dari bed', function () {
        [, , , , $roomTeratai] = Editor::actAs(
            $this->staff->id,
            fn (): array => createBedHierarchy('Gedung Teratai', 'Lantai 1', 'Bangsal Melati', 'Kamar 01', 'VIP', 'KMR-01'),
        );
        $firstId = Editor::actAs($this->staff->id, fn (): int => createBedRecord($roomTeratai->id, [
            'nama' => 'Bed 01',
            'deskripsi' => 'Bed VIP 100% dekat jendela',
        ])->id);

        // Show
        $this->getJson(route('v1.master-data.beds.show', $firstId))
            ->assertOk()
            ->assertJsonPath('data.name', 'Bed 01')
            ->assertJsonPath('data.room.ward.floor.building.name', 'Gedung Teratai')
            ->assertJsonPath('data.room.room_class.name', 'VIP');
    });

    it('mencari wildcard literal dan atribut kamar', function () {
        [, , , , $roomTeratai] = Editor::actAs(
            $this->staff->id,
            fn (): array => createBedHierarchy('Gedung Teratai', 'Lantai 1', 'Bangsal Melati', 'Kamar 01', 'VIP', 'KMR-01'),
        );
        [, , , , $roomMawar] = Editor::actAs(
            $this->staff->id,
            fn (): array => createBedHierarchy('Gedung Mawar', 'Lantai 2', 'Bangsal Anggrek', 'Kamar 02', 'Kelas 1', 'KMR-02'),
        );
        $firstId = Editor::actAs($this->staff->id, fn (): int => createBedRecord($roomTeratai->id, [
            'nama' => 'Bed 01',
            'deskripsi' => 'Bed VIP 100% dekat jendela',
        ])->id);
        $secondId = Editor::actAs($this->staff->id, fn (): int => createBedRecord($roomMawar->id, [
            'nama' => 'Bed 02',
            'status' => ActiveFlag::Inactive,
        ])->id);

        // Pencarian escape '%', dan pencarian relasional nama kamar/kode/bangsal/kelas/gedung
        $this->getJson(route('v1.master-data.beds.index', [
            'search' => '100%',
            'is_active' => 'true',
        ]))->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id', $firstId);

        $this->getJson(route('v1.master-data.beds.index', ['search' => 'KMR-02']))
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id', $secondId);

        $this->getJson(route('v1.master-data.beds.index', ['search' => 'Kelas 1']))
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id', $secondId);
    });

    it('memfilter bed berdasarkan hierarki, ketersediaan dan status', function () {
        [$mawar, $mawarL2, $wardMawar, $kelas1, $roomMawar] = Editor::actAs(
            $this->staff->id,
            fn (): array => createBedHierarchy('Gedung Mawar', 'Lantai 2', 'Bangsal Anggrek', 'Kamar 02', 'Kelas 1', 'KMR-02'),
        );
        $secondId = Editor::actAs($this->staff->id, fn (): int => createBedRecord($roomMawar->id, [
            'nama' => 'Bed 02',
            'status' => ActiveFlag::Inactive,
        ])->id);

        // Filter berjenjang building_id, floor_id, ward_id, room_id, room_class_id + availability + sort legacy
        DB::table('ref_bed')->where('id', $secondId)->update(['tersedia' => 'terpakai']);

        $this->getJson(route('v1.master-data.beds.index', [
            'building_id' => $mawar->id,
            'floor_id' => $mawarL2->id,
            'ward_id' => $wardMawar->id,
            'room_id' => $roomMawar->id,
            'room_class_id' => $kelas1->id,
            'availability' => 'terpakai',
            'is_active' => 'false',
            'sort_by' => 'name',
            'sort_desc' => '1',
        ]))->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id', $secondId);
    });

    it('mengurutkan bed menurun berdasarkan nama', function () {
        [, , , , $roomTeratai] = Editor::actAs(
            $this->staff->id,
            fn (): array => createBedHierarchy('Gedung Teratai', 'Lantai 1', 'Bangsal Melati', 'Kamar 01', 'VIP', 'KMR-01'),
        );
        $firstId = Editor::actAs($this->staff->id, fn (): int => createBedRecord($roomTeratai->id, [
            'nama' => 'Bed 01',
            'deskripsi' => 'Bed VIP 100% dekat jendela',
        ])->id);

        $secondId = Editor::actAs($this->staff->id, fn (): int => createBedRecord($roomTeratai->id, ['nama' => 'Bed 02'])->id);

        $this->getJson(route('v1.master-data.beds.index', ['sort_by' => 'name', 'sort_desc' => '1']))
            ->assertOk()
            ->assertJsonPath('data.0.id', $secondId)
            ->assertJsonPath('data.1.id', $firstId);
    });

    it('menjaga deskripsi dan ketersediaan operasional saat PATCH', function () {
        [, , , , $roomTeratai] = Editor::actAs(
            $this->staff->id,
            fn (): array => createBedHierarchy('Gedung Teratai', 'Lantai 1', 'Bangsal Melati', 'Kamar 01', 'VIP', 'KMR-01'),
        );
        $firstId = Editor::actAs($this->staff->id, fn (): int => createBedRecord($roomTeratai->id, [
            'nama' => 'Bed 01',
            'deskripsi' => 'Bed VIP 100% dekat jendela',
        ])->id);

        // PATCH parsial menjaga deskripsi & kolom operasional tersedia ('terpakai') tetap utuh
        DB::table('ref_bed')->where('id', $firstId)->update(['tersedia' => 'terpakai']);

        $this->patchJson(route('v1.master-data.beds.update', $firstId), [
            'name' => 'Bed 01 VIP Revisi',
        ])->assertOk()
            ->assertJsonPath('data.name', 'Bed 01 VIP Revisi')
            ->assertJsonPath('data.description', 'Bed VIP 100% dekat jendela')
            ->assertJsonPath('data.availability', 'terpakai');
    });

    it('mengosongkan deskripsi tanpa mengubah ketersediaan saat PUT', function () {
        [, , , , $roomTeratai] = Editor::actAs(
            $this->staff->id,
            fn (): array => createBedHierarchy('Gedung Teratai', 'Lantai 1', 'Bangsal Melati', 'Kamar 01', 'VIP', 'KMR-01'),
        );
        $firstId = Editor::actAs($this->staff->id, fn (): int => createBedRecord($roomTeratai->id, [
            'nama' => 'Bed 01',
            'deskripsi' => 'Bed VIP 100% dekat jendela',
        ])->id);

        DB::table('ref_bed')->where('id', $firstId)->update(['tersedia' => 'terpakai']);

        // PUT mengosongkan deskripsi tanpa menimpa tersedia
        $this->putJson(route('v1.master-data.beds.update', $firstId), [
            'room_id' => $roomTeratai->id,
            'name' => 'Bed 01 VIP',
            'description' => '   ',
        ])->assertOk()
            ->assertJsonPath('data.description', null)
            ->assertJsonPath('data.availability', 'terpakai');
    });

    it('mengubah status bed', function () {
        [, , , , $roomTeratai] = Editor::actAs(
            $this->staff->id,
            fn (): array => createBedHierarchy('Gedung Teratai', 'Lantai 1', 'Bangsal Melati', 'Kamar 01', 'VIP', 'KMR-01'),
        );
        $firstId = Editor::actAs($this->staff->id, fn (): int => createBedRecord($roomTeratai->id, [
            'nama' => 'Bed 01',
            'deskripsi' => 'Bed VIP 100% dekat jendela',
        ])->id);

        // Toggle status
        $this->patchJson(route('v1.master-data.beds.status', $firstId), ['is_active' => false])
            ->assertOk()
            ->assertJsonPath('data.is_active', false);
    });

    it('mengizinkan edit atribut ketika kamar lama nonaktif', function () {
        [, , , , $roomTeratai] = Editor::actAs(
            $this->staff->id,
            fn (): array => createBedHierarchy('Gedung Teratai', 'Lantai 1', 'Bangsal Melati', 'Kamar 01', 'VIP', 'KMR-01'),
        );
        $firstId = Editor::actAs($this->staff->id, fn (): int => createBedRecord($roomTeratai->id, [
            'nama' => 'Bed 01',
            'deskripsi' => 'Bed VIP 100% dekat jendela',
        ])->id);

        // Tetap bisa edit nama walau kamar sebelumnya nonaktif (selama room_id tidak diganti)
        $roomTeratai->update(['status' => ActiveFlag::Inactive]);
        $this->patchJson(route('v1.master-data.beds.update', $firstId), ['name' => 'Bed 01 Tetap'])
            ->assertOk()
            ->assertJsonPath('data.name', 'Bed 01 Tetap');
    });

    it('menolak kamar nonaktif atau terhapus, duplikat nama dalam kamar yang sama, dan karakter non-latin1', function () {
        [, , $ward, $roomClass, $activeRoom] = Editor::actAs(
            $this->staff->id,
            fn (): array => createBedHierarchy('Gedung A', 'Lantai 1', 'Bangsal A', 'Kamar A', 'VIP'),
        );

        $inactiveRoom = Editor::actAs($this->staff->id, fn (): Room => Room::create([
            'id_bangsal' => $ward->id,
            'id_kelas' => $roomClass->id,
            'nama' => 'Kamar Nonaktif',
            'status' => ActiveFlag::Inactive,
        ]));

        $deletedRoom = Editor::actAs($this->staff->id, function () use ($ward, $roomClass): Room {
            $r = Room::create([
                'id_bangsal' => $ward->id,
                'id_kelas' => $roomClass->id,
                'nama' => 'Kamar Arsip',
                'status' => ActiveFlag::Active,
            ]);
            $r->delete();

            return $r;
        });

        // Kamar nonaktif atau terhapus -> 422
        $this->postJson(route('v1.master-data.beds.store'), [
            'room_id' => $inactiveRoom->id,
            'name' => 'Bed 1',
        ])->assertUnprocessable()->assertJsonValidationErrors(['room_id']);

        $this->postJson(route('v1.master-data.beds.store'), [
            'room_id' => $deletedRoom->id,
            'name' => 'Bed 1',
        ])->assertUnprocessable()->assertJsonValidationErrors(['room_id']);

        Editor::actAs($this->staff->id, fn (): Bed => createBedRecord($activeRoom->id, ['nama' => 'Bed Anggrek']));

        // Duplikat nama case-insensitive pada kamar sama -> 422
        $this->postJson(route('v1.master-data.beds.store'), [
            'room_id' => $activeRoom->id,
            'name' => 'bed anggrek',
        ])->assertUnprocessable()->assertJsonValidationErrors(['name']);

        // Karakter non-latin1 & panjang nama melebihi 100 -> 422
        $this->postJson(route('v1.master-data.beds.store'), [
            'room_id' => $activeRoom->id,
            'name' => str_repeat('B', 101),
            'description' => 'Catatan emoji 🛏️',
        ])->assertUnprocessable()->assertJsonValidationErrors(['name', 'description']);

        $this->postJson(route('v1.master-data.beds.store'), [
            'room_id' => $activeRoom->id,
            'name' => 'Bed 🛏️',
        ])->assertUnprocessable()->assertJsonValidationErrors(['name']);
    });

    it('menghindari query N+1, menolak parameter list tidak valid, dan melindungi referensi transaksi sebelum pindah kamar atau arsip', function () {
        ensureBedTransactionTablesExist();

        [, , , , $roomA] = Editor::actAs($this->staff->id, fn (): array => createBedHierarchy('Gedung 1', 'Lantai 1', 'Bangsal 1', 'Kamar 1', 'VIP'));
        [, , , , $roomB] = Editor::actAs($this->staff->id, fn (): array => createBedHierarchy('Gedung 2', 'Lantai 1', 'Bangsal 2', 'Kamar 2', 'Kelas 1'));

        Editor::actAs($this->staff->id, function () use ($roomA): void {
            for ($i = 1; $i <= 5; $i++) {
                createBedRecord($roomA->id, ['nama' => "Bed Index {$i}"]);
            }
        });

        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->getJson(route('v1.master-data.beds.index', ['per_page' => 2]))->assertOk();
        $queriesSmall = count(DB::getQueryLog());

        DB::flushQueryLog();
        $this->getJson(route('v1.master-data.beds.index', ['per_page' => 5]))->assertOk();
        $queriesLarge = count(DB::getQueryLog());
        DB::disableQueryLog();

        expect($queriesLarge)->toBe($queriesSmall);

        // Parameter list tidak valid -> 422
        $this->getJson(route('v1.master-data.beds.index', ['per_page' => -1, 'sort' => 'invalid']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['per_page', 'sort']);

        $bed = Editor::actAs($this->staff->id, fn (): Bed => createBedRecord($roomA->id, ['nama' => 'Bed Terpakai']));

        // 1. Terhalang trx_bed aktif (ZeroDate) -> tolak pindah kamar & tolak arsip
        $trxBedId = DB::table('trx_bed')->insertGetId([
            'id_visit' => 1,
            'id_bed' => $bed->id,
            'cara_tiba' => 'Datang Sendiri',
            'macam_kasus_trauma' => 'Non Trauma',
            'status' => '1',
            'deleted_at' => DeletedMarker::ZERO,
            'id_user' => $this->staff->id,
        ]);

        $this->putJson(route('v1.master-data.beds.update', $bed), [
            'room_id' => $roomB->id,
            'name' => 'Bed Terpakai',
        ])->assertUnprocessable()->assertJsonValidationErrors(['room_id']);

        $this->deleteJson(route('v1.master-data.beds.destroy', $bed))
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Bed masih digunakan pada transaksi rawat inap atau jadwal operasi dan tidak dapat diarsipkan.');

        // 2. Arsipkan trx_bed, tetapi ada trx_jadwal_operasi aktif (NULL) -> tetap tolak
        DB::table('trx_bed')->where('id', $trxBedId)->update(['deleted_at' => '2026-12-07 10:00:00']);
        $jadwalId = DB::table('trx_jadwal_operasi')->insertGetId([
            'id_bed' => $bed->id,
            'status' => 1,
            'deleted_at' => null,
        ]);

        $this->deleteJson(route('v1.master-data.beds.destroy', $bed))->assertUnprocessable();

        // 3. Arsipkan trx_jadwal_operasi, tetapi ada trx_assesment_pra_operasi aktif -> tetap tolak
        DB::table('trx_jadwal_operasi')->where('id', $jadwalId)->update(['deleted_at' => '2026-12-07 10:05:00']);
        $praOpId = DB::table('trx_assesment_pra_operasi')->insertGetId([
            'id_bed' => $bed->id,
            'status' => 1,
            'deleted_at' => null,
        ]);

        $this->deleteJson(route('v1.master-data.beds.destroy', $bed))->assertUnprocessable();

        // 4. Arsipkan trx_assesment_pra_operasi, tetapi ada trx_pengawasan_pemulihan aktif -> tetap tolak
        DB::table('trx_assesment_pra_operasi')->where('id', $praOpId)->update(['deleted_at' => '2026-12-07 10:06:00']);
        $pemulihanId = DB::table('trx_pengawasan_pemulihan')->insertGetId([
            'id_bed' => $bed->id,
            'status' => 1,
            'deleted_at' => null,
        ]);

        $this->deleteJson(route('v1.master-data.beds.destroy', $bed))->assertUnprocessable();

        // Setelah semua transaksi diarsipkan -> pindah kamar & arsip bed berhasil
        DB::table('trx_pengawasan_pemulihan')->where('id', $pemulihanId)->update(['deleted_at' => '2026-12-07 10:07:00']);

        $this->putJson(route('v1.master-data.beds.update', $bed), [
            'room_id' => $roomB->id,
            'name' => 'Bed Terpakai',
        ])->assertOk()
            ->assertJsonPath('data.room_id', $roomB->id);

        $this->deleteJson(route('v1.master-data.beds.destroy', $bed))->assertNoContent();

        expect(Bed::query()->find($bed->id))->toBeNull();
        $archived = Bed::query()->withDeleted()->findOrFail($bed->id);
        expect($archived->status)->toBe(ActiveFlag::Inactive)
            ->and($archived->isDeleted())->toBeTrue();
    });

    it('menyediakan lookup bed aktif dengan konteks kamar, filter berjenjang, paginasi, dan id terpilih', function () {
        [$teratai, $terataiL1, $wardTeratai, $vip, $roomTeratai] = Editor::actAs(
            $this->staff->id,
            fn (): array => createBedHierarchy('Gedung Teratai', 'Lantai 1', 'Bangsal Melati', 'Kamar 01', 'VIP'),
        );
        [$mawar, $mawarL2, $wardMawar, $kelas1, $roomMawar] = Editor::actAs(
            $this->staff->id,
            fn (): array => createBedHierarchy('Gedung Mawar', 'Lantai 2', 'Bangsal Anggrek', 'Kamar 02', 'Kelas 1'),
        );

        $activeA = Editor::actAs($this->staff->id, fn (): Bed => createBedRecord($roomTeratai->id, ['nama' => 'Bed Alpha']));
        $activeB = Editor::actAs($this->staff->id, fn (): Bed => createBedRecord($roomMawar->id, ['nama' => 'Bed Beta']));
        $inactive = Editor::actAs($this->staff->id, fn (): Bed => createBedRecord($roomTeratai->id, [
            'nama' => 'Bed Nonaktif',
            'status' => ActiveFlag::Inactive,
        ]));
        $archived = Editor::actAs($this->staff->id, function () use ($roomTeratai): Bed {
            $b = createBedRecord($roomTeratai->id, ['nama' => 'Bed Arsip']);
            $b->delete();

            return $b;
        });

        $this->getJson(route('v1.lookups.beds'))
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.display_name', 'Bed Alpha (Kamar 01 - Bangsal Melati)')
            ->assertJsonPath('data.1.display_name', 'Bed Beta (Kamar 02 - Bangsal Anggrek)');

        // Filter room_id, building_id, floor_id, ward_id, room_class_id
        $this->getJson(route('v1.lookups.beds', ['room_id' => $roomMawar->id]))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $activeB->id);

        $this->getJson(route('v1.lookups.beds', [
            'building_id' => $teratai->id,
            'floor_id' => $terataiL1->id,
            'ward_id' => $wardTeratai->id,
            'room_class_id' => $vip->id,
        ]))->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $activeA->id);

        // Paginasi halaman 2
        $this->getJson(route('v1.lookups.beds', ['per_page' => 1, 'page' => 2]))
            ->assertOk()
            ->assertJsonPath('meta.total', 2)
            ->assertJsonPath('meta.last_page', 2)
            ->assertJsonPath('data.0.id', $activeB->id);

        // ids menyertakan bed nonaktif terpilih tetapi mengecualikan yang terarsip
        $res = $this->getJson(route('v1.lookups.beds', ['ids' => $inactive->id.','.$archived->id]))
            ->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonFragment(['id' => $inactive->id, 'is_active' => false]);

        expect(collect($res->json('data'))->pluck('id')->all())->not->toContain($archived->id);
    });

    it('mengecualikan bed bertransaksi ranap aktif, bed dengan induk nonaktif, serta menyamakan makna ketersediaan NULL di daftar, detail, dan lookup', function () {
        ensureBedTransactionTablesExist();

        [$buildingA, $floorA, $wardA, $vip, $roomA] = Editor::actAs(
            $this->staff->id,
            fn (): array => createBedHierarchy('Gedung Operasional', 'Lantai 1', 'Bangsal Operasional', 'Kamar Ops 1', 'VIP'),
        );
        [, , $wardInactiveParent, , $roomUnderInactiveWard] = Editor::actAs(
            $this->staff->id,
            fn (): array => createBedHierarchy('Gedung Induk Nonaktif', 'Lantai 1', 'Bangsal Nonaktif Induk', 'Kamar Anak Nonaktif', 'VIP'),
        );

        $bedRanap = Editor::actAs($this->staff->id, fn (): Bed => createBedRecord($roomA->id, ['nama' => 'Bed Ranap Berjalan']));
        $bedNullTersedia = Editor::actAs($this->staff->id, fn (): Bed => createBedRecord($roomA->id, ['nama' => 'Bed Tersedia NULL']));
        DB::table('ref_bed')->where('id', $bedNullTersedia->id)->update(['tersedia' => null]);

        $bedInInactiveRoom = Editor::actAs($this->staff->id, fn (): Bed => createBedRecord($roomUnderInactiveWard->id, ['nama' => 'Bed Kamar Nonaktif']));

        // P1: Transaksi rawat inap aktif (cek_ranap=Ranap) walaupun ref_bed.tersedia='kosong'
        $trxId = DB::table('trx_bed')->insertGetId([
            'id_visit' => 99,
            'id_bed' => $bedRanap->id,
            'cek_ranap' => 'Ranap',
            'waktu_masuk_ranap' => '2026-12-07 08:00:00',
            'waktu_keluar_ranap' => DeletedMarker::ZERO,
            'cara_tiba' => 'IGD',
            'macam_kasus_trauma' => 'Non Trauma',
            'status' => '1',
            'deleted_at' => DeletedMarker::ZERO,
            'id_user' => $this->staff->id,
        ]);

        // P2: Nonaktifkan kamar untuk $bedInInactiveRoom, dan nonaktifkan bangsal sementara kamar lain masih aktif
        Room::query()->whereKey($roomUnderInactiveWard->id)->update(['status' => ActiveFlag::Inactive]);

        [$buildingB, , $wardToDisable, , $activeRoomUnderDisabledWard] = Editor::actAs(
            $this->staff->id,
            fn (): array => createBedHierarchy('Gedung B', 'Lantai 1', 'Bangsal Akan Nonaktif', 'Kamar Aktif Bangsal Nonaktif', 'VIP'),
        );
        $bedUnderDisabledWard = Editor::actAs($this->staff->id, fn (): Bed => createBedRecord($activeRoomUnderDisabledWard->id, ['nama' => 'Bed Bangsal Nonaktif']));
        $wardToDisable->update(['status' => ActiveFlag::Inactive]);

        // P2 store: Menambah bed di kamar aktif yang bangsalnya nonaktif harus ditolak 422
        $this->postJson(route('v1.master-data.beds.store'), [
            'room_id' => $activeRoomUnderDisabledWard->id,
            'name' => 'Bed Tidak Sah',
        ])->assertUnprocessable()->assertJsonValidationErrors(['room_id']);

        // P1 + P2 + P3 lookup kosong: hanya $bedNullTersedia yang kembali sebagai kosong
        $lookupEmpty = $this->getJson(route('v1.lookups.beds', ['availability' => 'kosong']))
            ->assertOk();
        $emptyIds = collect($lookupEmpty->json('data'))->pluck('id')->all();

        expect($emptyIds)->toContain($bedNullTersedia->id)
            ->and($emptyIds)->not->toContain($bedRanap->id)
            ->and($emptyIds)->not->toContain($bedInInactiveRoom->id)
            ->and($emptyIds)->not->toContain($bedUnderDisabledWard->id);

        // P3: Detail, daftar terfilter availability=kosong, dan lookup semuanya mengembalikan availability='kosong' untuk NULL
        $this->getJson(route('v1.master-data.beds.show', $bedNullTersedia->id))
            ->assertOk()
            ->assertJsonPath('data.availability', 'kosong');

        $listEmpty = $this->getJson(route('v1.master-data.beds.index', ['availability' => 'kosong']))
            ->assertOk();
        expect(collect($listEmpty->json('data'))->pluck('id')->all())->toContain($bedNullTersedia->id)
            ->and(collect($listEmpty->json('data'))->pluck('id')->all())->not->toContain($bedRanap->id);

        // Lookup availability=terpakai dan detail menampilkan $bedRanap sebagai terpakai
        $this->getJson(route('v1.master-data.beds.show', $bedRanap->id))
            ->assertOk()
            ->assertJsonPath('data.availability', 'terpakai');
        $lookupOccupied = $this->getJson(route('v1.lookups.beds', ['availability' => 'terpakai']))
            ->assertOk();
        expect(collect($lookupOccupied->json('data'))->pluck('id')->all())->toContain($bedRanap->id);

        // P1: Setelah pasien keluar (cek_ranap='Keluar'), bed kembali ditawarkan sebagai kosong
        DB::table('trx_bed')->where('id', $trxId)->update([
            'cek_ranap' => 'Keluar',
            'waktu_keluar_ranap' => '2026-12-07 12:00:00',
        ]);

        $lookupAfterCheckout = $this->getJson(route('v1.lookups.beds', ['availability' => 'kosong']))
            ->assertOk();
        expect(collect($lookupAfterCheckout->json('data'))->pluck('id')->all())->toContain($bedRanap->id);
    });
});
