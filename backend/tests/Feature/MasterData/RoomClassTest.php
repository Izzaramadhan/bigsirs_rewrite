<?php

use App\Enums\ActiveFlag;
use App\Enums\DeletedMarker;
use App\Models\MasterData\Room;
use App\Models\MasterData\RoomClass;
use App\Models\User;
use App\Support\Editor;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Support\Auth;

function ensureRoomClassRefTablesExist(): void
{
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

it('mengatur izin CRUD Kelas dan akses lookup bagi Kamar sesuai izin menu', function () {
    $roomClass = Editor::actAs($this->staff->id, fn (): RoomClass => RoomClass::create([
        'kode' => 'KL1',
        'nama' => 'Kelas 1',
        'harga' => 150000,
        'status' => ActiveFlag::Active,
    ]));

    // Tamu -> 401
    $this->getJson(route('v1.master-data.room-classes.index'))->assertUnauthorized();
    $this->postJson(route('v1.master-data.room-classes.store'), ['name' => 'Kelas Baru'])->assertUnauthorized();
    $this->getJson(route('v1.lookups.room-classes'))->assertUnauthorized();

    // Grup tanpa izin Kelas maupun Kamar -> 403 di CRUD & lookup Kelas
    Auth::signIn($this->staff, menus: ['masterdata/poliklinik/']);
    $this->getJson(route('v1.master-data.room-classes.index'))->assertForbidden();
    $this->getJson(route('v1.master-data.room-classes.show', $roomClass))->assertForbidden();
    $this->postJson(route('v1.master-data.room-classes.store'), ['name' => 'Kelas Baru'])->assertForbidden();
    $this->putJson(route('v1.master-data.room-classes.update', $roomClass), ['name' => 'Kelas Edit'])->assertForbidden();
    $this->patchJson(route('v1.master-data.room-classes.status', $roomClass), ['is_active' => false])->assertForbidden();
    $this->deleteJson(route('v1.master-data.room-classes.destroy', $roomClass))->assertForbidden();
    $this->getJson(route('v1.lookups.room-classes'))->assertForbidden();

    // Grup pemakai menu Kamar -> boleh lookup & quick-create Kelas, tetap 403 di daftar/show/update/status/hapus Kelas
    Auth::signIn(User::factory()->create(), menus: [Room::MENU_LINK]);
    $this->getJson(route('v1.lookups.room-classes'))->assertOk();
    $this->getJson(route('v1.master-data.room-classes.options'))->assertOk();
    $this->postJson(route('v1.master-data.room-classes.store'), ['name' => 'Quick Kelas'])->assertCreated();
    $this->getJson(route('v1.master-data.room-classes.index'))->assertForbidden();
    $this->getJson(route('v1.master-data.room-classes.show', $roomClass))->assertForbidden();
    $this->putJson(route('v1.master-data.room-classes.update', $roomClass), ['name' => 'Illegal Edit'])->assertForbidden();
    $this->patchJson(route('v1.master-data.room-classes.status', $roomClass), ['is_active' => false])->assertForbidden();
    $this->deleteJson(route('v1.master-data.room-classes.destroy', $roomClass))->assertForbidden();

    // Grup pemilik menu Kelas -> akses penuh CRUD & lookup Kelas
    Auth::signIn(User::factory()->create(), menus: [RoomClass::MENU_LINK]);
    $this->getJson(route('v1.master-data.room-classes.index'))->assertOk();
    $this->getJson(route('v1.master-data.room-classes.show', $roomClass))->assertOk();
    $this->getJson(route('v1.lookups.room-classes'))->assertOk();
});

describe('Master Data Kelas', function () {
    beforeEach(fn () => Auth::signIn($this->staff, menus: [RoomClass::MENU_LINK]));

    it('menambah, membaca, memperbarui penuh/parsial, memfilter, mengurutkan, dan mengganti status kelas', function () {
        $createFull = $this->postJson(route('v1.master-data.room-classes.store'), [
            'name' => '  Kelas   Utama  ',
            'code' => '  KLS-U  ',
            'price' => 250000,
            'description' => '  Tarif 100% Utama  ',
            'aplicare_code' => '  01  ',
            'sirs_code' => '  SIRS-1  ',
        ]);

        $createFull->assertCreated()
            ->assertJsonPath('data.name', 'Kelas Utama')
            ->assertJsonPath('data.code', 'KLS-U')
            ->assertJsonPath('data.price', 250000)
            ->assertJsonPath('data.formatted_price', 'Rp250.000')
            ->assertJsonPath('data.description', 'Tarif 100% Utama')
            ->assertJsonPath('data.aplicare_code', '01')
            ->assertJsonPath('data.sirs_code', 'SIRS-1')
            ->assertJsonPath('data.is_active', true);

        $firstId = (int) $createFull->json('data.id');
        $rawFirst = DB::table('ref_kelas')->where('id', $firstId)->first();
        expect($rawFirst)->not->toBeNull()
            ->and((int) $rawFirst->id_user)->toBe($this->staff->id)
            ->and($rawFirst->deleted_at)->toBe(DeletedMarker::ZERO);

        // Quick-create / opsional tanpa kode & harga
        $createMinimal = $this->postJson(route('v1.master-data.room-classes.store'), [
            'name' => 'Kelas Ekonomi',
            'is_active' => false,
        ])->assertCreated()
            ->assertJsonPath('data.code', null)
            ->assertJsonPath('data.price', null)
            ->assertJsonPath('data.formatted_price', 'Rp0')
            ->assertJsonPath('data.is_active', false);

        $secondId = (int) $createMinimal->json('data.id');

        // Pencarian escape '%' dan pencarian berdasarkan kode BPJS/SIRS
        $this->getJson(route('v1.master-data.room-classes.index', [
            'search' => '100%',
            'is_active' => 'true',
        ]))->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id', $firstId);

        $this->getJson(route('v1.master-data.room-classes.index', ['search' => 'SIRS-1']))
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id', $firstId);

        // Sort legacy berdasarkan harga descending
        $this->getJson(route('v1.master-data.room-classes.index', [
            'sort_by' => 'price',
            'sort_desc' => '1',
        ]))->assertOk()
            ->assertJsonPath('data.0.id', $firstId);

        // PATCH parsial mempertahankan harga & kode lama
        $this->patchJson(route('v1.master-data.room-classes.update', $firstId), [
            'name' => 'Kelas Utama Revisi',
        ])->assertOk()
            ->assertJsonPath('data.name', 'Kelas Utama Revisi')
            ->assertJsonPath('data.price', 250000)
            ->assertJsonPath('data.code', 'KLS-U')
            ->assertJsonPath('data.aplicare_code', '01');

        // PUT mengosongkan kolom opsional
        $this->putJson(route('v1.master-data.room-classes.update', $firstId), [
            'name' => 'Kelas Utama',
            'code' => '',
            'price' => null,
            'description' => '   ',
            'aplicare_code' => '',
            'sirs_code' => '',
        ])->assertOk()
            ->assertJsonPath('data.code', null)
            ->assertJsonPath('data.price', null)
            ->assertJsonPath('data.formatted_price', 'Rp0')
            ->assertJsonPath('data.description', null)
            ->assertJsonPath('data.aplicare_code', null)
            ->assertJsonPath('data.sirs_code', null);

        // Toggle status
        $this->patchJson(route('v1.master-data.room-classes.status', $secondId), ['is_active' => true])
            ->assertOk()
            ->assertJsonPath('data.is_active', true);
    });

    it('memvalidasi batas kolom, keunikan nama/kode, dan karakter latin1', function () {
        Editor::actAs($this->staff->id, fn (): RoomClass => RoomClass::create([
            'kode' => 'VIP-01',
            'nama' => 'VIP Terpadu',
            'status' => ActiveFlag::Active,
        ]));

        // Duplikat nama & kode case-insensitive -> 422
        $this->postJson(route('v1.master-data.room-classes.store'), [
            'name' => 'vip terpadu',
        ])->assertUnprocessable()->assertJsonValidationErrors(['name']);

        $this->postJson(route('v1.master-data.room-classes.store'), [
            'name' => 'VIP Lain',
            'code' => 'vip-01',
        ])->assertUnprocessable()->assertJsonValidationErrors(['code']);

        // Panjang kolom & karakter di luar latin1 -> 422
        $this->postJson(route('v1.master-data.room-classes.store'), [
            'name' => str_repeat('A', 51),
            'code' => str_repeat('K', 11),
            'price' => -10,
            'description' => str_repeat('D', 51),
            'aplicare_code' => '123456',
            'sirs_code' => str_repeat('S', 101),
        ])->assertUnprocessable()->assertJsonValidationErrors([
            'name',
            'code',
            'price',
            'description',
            'aplicare_code',
            'sirs_code',
        ]);

        $this->postJson(route('v1.master-data.room-classes.store'), [
            'name' => 'Kelas 🏥',
            'description' => 'Catatan emoji 🩺',
        ])->assertUnprocessable()->assertJsonValidationErrors(['name', 'description']);
    });

    it('menolak arsip jika masih digunakan kamar/ruang serta mendukung lookup dan ids terpilih', function () {
        ensureRoomClassRefTablesExist();

        $active = Editor::actAs($this->staff->id, fn (): RoomClass => RoomClass::create([
            'kode' => 'KLS-1',
            'nama' => 'Kelas 1',
            'harga' => 100000,
            'status' => ActiveFlag::Active,
        ]));
        $inactive = Editor::actAs($this->staff->id, fn (): RoomClass => RoomClass::create([
            'kode' => 'KLS-0',
            'nama' => 'Kelas Nonaktif',
            'status' => ActiveFlag::Inactive,
        ]));
        $archived = Editor::actAs($this->staff->id, function (): RoomClass {
            $rc = RoomClass::create(['nama' => 'Kelas Arsip', 'status' => ActiveFlag::Active]);
            $rc->delete();

            return $rc;
        });

        // Parameter list tidak valid -> 422
        $this->getJson(route('v1.master-data.room-classes.index', ['per_page' => -1, 'sort' => 'invalid']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['per_page', 'sort']);

        // Lookup hanya kelas aktif, ids menyertakan nonaktif terpilih & mengecualikan terarsip
        $this->getJson(route('v1.lookups.room-classes'))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $active->id);

        $res = $this->getJson(route('v1.lookups.room-classes', ['ids' => $inactive->id.','.$archived->id]))
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonFragment(['id' => $inactive->id, 'is_active' => false]);

        expect(collect($res->json('data'))->pluck('id')->all())->not->toContain($archived->id);

        // Terhalang ref_kamar aktif -> 422
        $roomId = DB::table('ref_kamar')->insertGetId([
            'id_bangsal' => 1,
            'id_kelas' => $active->id,
            'nama' => 'Kamar 1',
            'status' => '1',
            'deleted_at' => DeletedMarker::ZERO,
        ]);

        $this->deleteJson(route('v1.master-data.room-classes.destroy', $active))
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Kelas masih digunakan pada data kamar atau ruang. Gunakan kelas lain atau arsipkan kamar terkait terlebih dahulu.');

        // Arsipkan ref_kamar, tapi ada ref_ruang aktif -> tetap tolak
        DB::table('ref_kamar')->where('id', $roomId)->update(['deleted_at' => '2026-12-07 10:00:00']);
        $ruangId = DB::table('ref_ruang')->insertGetId([
            'id_bangsal' => 1,
            'id_kamar' => $roomId,
            'id_kelas' => $active->id,
            'nama' => 'Ruang 1',
            'deleted_at' => null,
            'status' => 1,
            'id_user' => $this->staff->id,
        ]);

        $this->deleteJson(route('v1.master-data.room-classes.destroy', $active))->assertUnprocessable();

        // Arsipkan ref_ruang -> hapus kelas berhasil (204)
        DB::table('ref_ruang')->where('id_ruang', $ruangId)->update(['deleted_at' => '2026-12-07 10:05:00']);

        $this->deleteJson(route('v1.master-data.room-classes.destroy', $active))->assertNoContent();

        expect(RoomClass::query()->find($active->id))->toBeNull();
        $archivedRow = RoomClass::query()->withDeleted()->findOrFail($active->id);
        expect($archivedRow->status)->toBe(ActiveFlag::Inactive)
            ->and($archivedRow->isDeleted())->toBeTrue();
    });
});
