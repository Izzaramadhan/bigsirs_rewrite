<?php

use App\Enums\DeletedMarker;
use App\Models\MasterData\District;
use App\Models\MasterData\LaboratoryItem;
use App\Models\User;
use App\Support\Editor;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Support\Auth;

beforeEach(function () {
    $this->staff = User::factory()->create();
});

it('mengatur izin CRUD Item Lab dan akses baca lookup bagi pemilik serta modul pemakai', function () {
    $this->getJson(route('v1.master-data.laboratory-items.index'))->assertUnauthorized();
    $this->postJson(route('v1.master-data.laboratory-items.store'), [])->assertUnauthorized();
    $this->getJson(route('v1.lookups.laboratory-items'))->assertUnauthorized();

    Auth::signIn(User::factory()->create(), menus: [District::MENU_LINK]);
    $this->getJson(route('v1.master-data.laboratory-items.index'))->assertForbidden();
    $this->postJson(route('v1.master-data.laboratory-items.store'), [])->assertForbidden();
    $this->getJson(route('v1.lookups.laboratory-items'))->assertForbidden();

    $item = Editor::actAs($this->staff->id, fn (): LaboratoryItem => LaboratoryItem::create([
        'nama' => 'HEMOGLOBIN',
        'standar_normal' => '13 - 17',
        'satuan' => 'g/dL',
        'status' => '1',
    ]));

    Auth::signIn($this->staff, menus: [LaboratoryItem::MENU_LINK]);
    $this->getJson(route('v1.master-data.laboratory-items.index'))->assertOk()->assertJsonCount(1, 'data');
    $this->getJson(route('v1.master-data.laboratory-items.show', $item))->assertOk();
    $this->getJson(route('v1.lookups.laboratory-items'))->assertOk()->assertJsonCount(1, 'data');

    Auth::signIn(User::factory()->create(), menus: ['masterdata/grup_lab/']);
    $this->getJson(route('v1.lookups.laboratory-items'))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.name', 'HEMOGLOBIN')
        ->assertJsonPath('data.0.unit', 'g/dL');

    $this->getJson(route('v1.master-data.laboratory-items.index'))->assertForbidden();
    $this->getJson(route('v1.master-data.laboratory-items.show', $item))->assertForbidden();
    $this->postJson(route('v1.master-data.laboratory-items.store'), ['name' => 'BARU'])->assertForbidden();
    $this->putJson(route('v1.master-data.laboratory-items.update', $item), ['name' => 'UBAH'])->assertForbidden();
    $this->patchJson(route('v1.master-data.laboratory-items.update', $item), ['name' => 'UBAH'])->assertForbidden();
    $this->patchJson(route('v1.master-data.laboratory-items.status', $item), ['is_active' => false])->assertForbidden();
    $this->deleteJson(route('v1.master-data.laboratory-items.destroy', $item))->assertForbidden();
});

it('menambah, membaca, memperbarui penuh/parsial, memfilter, mengurutkan, dan menjaga audit string id_user', function () {
    Auth::signIn($this->staff, menus: [LaboratoryItem::MENU_LINK]);

    $created = $this->postJson(route('v1.master-data.laboratory-items.store'), [
        'name' => ' HITUNG LEKOSIT ',
        'reference_value' => ' 4.5 - 11.0 × 10³/µL ',
        'unit' => ' 10³/uL ',
    ])
        ->assertCreated()
        ->assertJsonPath('data.name', 'HITUNG LEKOSIT')
        ->assertJsonPath('data.reference_value', '4.5 - 11.0 × 10³/µL')
        ->assertJsonPath('data.unit', '10³/uL')
        ->assertJsonPath('data.is_active', true)
        ->assertJsonPath('data.status', '1');

    $itemId = $created->json('data.id');

    $this->assertDatabaseHas('ref_item_lab', [
        'id' => $itemId,
        'nama' => 'HITUNG LEKOSIT',
        'standar_normal' => '4.5 - 11.0 × 10³/µL',
        'satuan' => '10³/uL',
        'status' => '1',
        'deleted_at' => null,
        'id_user' => (string) $this->staff->id,
    ]);
    expect(DB::table('ref_item_lab')->where('id', $itemId)->value('created_at'))
        ->not->toBeNull();

    // Tambah minimal hanya nama
    $minimalId = $this->postJson(route('v1.master-data.laboratory-items.store'), [
        'name' => 'HBSAG',
    ])
        ->assertCreated()
        ->assertJsonPath('data.reference_value', null)
        ->assertJsonPath('data.unit', null)
        ->json('data.id');

    // PATCH parsial mempertahankan standar_normal & satuan
    $this->patchJson(route('v1.master-data.laboratory-items.update', $itemId), [
        'name' => 'LEKOSIT DARAH',
    ])
        ->assertOk()
        ->assertJsonPath('data.name', 'LEKOSIT DARAH')
        ->assertJsonPath('data.reference_value', '4.5 - 11.0 × 10³/µL')
        ->assertJsonPath('data.unit', '10³/uL');

    // Toggle status tidak menghapus baris
    $this->patchJson(route('v1.master-data.laboratory-items.status', $itemId), ['is_active' => false])
        ->assertOk()
        ->assertJsonPath('data.is_active', false)
        ->assertJsonPath('data.status', '0');

    // Filter search & status + sorting standar dan legacy alias
    $this->getJson(route('v1.master-data.laboratory-items.index', [
        'is_active' => 'false',
        'search' => '10³/uL',
    ]))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $itemId);

    $this->getJson(route('v1.master-data.laboratory-items.index', [
        'is_active' => 'true',
        'sort_by' => 'name',
        'sort_direction' => 'desc',
    ]))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $minimalId);
});

it('memvalidasi batas kolom, karakter BMP standar_normal, keunikan nama, dan opsi lookup berpaginasi', function () {
    Auth::signIn($this->staff, menus: [LaboratoryItem::MENU_LINK]);

    $this->postJson(route('v1.master-data.laboratory-items.store'), [
        'name' => str_repeat('N', 256),
        'reference_value' => 'Nilai Emoji 🧪',
        'unit' => str_repeat('U', 256),
        'lionic_code' => str_repeat('L', 11),
        'lionic_link' => 'not-a-url',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['name', 'reference_value', 'unit', 'lionic_code', 'lionic_link']);

    $first = $this->postJson(route('v1.master-data.laboratory-items.store'), [
        'name' => 'KOLESTEROL TOTAL',
        'reference_value' => '< 200',
        'unit' => 'mg/dL',
    ])->assertCreated();
    $firstId = $first->json('data.id');

    $this->postJson(route('v1.master-data.laboratory-items.store'), [
        'name' => 'kolesterol total',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['name']);

    // Update baris sendiri tetap berhasil dan mengosongkan kolom opsional via null
    $this->putJson(route('v1.master-data.laboratory-items.update', $firstId), [
        'name' => 'KOLESTEROL TOTAL',
        'reference_value' => null,
        'unit' => null,
        'is_active' => true,
    ])
        ->assertOk()
        ->assertJsonPath('data.reference_value', null)
        ->assertJsonPath('data.unit', null);

    Editor::actAs($this->staff->id, fn (): LaboratoryItem => LaboratoryItem::create([
        'nama' => 'ASAM URAT',
        'standar_normal' => '3.4 - 7.0',
        'satuan' => 'mg/dL',
        'status' => '1',
    ]));
    Editor::actAs($this->staff->id, fn (): LaboratoryItem => LaboratoryItem::create([
        'nama' => 'GLUKOSA PUASA',
        'standar_normal' => '70 - 100',
        'satuan' => 'mg/dL',
        'status' => '1',
    ]));
    $inactive = Editor::actAs($this->staff->id, fn (): LaboratoryItem => LaboratoryItem::create([
        'nama' => 'ITEM NONAKTIF',
        'status' => '0',
    ]));

    // Lookup mendukung paginasi, search, dan ids nonaktif terpilih
    $this->getJson(route('v1.lookups.laboratory-items', ['per_page' => 2]))
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('meta.total', 3)
        ->assertJsonPath('meta.last_page', 2);

    $this->getJson(route('v1.lookups.laboratory-items', ['is_active' => 'true', 'ids' => (string) $inactive->id]))
        ->assertOk()
        ->assertJsonCount(4, 'data')
        ->assertJsonFragment(['id' => $inactive->id, 'is_active' => false]);

    $this->getJson(route('v1.lookups.laboratory-items', ['search' => 'GLUKOSA']))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.name', 'GLUKOSA PUASA');

    // Setelah arsip, nama boleh dipakai ulang
    $this->deleteJson(route('v1.master-data.laboratory-items.destroy', $firstId))->assertNoContent();
    $this->getJson(route('v1.master-data.laboratory-items.show', $firstId))->assertNotFound();

    $this->postJson(route('v1.master-data.laboratory-items.store'), [
        'name' => 'KOLESTEROL TOTAL',
    ])->assertCreated();
});

it('menolak arsip item lab jika masih dipakai grup atau transaksi lab, menjaga query daftar konstan, dan membolehkan arsip setelah referensi terarsip', function () {
    Auth::signIn($this->staff, menus: [LaboratoryItem::MENU_LINK]);

    for ($i = 1; $i <= 5; $i++) {
        Editor::actAs($this->staff->id, fn (): LaboratoryItem => LaboratoryItem::create([
            'nama' => sprintf('Item Lab %02d', $i),
            'standar_normal' => '10 - 20',
            'satuan' => 'U/L',
            'status' => '1',
        ]));
    }

    $countQueries = function (int $perPage): int {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->getJson(route('v1.master-data.laboratory-items.index', ['per_page' => $perPage]))->assertOk();
        $count = count(DB::getQueryLog());
        DB::disableQueryLog();

        return $count;
    };

    expect($countQueries(2))->toBe($countQueries(10));

    $item = LaboratoryItem::query()->firstOrFail();

    $createdPivot = ! Schema::hasTable('map_grup_item_lab');
    if ($createdPivot) {
        Schema::create('map_grup_item_lab', function (Blueprint $table): void {
            $table->integer('id', true);
            $table->integer('id_grup')->nullable();
            $table->integer('id_item')->nullable();
            $table->enum('status', ['0', '1'])->default('1');
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('deleted_at')->default(DeletedMarker::ZERO);
        });
    }

    $createdDetail = ! Schema::hasTable('trx_lab_detail_pemeriksaan');
    if ($createdDetail) {
        Schema::create('trx_lab_detail_pemeriksaan', function (Blueprint $table): void {
            $table->integer('id', true);
            $table->integer('id_trx_lab')->nullable();
            $table->integer('id_grup_lab')->nullable();
            $table->integer('id_item_lab')->nullable();
            $table->dateTime('created_at')->useCurrent();
            $table->dateTime('deleted_at')->nullable();
        });
    }

    $createdLegacyMapping = ! Schema::hasTable('trx_maping_lab');
    if ($createdLegacyMapping) {
        Schema::create('trx_maping_lab', function (Blueprint $table): void {
            $table->integer('id', true);
            $table->integer('id_grup')->nullable();
            $table->integer('id_item')->nullable();
            $table->enum('status', ['0', '1'])->default('1');
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('deleted_at')->default(DeletedMarker::ZERO);
        });
    }

    $now = now()->format('Y-m-d H:i:s');
    $pivotId = DB::table('map_grup_item_lab')->insertGetId([
        'id_grup' => 1,
        'id_item' => $item->id,
        'status' => '1',
        'created_at' => $now,
        'deleted_at' => DeletedMarker::ZERO,
    ]);

    try {
        // 1. Referensi map_grup_item_lab (ZeroDate) menolak arsip walau status='0'
        $this->deleteJson(route('v1.master-data.laboratory-items.destroy', $item))
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Item lab masih digunakan oleh grup lab atau transaksi pemeriksaan. Gunakan fitur nonaktifkan status.');

        DB::table('map_grup_item_lab')->where('id', $pivotId)->update(['status' => '0']);
        $this->deleteJson(route('v1.master-data.laboratory-items.destroy', $item))->assertUnprocessable();

        DB::table('map_grup_item_lab')->where('id', $pivotId)->update(['deleted_at' => $now]);

        // 2. Referensi trx_lab_detail_pemeriksaan (Null) menolak arsip
        $detailId = DB::table('trx_lab_detail_pemeriksaan')->insertGetId([
            'id_trx_lab' => 1,
            'id_grup_lab' => 1,
            'id_item_lab' => $item->id,
            'created_at' => $now,
            'deleted_at' => null,
        ]);
        $this->deleteJson(route('v1.master-data.laboratory-items.destroy', $item))->assertUnprocessable();
        DB::table('trx_lab_detail_pemeriksaan')->where('id', $detailId)->update(['deleted_at' => $now]);

        // 3. Referensi trx_maping_lab (ZeroDate) menolak arsip
        $legacyMapId = DB::table('trx_maping_lab')->insertGetId([
            'id_grup' => 1,
            'id_item' => $item->id,
            'status' => '1',
            'created_at' => $now,
            'deleted_at' => DeletedMarker::ZERO,
        ]);
        $this->deleteJson(route('v1.master-data.laboratory-items.destroy', $item))->assertUnprocessable();
        DB::table('trx_maping_lab')->where('id', $legacyMapId)->update(['deleted_at' => $now]);

        // 4. Setelah semua terarsip, arsip item berhasil
        $this->deleteJson(route('v1.master-data.laboratory-items.destroy', $item))->assertNoContent();
        expect(LaboratoryItem::query()->find($item->id))->toBeNull()
            ->and(LaboratoryItem::query()->withDeleted()->find($item->id)?->status)->toBe('0');
    } finally {
        if ($createdPivot) {
            Schema::dropIfExists('map_grup_item_lab');
        }
        if ($createdDetail) {
            Schema::dropIfExists('trx_lab_detail_pemeriksaan');
        }
        if ($createdLegacyMapping) {
            Schema::dropIfExists('trx_maping_lab');
        }
    }
});
