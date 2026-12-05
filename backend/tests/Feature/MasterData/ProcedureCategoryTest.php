<?php

use App\Enums\DeletedMarker;
use App\Models\MasterData\District;
use App\Models\MasterData\ProcedureCategory;
use App\Models\User;
use App\Support\Editor;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Support\Auth;

beforeEach(function () {
    $this->staff = User::factory()->create();
});

it('mengatur izin CRUD Kategori Tindakan dan akses baca lookup bagi pemilik serta modul pemakai', function (string $consumerMenu) {
    $this->getJson(route('v1.master-data.procedure-categories.index'))->assertUnauthorized();
    $this->postJson(route('v1.master-data.procedure-categories.store'), [])->assertUnauthorized();
    $this->getJson(route('v1.lookups.procedure-categories'))->assertUnauthorized();

    Auth::signIn(User::factory()->create(), menus: [District::MENU_LINK]);
    $this->getJson(route('v1.master-data.procedure-categories.index'))->assertForbidden();
    $this->postJson(route('v1.master-data.procedure-categories.store'), [])->assertForbidden();
    $this->getJson(route('v1.lookups.procedure-categories'))->assertForbidden();

    $category = Editor::actAs($this->staff->id, fn (): ProcedureCategory => ProcedureCategory::create([
        'kode' => 'KGA',
        'nama' => 'Tindakan Poliklinik',
        'deskripsi' => 'Pelayanan rawat jalan',
        'status' => 1,
    ]));

    Auth::signIn($this->staff, menus: [ProcedureCategory::MENU_LINK]);
    $this->getJson(route('v1.master-data.procedure-categories.index'))->assertOk()->assertJsonCount(1, 'data');
    $this->getJson(route('v1.master-data.procedure-categories.show', $category))->assertOk();
    $this->getJson(route('v1.lookups.procedure-categories'))->assertOk()->assertJsonCount(1, 'data');

    Auth::signIn(User::factory()->create(), menus: [$consumerMenu]);
    $this->getJson(route('v1.lookups.procedure-categories'))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.name', 'Tindakan Poliklinik');
    $this->getJson(route('v1.master-data.procedure-categories.index'))->assertForbidden();
    $this->getJson(route('v1.master-data.procedure-categories.show', $category))->assertForbidden();
    $this->postJson(route('v1.master-data.procedure-categories.store'), ['name' => 'Baru'])->assertForbidden();
    $this->putJson(route('v1.master-data.procedure-categories.update', $category), ['name' => 'Ubah'])->assertForbidden();
    $this->patchJson(route('v1.master-data.procedure-categories.status', $category), ['is_active' => false])->assertForbidden();
    $this->deleteJson(route('v1.master-data.procedure-categories.destroy', $category))->assertForbidden();
})->with(['masterdata/tindakan/', 'masterdata/paket_tindakan/']);

it('menambah, membaca, memperbarui, mempertahankan field pada PATCH parsial, memfilter, dan mengubah status kategori tindakan', function () {
    Auth::signIn($this->staff, menus: [ProcedureCategory::MENU_LINK]);

    $created = $this->postJson(route('v1.master-data.procedure-categories.store'), [
        'code' => ' KGA ',
        'name' => ' Tindakan Poliklinik ',
        'description' => ' Pelayanan rawat jalan ',
    ])
        ->assertCreated()
        ->assertJsonPath('data.code', 'KGA')
        ->assertJsonPath('data.name', 'Tindakan Poliklinik')
        ->assertJsonPath('data.description', 'Pelayanan rawat jalan')
        ->assertJsonPath('data.is_active', true);

    $categoryId = $created->json('data.id');

    $this->assertDatabaseHas('ref_kategori_tindakan', [
        'id' => $categoryId,
        'kode' => 'KGA',
        'nama' => 'Tindakan Poliklinik',
        'deskripsi' => 'Pelayanan rawat jalan',
        'status' => 1,
        'deleted_at' => DeletedMarker::ZERO,
        'id_user' => $this->staff->id,
    ]);
    expect(DB::table('ref_kategori_tindakan')->where('id', $categoryId)->value('created_at'))
        ->not->toBeNull()
        ->not->toStartWith('0000-00-00');

    // POST tanpa description tetap mengisi deskripsi '' agar NOT NULL terpenuhi dan mengembalikan null
    $minimalId = $this->postJson(route('v1.master-data.procedure-categories.store'), [
        'name' => 'Tindakan Tanpa Deskripsi',
    ])
        ->assertCreated()
        ->assertJsonPath('data.code', null)
        ->assertJsonPath('data.description', null)
        ->json('data.id');

    $this->assertDatabaseHas('ref_kategori_tindakan', [
        'id' => $minimalId,
        'deskripsi' => '',
        'kode' => null,
        'status' => 1,
        'deleted_at' => DeletedMarker::ZERO,
    ]);

    // PATCH parsial tidak menghapus kode dan deskripsi lama
    $this->patchJson(route('v1.master-data.procedure-categories.update', $categoryId), [
        'name' => 'Tindakan Rawat Jalan',
    ])
        ->assertOk()
        ->assertJsonPath('data.code', 'KGA')
        ->assertJsonPath('data.name', 'Tindakan Rawat Jalan')
        ->assertJsonPath('data.description', 'Pelayanan rawat jalan');

    // Toggle status nonaktif tidak menghapus baris
    $this->patchJson(route('v1.master-data.procedure-categories.status', $categoryId), ['is_active' => false])
        ->assertOk()
        ->assertJsonPath('data.is_active', false);

    $this->getJson(route('v1.master-data.procedure-categories.index', ['is_active' => 'false', 'search' => 'KGA']))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $categoryId);

    $this->getJson(route('v1.master-data.procedure-categories.index', ['is_active' => 'true']))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $minimalId);
});

it('memvalidasi batas kolom, karakter latin1, keunikan nama atau kode, dan opsi lookup berpaginasi', function () {
    Auth::signIn($this->staff, menus: [ProcedureCategory::MENU_LINK]);

    $this->postJson(route('v1.master-data.procedure-categories.store'), [
        'code' => str_repeat('K', 4),
        'name' => str_repeat('N', 256),
        'description' => 'Emoji 🏥',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['code', 'name', 'description']);

    $first = $this->postJson(route('v1.master-data.procedure-categories.store'), [
        'code' => 'PRO',
        'name' => 'Tindakan Bedah',
        'description' => 'Pelayanan kamar operasi',
    ])->assertCreated();

    $firstId = $first->json('data.id');

    $this->postJson(route('v1.master-data.procedure-categories.store'), [
        'code' => 'pro',
        'name' => 'tindakan bedah',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['name']);

    $this->postJson(route('v1.master-data.procedure-categories.store'), [
        'code' => 'pro',
        'name' => 'Kategori Beda',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['code']);

    // Kode opsional (null) boleh ganda
    $this->postJson(route('v1.master-data.procedure-categories.store'), ['name' => 'Tanpa Kode 1'])->assertCreated();
    $this->postJson(route('v1.master-data.procedure-categories.store'), ['name' => 'Tanpa Kode 2'])->assertCreated();

    // Update baris sendiri tanpa mengubah nama/kode tidak kena konflik unik, dan deskripsi null aman tersimpan ''
    $this->putJson(route('v1.master-data.procedure-categories.update', $firstId), [
        'code' => 'PRO',
        'name' => 'Tindakan Bedah',
        'description' => null,
    ])
        ->assertOk()
        ->assertJsonPath('data.description', null);

    // Lookup menyertakan kategori nonaktif bila diminta lewat parameter ids, serta mendukung paginasi & pencarian
    $inactive = ProcedureCategory::create([
        'kode' => 'OFF',
        'nama' => 'Kategori Nonaktif',
        'deskripsi' => 'Tidak aktif lagi',
        'status' => 0,
    ]);

    $this->getJson(route('v1.lookups.procedure-categories', ['per_page' => 2]))
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('meta.total', 3)
        ->assertJsonPath('meta.last_page', 2);

    $this->getJson(route('v1.lookups.procedure-categories', ['is_active' => 'true', 'ids' => (string) $inactive->id]))
        ->assertOk()
        ->assertJsonCount(4, 'data')
        ->assertJsonFragment(['id' => $inactive->id, 'is_active' => false]);

    $this->getJson(route('v1.lookups.procedure-categories', ['search' => 'PRO']))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $firstId);

    // Arsip baris pertama -> nama & kode boleh dipakai ulang
    $this->deleteJson(route('v1.master-data.procedure-categories.destroy', $firstId))->assertNoContent();
    $this->getJson(route('v1.master-data.procedure-categories.show', $firstId))->assertNotFound();

    $this->postJson(route('v1.master-data.procedure-categories.store'), [
        'code' => 'PRO',
        'name' => 'Tindakan Bedah',
    ])->assertCreated();
});

it('menolak arsip kategori jika masih dipakai tindakan, menjaga query daftar konstan, dan membolehkan arsip setelah tindakan terarsip', function () {
    Auth::signIn($this->staff, menus: [ProcedureCategory::MENU_LINK]);

    for ($i = 1; $i <= 5; $i++) {
        ProcedureCategory::create([
            'kode' => sprintf('K%02d', $i),
            'nama' => sprintf('Kategori Uji %02d', $i),
            'deskripsi' => 'Deskripsi uji',
            'status' => 1,
        ]);
    }

    $countQueries = function (int $perPage): int {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->getJson(route('v1.master-data.procedure-categories.index', ['per_page' => $perPage]))->assertOk();
        $count = count(DB::getQueryLog());
        DB::disableQueryLog();

        return $count;
    };

    expect($countQueries(2))->toBe($countQueries(10));

    $category = ProcedureCategory::query()->firstOrFail();

    $createdTempTable = ! Schema::hasTable('ref_tarif_tindakan');
    if ($createdTempTable) {
        Schema::create('ref_tarif_tindakan', function (Blueprint $table): void {
            $table->integer('id', true);
            $table->integer('id_kategori')->nullable();
            $table->string('nama')->nullable();
            $table->enum('status', ['0', '1', '2'])->default('1');
            $table->dateTime('created_at')->useCurrent();
            $table->dateTime('updated_at');
            $table->dateTime('deleted_at');
        });
    }

    $now = now()->format('Y-m-d H:i:s');
    $tariffId = DB::table('ref_tarif_tindakan')->insertGetId([
        'id_kategori' => $category->id,
        'nama' => 'Tindakan Referensi',
        'status' => '1',
        'created_at' => $now,
        'updated_at' => $now,
        'deleted_at' => DeletedMarker::ZERO,
    ]);

    try {
        // Tindakan aktif maupun nonaktif-belum-diarsip sama-sama menahan penghapusan kategori
        $this->deleteJson(route('v1.master-data.procedure-categories.destroy', $category))
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Kategori tindakan masih digunakan oleh data tindakan. Gunakan fitur nonaktifkan status.');

        DB::table('ref_tarif_tindakan')->where('id', $tariffId)->update(['status' => '0']);
        $this->deleteJson(route('v1.master-data.procedure-categories.destroy', $category))
            ->assertUnprocessable();

        // Setelah tindakan diarsipkan (deleted_at terisi), kategori boleh diarsipkan
        DB::table('ref_tarif_tindakan')->where('id', $tariffId)->update(['deleted_at' => $now]);

        $this->deleteJson(route('v1.master-data.procedure-categories.destroy', $category))->assertNoContent();
        expect(ProcedureCategory::query()->find($category->id))->toBeNull()
            ->and(ProcedureCategory::query()->withDeleted()->find($category->id)?->status)->toBe(0);
    } finally {
        if ($createdTempTable) {
            Schema::dropIfExists('ref_tarif_tindakan');
        }
    }
});
