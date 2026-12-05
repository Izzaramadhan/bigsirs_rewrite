<?php

use App\Enums\ActiveFlag;
use App\Models\MasterData\District;
use App\Models\MasterData\Employee;
use App\Models\MasterData\MasterPersonIndex;
use App\Models\MasterData\Position;
use App\Models\User;
use App\Support\Editor;
use Illuminate\Support\Facades\DB;
use Tests\Support\Auth;

beforeEach(function () {
    $this->staff = User::factory()->create();
});

it('mengatur izin CRUD Jabatan dan akses lookup bagi pemilik serta modul Pegawai', function () {
    $this->getJson(route('v1.master-data.positions.index'))->assertUnauthorized();
    $this->postJson(route('v1.master-data.positions.store'), [])->assertUnauthorized();
    $this->getJson(route('v1.lookups.positions'))->assertUnauthorized();

    Auth::signIn(User::factory()->create(), menus: [District::MENU_LINK]);
    $this->getJson(route('v1.master-data.positions.index'))->assertForbidden();
    $this->postJson(route('v1.master-data.positions.store'), [])->assertForbidden();
    $this->getJson(route('v1.lookups.positions'))->assertForbidden();

    $position = Editor::actAs($this->staff->id, fn (): Position => Position::create([
        'kode' => 'JBT-01',
        'jabatan' => 'Perawat Pelaksana',
        'deskripsi' => 'Tenaga keperawatan',
        'status' => ActiveFlag::Active,
    ]));

    // Pemilik modul Jabatan berhak mengakses CRUD dan lookup positions
    Auth::signIn($this->staff, menus: [Position::MENU_LINK]);
    $this->getJson(route('v1.master-data.positions.index'))->assertOk()->assertJsonCount(1, 'data');
    $this->getJson(route('v1.master-data.positions.show', $position))->assertOk();
    $this->getJson(route('v1.lookups.positions'))->assertOk()->assertJsonCount(1, 'data');

    // Modul Pegawai berhak membaca lookup positions, tetapi ditolak 403 pada CRUD Jabatan
    Auth::signIn(User::factory()->create(), menus: [Employee::MENU_LINK]);
    $this->getJson(route('v1.lookups.positions'))->assertOk()->assertJsonCount(1, 'data');
    $this->getJson(route('v1.master-data.positions.index'))->assertForbidden();
    $this->postJson(route('v1.master-data.positions.store'), ['name' => 'Baru'])->assertForbidden();
    $this->putJson(route('v1.master-data.positions.update', $position), ['name' => 'Ubah'])->assertForbidden();
    $this->patchJson(route('v1.master-data.positions.status', $position), ['is_active' => false])->assertForbidden();
    $this->deleteJson(route('v1.master-data.positions.destroy', $position))->assertForbidden();
});

it('menambah, membaca, memperbarui, mempertahankan field pada PATCH parsial, memfilter, dan mengubah status jabatan', function () {
    Auth::signIn($this->staff, menus: [Position::MENU_LINK]);

    $created = $this->postJson(route('v1.master-data.positions.store'), [
        'code' => ' JBT-APT ',
        'name' => ' Apoteker Klinis ',
        'description' => ' Farmasi rumah sakit ',
    ])
        ->assertCreated()
        ->assertJsonPath('data.code', 'JBT-APT')
        ->assertJsonPath('data.name', 'Apoteker Klinis')
        ->assertJsonPath('data.description', 'Farmasi rumah sakit')
        ->assertJsonPath('data.is_active', true);

    $positionId = $created->json('data.id');

    $this->assertDatabaseHas('ref_jabatan', [
        'id' => $positionId,
        'kode' => 'JBT-APT',
        'jabatan' => 'Apoteker Klinis',
        'deskripsi' => 'Farmasi rumah sakit',
        'status' => ActiveFlag::Active->value,
        'deleted_at' => null,
        'id_user' => $this->staff->id,
    ]);

    // PATCH parsial tidak menghapus kode dan deskripsi lama
    $this->patchJson(route('v1.master-data.positions.update', $positionId), [
        'name' => 'Apoteker Utama',
    ])
        ->assertOk()
        ->assertJsonPath('data.code', 'JBT-APT')
        ->assertJsonPath('data.name', 'Apoteker Utama')
        ->assertJsonPath('data.description', 'Farmasi rumah sakit');

    // Toggle status nonaktif tidak menghapus baris
    $this->patchJson(route('v1.master-data.positions.status', $positionId), ['is_active' => false])
        ->assertOk()
        ->assertJsonPath('data.is_active', false);

    $this->getJson(route('v1.master-data.positions.index', ['is_active' => 'false', 'search' => 'JBT-APT']))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $positionId);
});

it('memvalidasi batas kolom, karakter latin1, dan keunikan nama atau kode serta mengizinkan pakai ulang setelah arsip', function () {
    Auth::signIn($this->staff, menus: [Position::MENU_LINK]);

    $this->postJson(route('v1.master-data.positions.store'), [
        'code' => str_repeat('K', 21),
        'name' => str_repeat('J', 51),
        'description' => 'Emoji 🏥',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['code', 'name', 'description']);

    $first = $this->postJson(route('v1.master-data.positions.store'), [
        'code' => 'JBT-LAB',
        'name' => 'Analis Kesehatan',
        'description' => 'Unit laboratorium',
    ])->assertCreated();

    $firstId = $first->json('data.id');

    $this->postJson(route('v1.master-data.positions.store'), [
        'code' => 'jbt-lab',
        'name' => 'analis kesehatan',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['name']);

    $this->postJson(route('v1.master-data.positions.store'), [
        'code' => 'jbt-lab',
        'name' => 'Jabatan Beda',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['code']);

    // Kode opsional (null) boleh ganda
    $this->postJson(route('v1.master-data.positions.store'), ['name' => 'Tanpa Kode 1'])->assertCreated();
    $this->postJson(route('v1.master-data.positions.store'), ['name' => 'Tanpa Kode 2'])->assertCreated();

    // Update baris sendiri tanpa mengubah nama/kode tidak kena konflik unik
    $this->putJson(route('v1.master-data.positions.update', $firstId), [
        'code' => 'JBT-LAB',
        'name' => 'Analis Kesehatan',
        'description' => 'Lab klinis',
    ])->assertOk();

    // Arsip baris pertama -> nama & kode boleh dipakai ulang
    $this->deleteJson(route('v1.master-data.positions.destroy', $firstId))->assertNoContent();

    $this->postJson(route('v1.master-data.positions.store'), [
        'code' => 'JBT-LAB',
        'name' => 'Analis Kesehatan',
    ])->assertCreated();
});

it('menolak arsip jabatan jika masih dipakai pegawai, menjaga query daftar konstan, dan membolehkan arsip setelah pegawai terarsip', function () {
    Auth::signIn($this->staff, menus: [Position::MENU_LINK]);

    for ($i = 1; $i <= 5; $i++) {
        Position::create([
            'kode' => sprintf('JBT-%02d', $i),
            'jabatan' => sprintf('Jabatan Uji %02d', $i),
            'status' => ActiveFlag::Active,
        ]);
    }

    $countQueries = function (int $perPage): int {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->getJson(route('v1.master-data.positions.index', ['per_page' => $perPage]))->assertOk();
        $count = count(DB::getQueryLog());
        DB::disableQueryLog();

        return $count;
    };

    expect($countQueries(2))->toBe($countQueries(10));

    $position = Position::query()->firstOrFail();

    $mpi = MasterPersonIndex::create([
        'no_ktp' => '3320010101870001',
        'nama' => 'Pegawai Referensi',
        'no_hp' => '081234',
        'jenis_person' => 'karyawan',
        'status' => ActiveFlag::Active,
    ]);
    $employee = Employee::create([
        'id_mpi' => $mpi->id,
        'nip' => 'NIP-REF-01',
        'id_jabatan' => $position->id,
        'status' => ActiveFlag::Active,
    ]);

    // Pegawai aktif maupun pegawai nonaktif-belum-diarsip sama-sama menahan penghapusan jabatan
    $this->deleteJson(route('v1.master-data.positions.destroy', $position))
        ->assertUnprocessable()
        ->assertJsonPath('message', 'Jabatan masih digunakan oleh data pegawai. Gunakan fitur nonaktifkan status.');

    $employee->update(['status' => ActiveFlag::Inactive]);
    $this->deleteJson(route('v1.master-data.positions.destroy', $position))
        ->assertUnprocessable();

    // Setelah pegawai diarsipkan (status='0' dan deleted_at terisi), jabatan boleh diarsipkan
    $employee->update([
        'status' => ActiveFlag::Inactive,
        'deleted_at' => now()->format('Y-m-d H:i:s'),
    ]);

    $this->deleteJson(route('v1.master-data.positions.destroy', $position))->assertNoContent();
    expect(Position::query()->find($position->id))->toBeNull()
        ->and(Position::query()->withDeleted()->find($position->id)?->status)->toBe(ActiveFlag::Inactive);
});
