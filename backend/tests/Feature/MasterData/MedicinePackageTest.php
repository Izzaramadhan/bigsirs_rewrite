<?php

use App\Enums\ActiveFlag;
use App\Models\MasterData\District;
use App\Models\MasterData\Medicine;
use App\Models\MasterData\MedicinePackage;
use App\Models\MasterData\MedicinePackageItem;
use App\Models\MasterData\MedicineUnit;
use App\Models\User;
use App\Support\Editor;
use Illuminate\Support\Facades\DB;
use Tests\Support\Auth;

beforeEach(function () {
    $this->staff = User::factory()->create();
});

function createTestMedicine(int $userId, array $attributes, ?int $price = null): Medicine
{
    return Editor::actAs($userId, static function () use ($attributes, $price): Medicine {
        $medicine = new Medicine($attributes);
        if ($price !== null) {
            $medicine->harga_jual = $price;
        }
        $medicine->save();

        return $medicine;
    });
}

it('mengatur izin CRUD Master Paket Obat dan lookup obat terkait berdasarkan izin menu', function () {
    $this->getJson(route('v1.master-data.medicine-packages.index'))->assertUnauthorized();
    $this->postJson(route('v1.master-data.medicine-packages.store'), [])->assertUnauthorized();
    $this->getJson(route('v1.lookups.medicine-packages'))->assertUnauthorized();
    $this->getJson(route('v1.lookups.medicines'))->assertUnauthorized();

    Auth::signIn(User::factory()->create(), menus: [District::MENU_LINK]);
    $this->getJson(route('v1.master-data.medicine-packages.index'))->assertForbidden();
    $this->postJson(route('v1.master-data.medicine-packages.store'), [])->assertForbidden();
    $this->getJson(route('v1.lookups.medicine-packages'))->assertForbidden();
    $this->getJson(route('v1.lookups.medicines'))->assertForbidden();

    $unit = Editor::actAs($this->staff->id, fn (): MedicineUnit => MedicineUnit::create(['nama' => 'Tablet', 'status' => '1']));
    $medicine = createTestMedicine($this->staff->id, [
        'kode' => 'OBT-001',
        'nama' => 'Paracetamol 500mg',
        'id_satuan_obat' => $unit->id,
        'status' => '1',
    ], 5000);

    $package = Editor::actAs($this->staff->id, function () use ($medicine): MedicinePackage {
        $pkg = MedicinePackage::create([
            'nama' => 'Paket Demam',
            'harga' => 10000,
            'jumlah' => 2,
            'deskripsi' => 'Paket standar',
            'status' => ActiveFlag::Active,
            'created_at' => (float) now()->timestamp,
        ]);

        MedicinePackageItem::create([
            'id_ref_paket_obat' => $pkg->id,
            'id_ref_obat' => $medicine->id,
            'jumlah' => 2,
            'sub_total' => 10000,
            'status' => ActiveFlag::Active,
        ]);

        return $pkg;
    });

    // Pemilik menu Obat bisa baca /lookups/medicines tetapi ditolak pada CRUD/lookup Master Paket Obat
    Auth::signIn(User::factory()->create(), menus: [Medicine::MENU_LINK]);
    $this->getJson(route('v1.lookups.medicines'))->assertOk()->assertJsonCount(1, 'data');
    $this->getJson(route('v1.master-data.medicine-packages.index'))->assertForbidden();
    $this->getJson(route('v1.lookups.medicine-packages'))->assertForbidden();

    // Pemilik menu Master Paket Obat bisa CRUD paket + lookup obat + lookup paket, tapi 403 di CRUD Obat
    Auth::signIn($this->staff, menus: [MedicinePackage::MENU_LINK]);
    $this->getJson(route('v1.master-data.medicines.index'))->assertForbidden();
    $this->getJson(route('v1.lookups.medicines'))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.name', 'Paracetamol 500mg')
        ->assertJsonPath('data.0.unit', 'Tablet');
    $this->getJson(route('v1.master-data.medicine-packages.index'))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.items.0.medicine.name', 'Paracetamol 500mg');
    $this->getJson(route('v1.master-data.medicine-packages.show', $package))
        ->assertOk()
        ->assertJsonPath('data.name', 'Paket Demam')
        ->assertJsonPath('data.items.0.unit_price', 5000);
    $this->getJson(route('v1.lookups.medicine-packages'))
        ->assertOk()
        ->assertJsonCount(1, 'data');
});

it('menambah, membaca, memperbarui item & parsial, memfilter, dan mempaginasi lookup paket obat', function () {
    $unit = Editor::actAs($this->staff->id, fn (): MedicineUnit => MedicineUnit::create(['nama' => 'Tablet', 'status' => '1']));
    $medA = createTestMedicine($this->staff->id, [
        'kode' => 'OBT-A',
        'nama' => 'Paracetamol',
        'id_satuan_obat' => $unit->id,
        'status' => '1',
    ], 5000);
    $medB = createTestMedicine($this->staff->id, [
        'kode' => 'OBT-B',
        'nama' => 'Ibuprofen',
        'id_satuan_obat' => $unit->id,
        'status' => '1',
    ], 7500);

    Auth::signIn($this->staff, menus: [MedicinePackage::MENU_LINK]);

    $created = $this->postJson(route('v1.master-data.medicine-packages.store'), [
        'name' => ' Paket Demam Dewasa ',
        'price' => 25000,
        'quantity' => 1,
        'description' => ' Deskripsi paket ',
        'items' => [
            ['medicine_id' => $medA->id, 'quantity' => 2, 'unit_price' => 5000, 'subtotal' => 10000],
            ['medicine_id' => $medB->id, 'quantity' => 2, 'unit_price' => 7500, 'subtotal' => 15000],
        ],
    ])
        ->assertCreated()
        ->assertJsonPath('data.name', 'Paket Demam Dewasa')
        ->assertJsonPath('data.price', 25000)
        ->assertJsonPath('data.quantity', 1)
        ->assertJsonPath('data.description', 'Deskripsi paket')
        ->assertJsonPath('data.is_active', true)
        ->assertJsonCount(2, 'data.items');

    $packageId = $created->json('data.id');

    $this->assertDatabaseHas('ref_paket_obat', [
        'id' => $packageId,
        'nama' => 'Paket Demam Dewasa',
        'harga' => 25000,
        'jumlah' => 1,
        'deskripsi' => 'Deskripsi paket',
        'status' => '1',
    ]);

    expect((int) MedicinePackage::query()->findOrFail($packageId)->id_user)->toBe($this->staff->id);

    // PATCH parsial tanpa items menjaga item paket tetap ada
    $this->patchJson(route('v1.master-data.medicine-packages.update', $packageId), [
        'name' => 'Paket Demam Revisi',
    ])
        ->assertOk()
        ->assertJsonPath('data.name', 'Paket Demam Revisi')
        ->assertJsonPath('data.price', 25000)
        ->assertJsonCount(2, 'data.items');

    // PUT mengganti daftar item (hapus medA, simpan medB dengan jumlah baru) -> pivot medA ter-soft-delete
    $this->putJson(route('v1.master-data.medicine-packages.update', $packageId), [
        'name' => 'Paket Nyeri Dewasa',
        'price' => 22500,
        'quantity' => 2,
        'description' => null,
        'items' => [
            ['medicine_id' => $medB->id, 'quantity' => 3, 'unit_price' => 7500, 'subtotal' => 22500],
        ],
    ])
        ->assertOk()
        ->assertJsonPath('data.name', 'Paket Nyeri Dewasa')
        ->assertJsonPath('data.description', null)
        ->assertJsonCount(1, 'data.items')
        ->assertJsonPath('data.items.0.medicine_id', $medB->id)
        ->assertJsonPath('data.items.0.quantity', 3);

    expect(MedicinePackageItem::query()->where('id_ref_paket_obat', $packageId)->count())->toBe(1)
        ->and(MedicinePackageItem::query()->withDeleted()->where('id_ref_paket_obat', $packageId)->count())->toBe(2);

    // Toggle status via endpoint status
    $this->patchJson(route('v1.master-data.medicine-packages.status', $packageId), ['is_active' => false])
        ->assertOk()
        ->assertJsonPath('data.is_active', false);

    $this->patchJson(route('v1.master-data.medicine-packages.status', $packageId), ['is_active' => true])
        ->assertOk()
        ->assertJsonPath('data.is_active', true);

    // Pencarian literal wildcard '%', filter is_active, dan paginasi lookup
    $percentId = $this->postJson(route('v1.master-data.medicine-packages.store'), [
        'name' => 'Paket 100% Herbal',
        'price' => 15000,
        'items' => [['medicine_id' => $medA->id, 'quantity' => 3, 'unit_price' => 5000]],
    ])->assertCreated()->json('data.id');

    $inactiveId = $this->postJson(route('v1.master-data.medicine-packages.store'), [
        'name' => 'Paket Nonaktif',
        'price' => 5000,
        'is_active' => false,
        'items' => [['medicine_id' => $medA->id, 'quantity' => 1, 'unit_price' => 5000]],
    ])->assertCreated()->json('data.id');

    $this->getJson(route('v1.master-data.medicine-packages.index', ['search' => '%']))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $percentId);

    $this->getJson(route('v1.master-data.medicine-packages.index', ['is_active' => 'false']))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $inactiveId);

    $this->getJson(route('v1.lookups.medicine-packages', ['per_page' => 1]))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('meta.total', 2)
        ->assertJsonPath('meta.last_page', 2);

    $this->getJson(route('v1.lookups.medicine-packages', ['is_active' => 'true', 'ids' => (string) $inactiveId]))
        ->assertOk()
        ->assertJsonCount(3, 'data')
        ->assertJsonFragment(['id' => $inactiveId, 'is_active' => false]);
});

it('memvalidasi batas kolom, karakter utf8 BMP, duplikasi item/nama, dan soft-delete berjenjang', function () {
    $medActive = createTestMedicine($this->staff->id, [
        'kode' => 'OBT-ACT',
        'nama' => 'Amoxicillin',
        'status' => '1',
    ], 3000);
    $medInactive = createTestMedicine($this->staff->id, [
        'kode' => 'OBT-OFF',
        'nama' => 'Obat Nonaktif',
        'status' => '0',
    ], 2000);

    Auth::signIn($this->staff, menus: [MedicinePackage::MENU_LINK]);

    $this->postJson(route('v1.master-data.medicine-packages.store'), [
        'name' => 'Paket Salah',
        'price' => -10,
        'description' => str_repeat('a', 46),
        'items' => [],
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['price', 'description', 'items']);

    $this->postJson(route('v1.master-data.medicine-packages.store'), [
        'name' => 'Paket 💊',
        'price' => 3000,
        'items' => [
            ['medicine_id' => $medActive->id, 'quantity' => 1, 'unit_price' => 3000],
        ],
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['name']);

    $this->postJson(route('v1.master-data.medicine-packages.store'), [
        'name' => 'Paket Obat Nonaktif',
        'price' => 2000,
        'items' => [
            ['medicine_id' => $medInactive->id, 'quantity' => 1, 'unit_price' => 2000],
        ],
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['items.0.medicine_id']);

    // Duplikasi medicine_id dalam satu paket ditolak
    $this->postJson(route('v1.master-data.medicine-packages.store'), [
        'name' => 'Paket Ganda',
        'price' => 6000,
        'items' => [
            ['medicine_id' => $medActive->id, 'quantity' => 1, 'unit_price' => 3000],
            ['medicine_id' => $medActive->id, 'quantity' => 1, 'unit_price' => 3000],
        ],
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['items.0.medicine_id', 'items.1.medicine_id']);

    $packageId = $this->postJson(route('v1.master-data.medicine-packages.store'), [
        'name' => 'Paket Anak ≥ 5 Thn',
        'price' => 6000,
        'description' => 'Aman untuk anak usia sekolah',
        'items' => [
            ['medicine_id' => $medActive->id, 'quantity' => 2, 'unit_price' => 3000, 'subtotal' => 6000],
        ],
    ])->assertCreated()->json('data.id');

    // Nama duplikat case-insensitive ditolak
    $this->postJson(route('v1.master-data.medicine-packages.store'), [
        'name' => 'paket anak ≥ 5 thn',
        'price' => 6000,
        'items' => [
            ['medicine_id' => $medActive->id, 'quantity' => 2, 'unit_price' => 3000],
        ],
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['name']);

    // Jika obat dinonaktifkan setelah masuk paket, edit jumlah pada item lama tetap diizinkan
    Editor::actAs($this->staff->id, fn () => $medActive->update(['status' => '0']));

    $this->putJson(route('v1.master-data.medicine-packages.update', $packageId), [
        'name' => 'Paket Anak ≥ 5 Thn',
        'price' => 9000,
        'items' => [
            ['medicine_id' => $medActive->id, 'quantity' => 3, 'unit_price' => 3000, 'subtotal' => 9000],
        ],
    ])
        ->assertOk()
        ->assertJsonPath('data.items.0.quantity', 3);

    // Arsip paket juga mengarsipkan seluruh pivot map_paket_obat, dan nama dapat dipakai lagi
    $this->deleteJson(route('v1.master-data.medicine-packages.destroy', $packageId))->assertNoContent();
    expect(MedicinePackage::query()->find($packageId))->toBeNull()
        ->and(MedicinePackage::query()->withDeleted()->find($packageId)?->status)->toBe(ActiveFlag::Inactive)
        ->and(MedicinePackageItem::query()->where('id_ref_paket_obat', $packageId)->count())->toBe(0);

    Editor::actAs($this->staff->id, fn () => $medActive->update(['status' => '1']));

    $this->postJson(route('v1.master-data.medicine-packages.store'), [
        'name' => 'Paket Anak ≥ 5 Thn',
        'price' => 3000,
        'items' => [
            ['medicine_id' => $medActive->id, 'quantity' => 1, 'unit_price' => 3000],
        ],
    ])->assertCreated();
});

it('menghitung subtotal di backend, menolak overflow int32 dengan 422, dan menjaga jumlah NULL serta status item saat edit nama', function () {
    $med = createTestMedicine($this->staff->id, [
        'kode' => 'OBT-SUB',
        'nama' => 'Cetirizine 10mg',
        'status' => '1',
    ], 10000);

    Auth::signIn($this->staff, menus: [MedicinePackage::MENU_LINK]);

    // 1. Subtotal yang dimanipulasi klien diabaikan dan dihitung ulang di backend (2 * 10000 = 20000)
    $created = $this->postJson(route('v1.master-data.medicine-packages.store'), [
        'name' => 'Paket Hitung Subtotal',
        'price' => 20000,
        'items' => [
            ['medicine_id' => $med->id, 'quantity' => 2, 'unit_price' => 10000, 'subtotal' => 1],
        ],
    ])
        ->assertCreated()
        ->assertJsonPath('data.items.0.subtotal', 20000)
        ->assertJsonPath('data.items.0.unit_price', 10000);

    $this->assertDatabaseHas('map_paket_obat', [
        'id_ref_paket_obat' => $created->json('data.id'),
        'id_ref_obat' => $med->id,
        'jumlah' => 2,
        'sub_total' => 20000,
    ]);

    // 2. Hasil perkalian quantity * unit_price yang melebihi kapasitas int(11) mengembalikan 422, bukan 500
    $this->postJson(route('v1.master-data.medicine-packages.store'), [
        'name' => 'Paket Overflow',
        'price' => 10000,
        'items' => [
            ['medicine_id' => $med->id, 'quantity' => 100000, 'unit_price' => 30000],
        ],
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['items.0.subtotal']);

    // 3. Paket dengan jumlah NULL dan 1 item berstatus nonaktif ('0') mempertahankan keduanya saat edit nama via PUT
    $legacyPackage = Editor::actAs($this->staff->id, function () use ($med): array {
        $pkg = MedicinePackage::create([
            'nama' => 'Paket Legacy',
            'harga' => 10000,
            'jumlah' => null,
            'deskripsi' => null,
            'status' => ActiveFlag::Active,
            'created_at' => (float) now()->timestamp,
        ]);

        $item = MedicinePackageItem::create([
            'id_ref_paket_obat' => $pkg->id,
            'id_ref_obat' => $med->id,
            'jumlah' => 1,
            'sub_total' => 10000,
            'status' => ActiveFlag::Inactive,
        ]);

        return ['package' => $pkg, 'item' => $item];
    });

    $this->putJson(route('v1.master-data.medicine-packages.update', $legacyPackage['package']), [
        'name' => 'Paket Legacy Revisi',
        'price' => 10000,
        'quantity' => null,
        'description' => null,
        'items' => [
            [
                'id' => $legacyPackage['item']->id,
                'medicine_id' => $med->id,
                'quantity' => 1,
                'unit_price' => 10000,
                'subtotal' => 10000,
            ],
        ],
    ])
        ->assertOk()
        ->assertJsonPath('data.name', 'Paket Legacy Revisi')
        ->assertJsonPath('data.quantity', null)
        ->assertJsonPath('data.items.0.is_active', false);

    $this->assertDatabaseHas('ref_paket_obat', [
        'id' => $legacyPackage['package']->id,
        'nama' => 'Paket Legacy Revisi',
        'jumlah' => null,
    ]);
    $this->assertDatabaseHas('map_paket_obat', [
        'id' => $legacyPackage['item']->id,
        'status' => '0',
    ]);
});

it('menjaga jumlah query daftar konstan dengan eager loading saat per_page berubah', function () {
    Auth::signIn($this->staff, menus: [MedicinePackage::MENU_LINK]);

    $med = createTestMedicine($this->staff->id, [
        'kode' => 'OBT-Q',
        'nama' => 'Vitamin C',
        'status' => '1',
    ], 1000);

    for ($i = 1; $i <= 5; $i++) {
        Editor::actAs($this->staff->id, function () use ($i, $med): void {
            $pkg = MedicinePackage::create([
                'nama' => sprintf('Paket Query %02d', $i),
                'harga' => 1000,
                'status' => ActiveFlag::Active,
                'created_at' => (float) now()->timestamp,
            ]);

            MedicinePackageItem::create([
                'id_ref_paket_obat' => $pkg->id,
                'id_ref_obat' => $med->id,
                'jumlah' => 1,
                'sub_total' => 1000,
                'status' => ActiveFlag::Active,
            ]);
        });
    }

    $countQueries = function (int $perPage): int {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->getJson(route('v1.master-data.medicine-packages.index', ['per_page' => $perPage]))->assertOk();
        $count = count(DB::getQueryLog());
        DB::disableQueryLog();

        return $count;
    };

    expect($countQueries(2))->toBe($countQueries(10));
});

it('mempertahankan sub_total item non-divisible ketika hanya mengubah nama paket obat lewat PUT', function () {
    Auth::signIn($this->staff, menus: [MedicinePackage::MENU_LINK]);

    $med = createTestMedicine($this->staff->id, [
        'kode' => 'OBT-RND',
        'nama' => 'Obat Pecahan',
        'status' => '1',
    ], 33);

    $seeded = Editor::actAs($this->staff->id, function () use ($med): array {
        $package = MedicinePackage::create([
            'nama' => 'Paket Non-Divisible',
            'harga' => 100,
            'jumlah' => 1,
            'deskripsi' => 'Legacy subtotal 100 qty 3',
            'status' => ActiveFlag::Active,
            'created_at' => (float) now()->timestamp,
        ]);

        $item = MedicinePackageItem::create([
            'id_ref_paket_obat' => $package->id,
            'id_ref_obat' => $med->id,
            'jumlah' => 3,
            'sub_total' => 100,
            'status' => ActiveFlag::Active,
        ]);

        return compact('package', 'item');
    });

    // Resource membulatkan unit_price menjadi 33, tetapi subtotal tetap 100
    $this->getJson(route('v1.master-data.medicine-packages.show', $seeded['package']->id))
        ->assertOk()
        ->assertJsonPath('data.items.0.unit_price', 33)
        ->assertJsonPath('data.items.0.subtotal', 100);

    // Edit nama saja sambil mengirim payload standar dari form edit -> sub_total tetap 100
    $this->putJson(route('v1.master-data.medicine-packages.update', $seeded['package']->id), [
        'name' => 'Paket Non-Divisible Revisi',
        'price' => 100,
        'quantity' => 1,
        'items' => [
            [
                'id' => $seeded['item']->id,
                'medicine_id' => $med->id,
                'quantity' => 3,
                'unit_price' => 33,
                'subtotal' => 100,
            ],
        ],
    ])
        ->assertOk()
        ->assertJsonPath('data.name', 'Paket Non-Divisible Revisi')
        ->assertJsonPath('data.items.0.subtotal', 100);

    $this->assertDatabaseHas('map_paket_obat', [
        'id' => $seeded['item']->id,
        'jumlah' => 3,
        'sub_total' => 100,
    ]);

    // Edit nama tanpa mengirim ID item (dicocokkan lewat medicine_id) juga harus mempertahankan sub_total 100
    $this->putJson(route('v1.master-data.medicine-packages.update', $seeded['package']->id), [
        'name' => 'Paket Non-Divisible Tanpa ID',
        'price' => 100,
        'quantity' => 1,
        'items' => [
            [
                'medicine_id' => $med->id,
                'quantity' => 3,
                'unit_price' => 33,
                'subtotal' => 100,
            ],
        ],
    ])
        ->assertOk()
        ->assertJsonPath('data.name', 'Paket Non-Divisible Tanpa ID')
        ->assertJsonPath('data.items.0.subtotal', 100);

    $this->assertDatabaseHas('map_paket_obat', [
        'id' => $seeded['item']->id,
        'jumlah' => 3,
        'sub_total' => 100,
    ]);

    // Jika kuantitas atau unit_price berubah, server tetap menghitung ulang subtotal
    $this->putJson(route('v1.master-data.medicine-packages.update', $seeded['package']->id), [
        'name' => 'Paket Non-Divisible Revisi',
        'price' => 132,
        'quantity' => 1,
        'items' => [
            [
                'id' => $seeded['item']->id,
                'medicine_id' => $med->id,
                'quantity' => 4,
                'unit_price' => 33,
                'subtotal' => 1,
            ],
        ],
    ])
        ->assertOk()
        ->assertJsonPath('data.items.0.subtotal', 132);
});

it('mempertahankan sub_total batas INT32 maksimum saat edit nama dan menolak overflow hanya jika rincian diubah', function () {
    Auth::signIn($this->staff, menus: [MedicinePackage::MENU_LINK]);

    $med = createTestMedicine($this->staff->id, [
        'kode' => 'OBT-MAX',
        'nama' => 'Obat Batas Kolom',
        'status' => '1',
    ], 10000);

    $seeded = Editor::actAs($this->staff->id, function () use ($med): array {
        $package = MedicinePackage::create([
            'nama' => 'Paket Maksimal INT32',
            'harga' => 2147483647,
            'jumlah' => 1,
            'status' => ActiveFlag::Active,
            'created_at' => (float) now()->timestamp,
        ]);

        $item = MedicinePackageItem::create([
            'id_ref_paket_obat' => $package->id,
            'id_ref_obat' => $med->id,
            'jumlah' => 2,
            'sub_total' => 2147483647,
            'status' => ActiveFlag::Active,
        ]);

        return compact('package', 'item');
    });

    // Resource menampilkan pembulatan 1073741824 per unit, sedangkan sub_total tersimpan 2147483647
    $this->getJson(route('v1.master-data.medicine-packages.show', $seeded['package']->id))
        ->assertOk()
        ->assertJsonPath('data.items.0.unit_price', 1073741824)
        ->assertJsonPath('data.items.0.subtotal', 2147483647);

    // PATCH nama saja sukses tanpa menyentuh rincian
    $this->patchJson(route('v1.master-data.medicine-packages.update', $seeded['package']->id), [
        'name' => 'Paket Maksimal PATCH',
    ])
        ->assertOk()
        ->assertJsonPath('data.name', 'Paket Maksimal PATCH')
        ->assertJsonPath('data.items.0.subtotal', 2147483647);

    // PUT dengan unit_price pembulatan resource (1073741824) tetap sukses jika jumlah & harga satuan belum diubah
    $this->putJson(route('v1.master-data.medicine-packages.update', $seeded['package']->id), [
        'name' => 'Paket Maksimal PUT',
        'price' => 2147483647,
        'quantity' => 1,
        'items' => [
            [
                'id' => $seeded['item']->id,
                'medicine_id' => $med->id,
                'quantity' => 2,
                'unit_price' => 1073741824,
                'subtotal' => 2147483647,
            ],
        ],
    ])
        ->assertOk()
        ->assertJsonPath('data.items.0.subtotal', 2147483647);

    // PUT tanpa ID item yang dicocokkan lewat medicine_id juga tetap mempertahankan 2147483647
    $this->putJson(route('v1.master-data.medicine-packages.update', $seeded['package']->id), [
        'name' => 'Paket Maksimal PUT Tanpa ID',
        'price' => 2147483647,
        'quantity' => 1,
        'items' => [
            [
                'medicine_id' => $med->id,
                'quantity' => 2,
                'unit_price' => 1073741824,
                'subtotal' => 2147483647,
            ],
        ],
    ])
        ->assertOk()
        ->assertJsonPath('data.items.0.subtotal', 2147483647);

    $this->assertDatabaseHas('map_paket_obat', [
        'id' => $seeded['item']->id,
        'sub_total' => 2147483647,
    ]);

    // Mengubah quantity atau unit_price hingga melebihi INT32 tetap ditolak 422
    $this->putJson(route('v1.master-data.medicine-packages.update', $seeded['package']->id), [
        'name' => 'Paket Maksimal Overflow',
        'price' => 2147483647,
        'quantity' => 1,
        'items' => [
            [
                'id' => $seeded['item']->id,
                'medicine_id' => $med->id,
                'quantity' => 3,
                'unit_price' => 1073741824,
                'subtotal' => 2147483647,
            ],
        ],
    ])->assertUnprocessable()->assertJsonValidationErrors(['items.0.subtotal']);
});

it('mempertahankan jumlah nol atau nilai kosong pada paket obat legacy saat hanya nama yang diubah lewat PATCH', function () {
    Auth::signIn($this->staff, menus: [MedicinePackage::MENU_LINK]);

    $med = createTestMedicine($this->staff->id, [
        'kode' => 'OBT-LGC',
        'nama' => 'Obat Legacy',
        'status' => '1',
    ], 12000);

    $seeded = Editor::actAs($this->staff->id, function () use ($med): array {
        $package = MedicinePackage::create([
            'nama' => 'Paket Legacy Kosong',
            'harga' => null,
            'jumlah' => null,
            'status' => ActiveFlag::Active,
            'created_at' => (float) now()->timestamp,
        ]);

        $item = MedicinePackageItem::create([
            'id_ref_paket_obat' => $package->id,
            'id_ref_obat' => $med->id,
            'jumlah' => 0,
            'sub_total' => 0,
            'status' => ActiveFlag::Active,
        ]);

        return compact('package', 'item');
    });

    $this->patchJson(route('v1.master-data.medicine-packages.update', $seeded['package']->id), [
        'name' => 'Paket Legacy Kosong Revisi',
    ])
        ->assertOk()
        ->assertJsonPath('data.name', 'Paket Legacy Kosong Revisi');

    $row = DB::table('ref_paket_obat')->where('id', $seeded['package']->id)->first();
    $itemRow = DB::table('map_paket_obat')->where('id', $seeded['item']->id)->first();

    expect($row->harga)->toBeNull()
        ->and((int) $itemRow->jumlah)->toBe(0)
        ->and((int) $itemRow->sub_total)->toBe(0);
});

it('mengedit satu item tanpa terhalang item legacy lain bernilai nol atau sub_total NULL dan tanpa mengubah item yang tidak disentuh', function () {
    Auth::signIn($this->staff, menus: [MedicinePackage::MENU_LINK]);

    $medNull = createTestMedicine($this->staff->id, [
        'kode' => 'OBT-NUL',
        'nama' => 'Obat Subtotal Null',
        'status' => '1',
    ], 12000);
    $medZero = createTestMedicine($this->staff->id, [
        'kode' => 'OBT-ZER',
        'nama' => 'Obat Jumlah Nol',
        'status' => '1',
    ], 12000);
    $medB = createTestMedicine($this->staff->id, [
        'kode' => 'OBT-EDT',
        'nama' => 'Obat Diedit',
        'status' => '1',
    ], 5000);

    $seeded = Editor::actAs($this->staff->id, function () use ($medNull, $medZero, $medB): array {
        $package = MedicinePackage::create([
            'nama' => 'Paket Campuran',
            'harga' => 5000,
            'jumlah' => 1,
            'status' => ActiveFlag::Active,
            'created_at' => (float) now()->timestamp,
        ]);

        $itemNull = MedicinePackageItem::create([
            'id_ref_paket_obat' => $package->id,
            'id_ref_obat' => $medNull->id,
            'jumlah' => 1,
            'sub_total' => null,
            'status' => ActiveFlag::Active,
        ]);

        $itemZero = MedicinePackageItem::create([
            'id_ref_paket_obat' => $package->id,
            'id_ref_obat' => $medZero->id,
            'jumlah' => 0,
            'sub_total' => 0,
            'status' => ActiveFlag::Active,
        ]);

        $itemB = MedicinePackageItem::create([
            'id_ref_paket_obat' => $package->id,
            'id_ref_obat' => $medB->id,
            'jumlah' => 1,
            'sub_total' => 5000,
            'status' => ActiveFlag::Active,
        ]);

        return compact('package', 'itemNull', 'itemZero', 'itemB');
    });

    // Respons detail menjaga itemNull bernilai unit_price=null/subtotal=null dan itemZero unit_price=0/subtotal=0
    $this->getJson(route('v1.master-data.medicine-packages.show', $seeded['package']->id))
        ->assertOk()
        ->assertJsonPath('data.items.0.unit_price', null)
        ->assertJsonPath('data.items.0.subtotal', null)
        ->assertJsonPath('data.items.1.quantity', 0)
        ->assertJsonPath('data.items.1.unit_price', 0)
        ->assertJsonPath('data.items.1.subtotal', 0);

    // Edit itemB saja tetap 200 dan tidak mengisi sub_total itemNull menjadi 12000 maupun memblokir jumlah 0 itemZero
    $this->patchJson(route('v1.master-data.medicine-packages.update', $seeded['package']->id), [
        'price' => 10000,
        'items' => [
            [
                'id' => $seeded['itemNull']->id,
                'medicine_id' => $medNull->id,
                'quantity' => 1,
                'unit_price' => null,
                'subtotal' => null,
            ],
            [
                'id' => $seeded['itemZero']->id,
                'medicine_id' => $medZero->id,
                'quantity' => 0,
                'unit_price' => 0,
                'subtotal' => 0,
            ],
            [
                'id' => $seeded['itemB']->id,
                'medicine_id' => $medB->id,
                'quantity' => 2,
                'unit_price' => 5000,
                'subtotal' => 10000,
            ],
        ],
    ])
        ->assertOk()
        ->assertJsonPath('data.items.0.subtotal', null)
        ->assertJsonPath('data.items.1.quantity', 0)
        ->assertJsonPath('data.items.1.subtotal', 0)
        ->assertJsonPath('data.items.2.quantity', 2)
        ->assertJsonPath('data.items.2.subtotal', 10000);

    expect(DB::table('map_paket_obat')->where('id', $seeded['itemNull']->id)->value('sub_total'))->toBeNull()
        ->and((int) DB::table('map_paket_obat')->where('id', $seeded['itemZero']->id)->value('jumlah'))->toBe(0)
        ->and((int) DB::table('map_paket_obat')->where('id', $seeded['itemB']->id)->value('sub_total'))->toBe(10000);

    // Jika itemZero benar-benar diubah (unit_price diubah ke 100) namun quantity tetap 0, tetap ditolak 422
    $this->patchJson(route('v1.master-data.medicine-packages.update', $seeded['package']->id), [
        'items' => [
            [
                'id' => $seeded['itemZero']->id,
                'medicine_id' => $medZero->id,
                'quantity' => 0,
                'unit_price' => 100,
                'subtotal' => 0,
            ],
        ],
    ])->assertUnprocessable()->assertJsonValidationErrors(['items.0.quantity']);
});

it('mengembalikan 422 bukan 500 jika edit bersamaan mengubah subtotal di batas INT32 antara validasi request dan kunci transaksi', function () {
    Auth::signIn($this->staff, menus: [MedicinePackage::MENU_LINK]);

    $med = createTestMedicine($this->staff->id, [
        'kode' => 'OBT-RACE',
        'nama' => 'Obat Simulasi Race',
        'status' => '1',
    ], 10000);

    $seeded = Editor::actAs($this->staff->id, function () use ($med): array {
        $package = MedicinePackage::create([
            'nama' => 'Paket Race INT32',
            'harga' => 2147483647,
            'jumlah' => 1,
            'status' => ActiveFlag::Active,
            'created_at' => (float) now()->timestamp,
        ]);

        $item = MedicinePackageItem::create([
            'id_ref_paket_obat' => $package->id,
            'id_ref_obat' => $med->id,
            'jumlah' => 2,
            'sub_total' => 2147483647,
            'status' => ActiveFlag::Active,
        ]);

        return compact('package', 'item');
    });

    // Simulasikan transaksi lain mengubah baris setelah withValidator() membaca map_paket_obat dan sebelum lockForUpdate()
    $raceTriggered = false;
    DB::listen(function ($query) use (&$raceTriggered, $seeded): void {
        if ($raceTriggered) {
            return;
        }

        if (str_contains($query->sql, 'map_paket_obat') && str_contains(strtolower($query->sql), 'select')) {
            $raceTriggered = true;
            DB::table('map_paket_obat')
                ->where('id', $seeded['item']->id)
                ->update([
                    'jumlah' => 1,
                    'sub_total' => 1073741824,
                ]);
        }
    });

    $this->putJson(route('v1.master-data.medicine-packages.update', $seeded['package']->id), [
        'name' => 'Paket Race Revisi',
        'price' => 2147483647,
        'quantity' => 1,
        'items' => [
            [
                'id' => $seeded['item']->id,
                'medicine_id' => $med->id,
                'quantity' => 2,
                'unit_price' => 1073741824,
                'subtotal' => 2147483647,
            ],
        ],
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['items.0.subtotal']);

    expect($raceTriggered)->toBeTrue()
        ->and((int) DB::table('map_paket_obat')->where('id', $seeded['item']->id)->value('sub_total'))->toBe(1073741824);
});

it('memulihkan sub_total lama saat payload mengirim ulang jumlah dan harga satuan awal meski subtotal terhitung 99', function () {
    Auth::signIn($this->staff, menus: [MedicinePackage::MENU_LINK]);

    $med = createTestMedicine($this->staff->id, [
        'kode' => 'OBT-REV',
        'nama' => 'Obat Revert Subtotal',
        'status' => '1',
    ], 33);

    $seeded = Editor::actAs($this->staff->id, function () use ($med): array {
        $package = MedicinePackage::create([
            'nama' => 'Paket Revert 100',
            'harga' => 100,
            'jumlah' => 1,
            'status' => ActiveFlag::Active,
            'created_at' => (float) now()->timestamp,
        ]);

        $item = MedicinePackageItem::create([
            'id_ref_paket_obat' => $package->id,
            'id_ref_obat' => $med->id,
            'jumlah' => 3,
            'sub_total' => 100,
            'status' => ActiveFlag::Active,
        ]);

        return compact('package', 'item');
    });

    $this->putJson(route('v1.master-data.medicine-packages.update', $seeded['package']->id), [
        'name' => 'Paket Revert 100 Revisi',
        'price' => 99,
        'quantity' => 1,
        'items' => [
            [
                'id' => $seeded['item']->id,
                'medicine_id' => $med->id,
                'quantity' => 3,
                'unit_price' => 33,
                'subtotal' => 99,
            ],
        ],
    ])
        ->assertOk()
        ->assertJsonPath('data.items.0.subtotal', 100);

    expect((int) DB::table('map_paket_obat')->where('id', $seeded['item']->id)->value('sub_total'))->toBe(100);
});

it('mencegah form lama menimpa edit form lain melalui perubahan per item dan pengecekan versi paket', function () {
    Auth::signIn($this->staff, menus: [MedicinePackage::MENU_LINK]);

    $medA = createTestMedicine($this->staff->id, [
        'kode' => 'OBT-CON-A',
        'nama' => 'Obat Simulasi A',
        'status' => '1',
    ], 33);
    $medB = createTestMedicine($this->staff->id, [
        'kode' => 'OBT-CON-B',
        'nama' => 'Obat Simulasi B',
        'status' => '1',
    ], 5000);

    $seeded = Editor::actAs($this->staff->id, function () use ($medA, $medB): array {
        $package = MedicinePackage::create([
            'nama' => 'Paket Simulasi Dua Form',
            'harga' => 5100,
            'jumlah' => 1,
            'status' => ActiveFlag::Active,
            'created_at' => (float) now()->timestamp,
        ]);

        $itemA = MedicinePackageItem::create([
            'id_ref_paket_obat' => $package->id,
            'id_ref_obat' => $medA->id,
            'jumlah' => 3,
            'sub_total' => 100,
            'status' => ActiveFlag::Active,
        ]);

        $itemB = MedicinePackageItem::create([
            'id_ref_paket_obat' => $package->id,
            'id_ref_obat' => $medB->id,
            'jumlah' => 1,
            'sub_total' => 5000,
            'status' => ActiveFlag::Active,
        ]);

        return compact('package', 'itemA', 'itemB');
    });

    // Form 1 & Form 2 memuat detail awal + versi paket
    $initialShow = $this->getJson(route('v1.master-data.medicine-packages.show', $seeded['package']->id))
        ->assertOk();
    $initialVersion = $initialShow->json('data.version');
    expect($initialVersion)->toBeString()->not->toBeEmpty();

    // Form 1 mengubah subtotal item A menjadi 150
    $this->patchJson(route('v1.master-data.medicine-packages.update', $seeded['package']->id), [
        'item_changes' => [
            'upsert' => [
                [
                    'id' => $seeded['itemA']->id,
                    'medicine_id' => $medA->id,
                    'quantity' => 3,
                    'unit_price' => 50,
                    'subtotal' => 150,
                    'expected_quantity' => 3,
                    'expected_subtotal' => 100,
                ],
            ],
            'remove_ids' => [],
        ],
    ])
        ->assertOk()
        ->assertJsonPath('data.items.0.subtotal', 150)
        ->assertJsonPath('data.price', 5150);

    // Jika klien mencoba menimpa daftar lengkap dengan version lama, API menolak 409 Conflict
    $this->putJson(route('v1.master-data.medicine-packages.update', $seeded['package']->id), [
        'name' => 'Paket Simulasi Dua Form',
        'price' => 10100,
        'quantity' => 1,
        'version' => $initialVersion,
        'items' => [
            [
                'id' => $seeded['itemA']->id,
                'medicine_id' => $medA->id,
                'quantity' => 3,
                'unit_price' => 33,
                'subtotal' => 100,
            ],
            [
                'id' => $seeded['itemB']->id,
                'medicine_id' => $medB->id,
                'quantity' => 2,
                'unit_price' => 5000,
                'subtotal' => 10000,
            ],
        ],
    ])->assertStatus(409);

    expect((int) DB::table('map_paket_obat')->where('id', $seeded['itemA']->id)->value('sub_total'))->toBe(150);

    // Form 2 yang hanya mengubah item B lewat item_changes tetap sukses (200) tanpa menurunkan subtotal item A
    $this->patchJson(route('v1.master-data.medicine-packages.update', $seeded['package']->id), [
        'item_changes' => [
            'upsert' => [
                [
                    'id' => $seeded['itemB']->id,
                    'medicine_id' => $medB->id,
                    'quantity' => 2,
                    'unit_price' => 5000,
                    'subtotal' => 10000,
                    'expected_quantity' => 1,
                    'expected_subtotal' => 5000,
                ],
            ],
            'remove_ids' => [],
        ],
    ])
        ->assertOk()
        ->assertJsonPath('data.items.0.subtotal', 150)
        ->assertJsonPath('data.items.1.subtotal', 10000)
        ->assertJsonPath('data.price', 10150);

    expect((int) DB::table('map_paket_obat')->where('id', $seeded['itemA']->id)->value('sub_total'))->toBe(150)
        ->and((int) DB::table('map_paket_obat')->where('id', $seeded['itemB']->id)->value('sub_total'))->toBe(10000);

    // Mengubah item yang SAMA (item A) dengan expected_subtotal basi juga ditolak 409 Conflict
    $this->patchJson(route('v1.master-data.medicine-packages.update', $seeded['package']->id), [
        'item_changes' => [
            'upsert' => [
                [
                    'id' => $seeded['itemA']->id,
                    'medicine_id' => $medA->id,
                    'quantity' => 4,
                    'unit_price' => 33,
                    'subtotal' => 132,
                    'expected_quantity' => 3,
                    'expected_subtotal' => 100,
                ],
            ],
            'remove_ids' => [],
        ],
    ])->assertStatus(409);
});
