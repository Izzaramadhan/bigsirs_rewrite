<?php

use App\Models\MasterData\District;
use App\Models\MasterData\Supplier;
use App\Models\User;
use App\Support\Editor;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Support\Auth;

beforeEach(function () {
    $this->staff = User::factory()->create();
});

it('mengatur izin CRUD Supplier dan endpoint lookup berdasarkan izin menu', function () {
    $this->getJson(route('v1.master-data.suppliers.index'))->assertUnauthorized();
    $this->postJson(route('v1.master-data.suppliers.store'), [])->assertUnauthorized();
    $this->getJson(route('v1.lookups.suppliers'))->assertUnauthorized();

    Auth::signIn(User::factory()->create(), menus: [District::MENU_LINK]);
    $this->getJson(route('v1.master-data.suppliers.index'))->assertForbidden();
    $this->postJson(route('v1.master-data.suppliers.store'), [])->assertForbidden();
    $this->getJson(route('v1.lookups.suppliers'))->assertForbidden();

    $supplier = Editor::actAs($this->staff->id, fn (): Supplier => Supplier::create([
        'nama' => 'PT Kimia Farma',
        'telp' => '0215550101',
        'alamat' => 'Jl. Budi Utomo No. 1',
        'status' => 1,
    ]));

    Auth::signIn($this->staff, menus: [Supplier::MENU_LINK]);
    $this->getJson(route('v1.master-data.suppliers.index'))->assertOk()->assertJsonCount(1, 'data');
    $this->getJson(route('v1.master-data.suppliers.show', $supplier))->assertOk();
    $this->getJson(route('v1.lookups.suppliers'))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.name', 'PT Kimia Farma')
        ->assertJsonPath('data.0.phone', '0215550101');
});

it('menambah, membaca, memperbarui penuh/parsial, menjaga nol di depan telp, dan memfilter supplier', function () {
    Auth::signIn($this->staff, menus: [Supplier::MENU_LINK]);

    $created = $this->postJson(route('v1.master-data.suppliers.store'), [
        'name' => ' PT Kimia Farma ',
        'phone' => ' 081234567890 ',
        'address' => ' Jl. Veteran No. 10 ',
    ])
        ->assertCreated()
        ->assertJsonPath('data.name', 'PT Kimia Farma')
        ->assertJsonPath('data.phone', '081234567890')
        ->assertJsonPath('data.address', 'Jl. Veteran No. 10')
        ->assertJsonPath('data.is_active', true);

    $supplierId = $created->json('data.id');

    $this->assertDatabaseHas('ref_supplier', [
        'id' => $supplierId,
        'nama' => 'PT Kimia Farma',
        'telp' => '081234567890',
        'alamat' => 'Jl. Veteran No. 10',
        'status' => 1,
        'deleted_at' => null,
        'id_user' => $this->staff->id,
    ]);

    // Tambah minimal hanya nama + status Nonaktif
    $minimalId = $this->postJson(route('v1.master-data.suppliers.store'), [
        'name' => 'PT Medika Jaya',
        'is_active' => false,
    ])
        ->assertCreated()
        ->assertJsonPath('data.phone', null)
        ->assertJsonPath('data.address', null)
        ->assertJsonPath('data.is_active', false)
        ->json('data.id');

    // PATCH parsial tidak menghapus telp atau alamat
    $this->patchJson(route('v1.master-data.suppliers.update', $supplierId), [
        'name' => 'PT Kimia Farma Tbk',
    ])
        ->assertOk()
        ->assertJsonPath('data.name', 'PT Kimia Farma Tbk')
        ->assertJsonPath('data.phone', '081234567890')
        ->assertJsonPath('data.address', 'Jl. Veteran No. 10');

    // Toggle status via endpoint status
    $this->patchJson(route('v1.master-data.suppliers.status', $supplierId), ['is_active' => false])
        ->assertOk()
        ->assertJsonPath('data.is_active', false);

    $this->patchJson(route('v1.master-data.suppliers.status', $supplierId), ['is_active' => true])
        ->assertOk()
        ->assertJsonPath('data.is_active', true);

    // Pencarian literal wildcard '%' & filter status
    $percentId = $this->postJson(route('v1.master-data.suppliers.store'), [
        'name' => 'CV 100% Sehat',
    ])->assertCreated()->json('data.id');

    $this->getJson(route('v1.master-data.suppliers.index', ['search' => '100%']))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $percentId);

    $this->getJson(route('v1.master-data.suppliers.index', ['is_active' => 'false']))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $minimalId);
});

it('memvalidasi batas kolom, karakter latin1, keunikan nama, penggunaan ulang setelah arsip, dan lookup berpaginasi', function () {
    Auth::signIn($this->staff, menus: [Supplier::MENU_LINK]);

    $this->postJson(route('v1.master-data.suppliers.store'), [
        'name' => str_repeat('N', 51),
        'phone' => str_repeat('1', 16),
        'address' => str_repeat('A', 256),
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['name', 'phone', 'address']);

    // Karakter non-latin1 ditolak karena ref_supplier memakai CHARSET=latin1
    $this->postJson(route('v1.master-data.suppliers.store'), [
        'name' => 'Supplier 💊',
        'address' => 'Alamat 🚀',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['name', 'address']);

    $first = $this->postJson(route('v1.master-data.suppliers.store'), [
        'name' => 'PT Kalbe Farma',
        'phone' => '0214445556',
        'address' => 'Jl. Letjen Suprapto',
    ])->assertCreated();
    $firstId = $first->json('data.id');

    $this->postJson(route('v1.master-data.suppliers.store'), [
        'name' => 'pt kalbe farma',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['name']);

    // Update baris sendiri dan mengosongkan telp/alamat dengan null
    $this->putJson(route('v1.master-data.suppliers.update', $firstId), [
        'name' => 'PT Kalbe Farma',
        'phone' => null,
        'address' => null,
        'is_active' => true,
    ])
        ->assertOk()
        ->assertJsonPath('data.phone', null)
        ->assertJsonPath('data.address', null);

    Editor::actAs($this->staff->id, fn (): Supplier => Supplier::create(['nama' => 'PT Phapros', 'status' => 1]));
    Editor::actAs($this->staff->id, fn (): Supplier => Supplier::create(['nama' => 'PT Dexa Medica', 'status' => 1]));
    $inactive = Editor::actAs($this->staff->id, fn (): Supplier => Supplier::create(['nama' => 'Supplier Nonaktif', 'status' => 0]));

    $this->getJson(route('v1.lookups.suppliers', ['per_page' => 2]))
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('meta.total', 3)
        ->assertJsonPath('meta.last_page', 2);

    $this->getJson(route('v1.lookups.suppliers', ['is_active' => 'true', 'ids' => (string) $inactive->id]))
        ->assertOk()
        ->assertJsonCount(4, 'data')
        ->assertJsonFragment(['id' => $inactive->id, 'is_active' => false]);

    // Setelah arsip, nama dapat dipakai ulang
    $this->deleteJson(route('v1.master-data.suppliers.destroy', $firstId))->assertNoContent();
    $this->getJson(route('v1.master-data.suppliers.show', $firstId))->assertNotFound();

    $this->postJson(route('v1.master-data.suppliers.store'), [
        'name' => 'PT Kalbe Farma',
    ])->assertCreated();
});

it('menjaga query daftar konstan dan menolak arsip jika supplier masih dipakai faktur', function () {
    Auth::signIn($this->staff, menus: [Supplier::MENU_LINK]);

    for ($i = 1; $i <= 5; $i++) {
        Editor::actAs($this->staff->id, fn (): Supplier => Supplier::create([
            'nama' => sprintf('Supplier Demo %02d', $i),
            'status' => 1,
        ]));
    }

    $countQueries = function (int $perPage): int {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->getJson(route('v1.master-data.suppliers.index', ['per_page' => $perPage]))->assertOk();
        $count = count(DB::getQueryLog());
        DB::disableQueryLog();

        return $count;
    };

    expect($countQueries(2))->toBe($countQueries(10));

    $supplier = Supplier::query()->firstOrFail();

    $createdFakturTable = ! Schema::hasTable('lgs_faktur');
    if ($createdFakturTable) {
        Schema::create('lgs_faktur', function (Blueprint $table): void {
            $table->integer('id', true);
            $table->string('nomor', 50);
            $table->integer('id_supplier');
            $table->date('tanggal');
            $table->dateTime('deleted_at')->nullable();
            $table->integer('id_user');
        });
    }

    $now = now()->format('Y-m-d H:i:s');
    $fakturId = DB::table('lgs_faktur')->insertGetId([
        'nomor' => 'FKT-001',
        'id_supplier' => $supplier->id,
        'tanggal' => '2026-12-07',
        'deleted_at' => null,
        'id_user' => $this->staff->id,
    ]);

    try {
        $this->deleteJson(route('v1.master-data.suppliers.destroy', $supplier))
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Supplier masih digunakan oleh data faktur. Arsipkan faktur terkait terlebih dahulu.');

        DB::table('lgs_faktur')->where('id', $fakturId)->update(['deleted_at' => $now]);

        $this->deleteJson(route('v1.master-data.suppliers.destroy', $supplier))->assertNoContent();
        expect(Supplier::query()->find($supplier->id))->toBeNull()
            ->and(Supplier::query()->withDeleted()->find($supplier->id)?->status)->toBe(0);
    } finally {
        if ($createdFakturTable) {
            Schema::dropIfExists('lgs_faktur');
        }
    }
});
