<?php

use App\Enums\ActiveFlag;
use App\Models\Logistics\Invoice;
use App\Models\Logistics\InvoiceDetail;
use App\Models\Logistics\StockLog;
use App\Models\Logistics\StockMutation;
use App\Models\Logistics\StockMutationDetail;
use App\Models\Logistics\StockMutationDetailLot;
use App\Models\MasterData\District;
use App\Models\MasterData\Medicine;
use App\Models\MasterData\MedicineUnit;
use App\Models\MasterData\Supplier;
use App\Models\MasterData\Warehouse;
use App\Models\User;
use App\Support\Editor;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\Support\Auth;

beforeEach(function (): void {
    $this->staff = User::factory()->create();
});

/**
 * @return array{
 *     supplier: Supplier,
 *     unit: MedicineUnit,
 *     sourceWarehouse: Warehouse,
 *     targetWarehouse: Warehouse,
 *     thirdWarehouse: Warehouse,
 *     inactiveWarehouse: Warehouse,
 *     medicineA: Medicine,
 *     medicineB: Medicine,
 *     inactiveMedicine: Medicine,
 *     lotA1: StockLog,
 *     lotA2: StockLog,
 *     lotB1: StockLog,
 * }
 */
function seedMutationFixtures(int $userId): array
{
    return Editor::actAs($userId, static function (): array {
        $supplier = Supplier::create(['nama' => 'PT Kimia Farma', 'status' => 1]);
        $unit = MedicineUnit::create(['nama' => 'Tablet', 'status' => '1']);

        $sourceWarehouse = Warehouse::create(['kode' => 'GDG-01', 'nama' => 'Gudang Utama', 'status' => ActiveFlag::Active]);
        $targetWarehouse = Warehouse::create(['kode' => 'GDG-02', 'nama' => 'Gudang Rawat Inap', 'status' => ActiveFlag::Active]);
        $thirdWarehouse = Warehouse::create(['kode' => 'GDG-03', 'nama' => 'Gudang IGD', 'status' => ActiveFlag::Active]);
        $inactiveWarehouse = Warehouse::create(['kode' => 'GDG-00', 'nama' => 'Gudang Arsip', 'status' => ActiveFlag::Inactive]);

        $medicineA = Medicine::create(['kode' => 'OBT-A', 'nama' => 'Paracetamol 500mg', 'id_satuan_obat' => $unit->id, 'status' => '1']);
        $medicineB = Medicine::create(['kode' => 'OBT-B', 'nama' => 'Amoxicillin 500mg', 'id_satuan_obat' => $unit->id, 'status' => '1']);
        $inactiveMedicine = Medicine::create(['kode' => 'OBT-0', 'nama' => 'Obat Nonaktif', 'id_satuan_obat' => $unit->id, 'status' => '0']);

        $invoice = Invoice::create([
            'nomor' => 'FKT-MUT-SEED-01',
            'id_supplier' => $supplier->id,
            'tanggal' => '2026-12-01',
            'jumlah' => 50000,
            'diskon' => 0,
            'ppn' => 0,
            'total' => 50000,
            'lunas' => 1,
            'status' => 1,
        ]);

        $fdA1 = InvoiceDetail::create([
            'id_lgs_faktur' => $invoice->id,
            'id_obat' => $medicineA->id,
            'qty' => 4,
            'harga_beli' => 1000,
            'diskon' => '0',
            'ed' => '2027-01-15',
            'batch' => 'BATCH-A1',
            'status' => 1,
            'qty_send' => 4,
        ]);
        $lotA1 = StockLog::create([
            'id_lgs_faktur_detail' => $fdA1->id,
            'id_gudang' => $sourceWarehouse->id,
            'qty' => 4,
            'tanggal_transaksi' => '2026-12-01 08:00:00',
            'harga_jual' => 1500,
            'status' => 1,
        ]);

        $fdA2 = InvoiceDetail::create([
            'id_lgs_faktur' => $invoice->id,
            'id_obat' => $medicineA->id,
            'qty' => 10,
            'harga_beli' => 1000,
            'diskon' => '0',
            'ed' => '2027-08-20',
            'batch' => 'BATCH-A2',
            'status' => 1,
            'qty_send' => 10,
        ]);
        $lotA2 = StockLog::create([
            'id_lgs_faktur_detail' => $fdA2->id,
            'id_gudang' => $sourceWarehouse->id,
            'qty' => 10,
            'tanggal_transaksi' => '2026-12-01 08:00:00',
            'harga_jual' => 1800,
            'status' => 1,
        ]);

        $fdB1 = InvoiceDetail::create([
            'id_lgs_faktur' => $invoice->id,
            'id_obat' => $medicineB->id,
            'qty' => 8,
            'harga_beli' => 2000,
            'diskon' => '0',
            'ed' => '2028-03-10',
            'batch' => 'BATCH-B1',
            'status' => 1,
            'qty_send' => 8,
        ]);
        $lotB1 = StockLog::create([
            'id_lgs_faktur_detail' => $fdB1->id,
            'id_gudang' => $sourceWarehouse->id,
            'qty' => 8,
            'tanggal_transaksi' => '2026-12-01 08:00:00',
            'harga_jual' => 2500,
            'status' => 1,
        ]);

        return compact(
            'supplier',
            'unit',
            'sourceWarehouse',
            'targetWarehouse',
            'thirdWarehouse',
            'inactiveWarehouse',
            'medicineA',
            'medicineB',
            'inactiveMedicine',
            'lotA1',
            'lotA2',
            'lotB1',
        );
    });
}

function completeMutationWorkflow(mixed $test, int $mutationId): void
{
    $test->postJson(route('v1.logistics.mutations.submit', $mutationId))->assertOk();
    $test->postJson(route('v1.logistics.mutations.approve', $mutationId))->assertOk();
    $test->postJson(route('v1.logistics.mutations.ship', $mutationId))->assertOk();
    $test->postJson(route('v1.logistics.mutations.receive', $mutationId))->assertOk();
}

it('mengatur izin Mutasi, lookup stok gudang, dan lookup gudang sesuai izin menu', function (): void {
    $this->getJson(route('v1.logistics.mutations.index'))->assertUnauthorized();
    $this->getJson(route('v1.logistics.mutations.summary'))->assertUnauthorized();
    $this->getJson(route('v1.logistics.mutations.export'))->assertUnauthorized();
    $this->postJson(route('v1.logistics.mutations.store'), [])->assertUnauthorized();
    $this->getJson(route('v1.logistics.warehouse-stocks', ['warehouse_id' => 1]))->assertUnauthorized();
    $this->getJson(route('v1.lookups.warehouses'))->assertUnauthorized();

    Auth::signIn(User::factory()->create(), menus: [District::MENU_LINK]);
    $this->getJson(route('v1.logistics.mutations.index'))->assertForbidden();
    $this->postJson(route('v1.logistics.mutations.store'), [])->assertForbidden();
    $this->getJson(route('v1.logistics.warehouse-stocks', ['warehouse_id' => 1]))->assertForbidden();
    $this->getJson(route('v1.lookups.warehouses'))->assertForbidden();

    // Pemilik menu Gudang atau Faktur boleh membaca lookup gudang, tetapi ditolak pada endpoint Mutasi
    Auth::signIn(User::factory()->create(), menus: [Warehouse::MENU_LINK]);
    $this->getJson(route('v1.lookups.warehouses'))->assertOk();
    $this->getJson(route('v1.logistics.mutations.index'))->assertForbidden();
    $this->getJson(route('v1.logistics.warehouse-stocks', ['warehouse_id' => 1]))->assertForbidden();

    Auth::signIn(User::factory()->create(), menus: [Invoice::MENU_LINK]);
    $this->getJson(route('v1.lookups.warehouses'))->assertOk();
    $this->getJson(route('v1.logistics.mutations.index'))->assertForbidden();
    $this->getJson(route('v1.logistics.warehouse-stocks', ['warehouse_id' => 1]))->assertForbidden();

    $fixtures = seedMutationFixtures($this->staff->id);

    // Pemilik menu Mutasi boleh akses penuh daftar/detail/tambah/ekspor Mutasi, warehouse-stocks, dan lookups/warehouses
    Auth::signIn($this->staff, menus: [StockMutation::MENU_LINK]);
    $this->getJson(route('v1.lookups.warehouses'))->assertOk();
    $this->getJson(route('v1.logistics.warehouse-stocks', ['warehouse_id' => $fixtures['sourceWarehouse']->id]))
        ->assertOk()
        ->assertJsonCount(3, 'data');
    $this->getJson(route('v1.logistics.mutations.index'))->assertOk();
    $this->getJson(route('v1.logistics.mutations.summary'))->assertOk();
    $this->get(route('v1.logistics.mutations.export'))->assertOk();

    // Tetapi tidak memberi izin CRUD Gudang atau Faktur
    $this->getJson(route('v1.master-data.warehouses.index'))->assertForbidden();
    $this->postJson(route('v1.master-data.warehouses.store'), ['name' => 'Test'])->assertForbidden();
    $this->getJson(route('v1.logistics.invoices.index'))->assertForbidden();
});

it('mengambil stok gudang terpaginasi urutan FEFO dan menolak gudang kosong atau nonaktif', function (): void {
    $fixtures = seedMutationFixtures($this->staff->id);
    Auth::signIn($this->staff, menus: [StockMutation::MENU_LINK]);

    $this->getJson(route('v1.logistics.warehouse-stocks'))->assertUnprocessable()
        ->assertJsonValidationErrors(['warehouse_id']);

    $this->getJson(route('v1.logistics.warehouse-stocks', ['warehouse_id' => $fixtures['inactiveWarehouse']->id]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['warehouse_id']);

    // Halaman 1 per_page=2 urutan FEFO: BATCH-A1 (2027-01-15), BATCH-A2 (2027-08-20)
    $this->getJson(route('v1.logistics.warehouse-stocks', [
        'warehouse_id' => $fixtures['sourceWarehouse']->id,
        'per_page' => 2,
        'page' => 1,
    ]))
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('meta.total', 3)
        ->assertJsonPath('meta.last_page', 2)
        ->assertJsonPath('data.0.batch_number', 'BATCH-A1')
        ->assertJsonPath('data.1.batch_number', 'BATCH-A2');

    // Pencarian batch
    $this->getJson(route('v1.logistics.warehouse-stocks', [
        'warehouse_id' => $fixtures['sourceWarehouse']->id,
        'search' => 'BATCH-B1',
    ]))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.medicine_name', 'Amoxicillin 500mg');
});

it('memindahkan lot spesifik dan multi-lot FEFO dengan jumlah keluar sama dengan masuk serta menambah lot tujuan yang sudah ada', function (): void {
    $fixtures = seedMutationFixtures($this->staff->id);
    Auth::signIn($this->staff, menus: [StockMutation::MENU_LINK]);

    // 1. Multi-lot FEFO untuk medicineA (qty=9 -> ambil 4 dari lotA1 [habis=0], 5 dari lotA2 [sisa=5])
    $first = $this->postJson(route('v1.logistics.mutations.store'), [
        'mutation_date' => '2026-12-09',
        'source_warehouse_id' => $fixtures['sourceWarehouse']->id,
        'target_warehouse_id' => $fixtures['targetWarehouse']->id,
        'notes' => 'Distribusi FEFO',
        'items' => [
            [
                'medicine_id' => $fixtures['medicineA']->id,
                'quantity' => 9,
            ],
        ],
    ])
        ->assertCreated()
        ->assertJsonPath('data.workflow_status', 'draft')
        ->assertJsonPath('data.total_quantity', 9)
        ->assertJsonPath('data.item_count', 2)
        ->assertJsonCount(2, 'data.items');

    $firstId = $first->json('data.id');

    $this->assertDatabaseHas('lgs_mutasi', [
        'id' => $firstId,
        'id_gudang_asal' => $fixtures['sourceWarehouse']->id,
        'id_gudang_tujuan' => $fixtures['targetWarehouse']->id,
        'note' => 'Distribusi FEFO',
        'tanggal' => '2026-12-09',
        'id_user' => $this->staff->id,
        'status' => 1,
    ]);

    // Tahap draf -> ajukan -> setujui belum memindahkan stok
    expect($fixtures['lotA1']->fresh()->qty)->toBe(4)
        ->and($fixtures['lotA2']->fresh()->qty)->toBe(10);

    $this->postJson(route('v1.logistics.mutations.submit', $firstId))
        ->assertOk()
        ->assertJsonPath('data.workflow_status', 'pending_approval');
    $this->postJson(route('v1.logistics.mutations.approve', $firstId))
        ->assertOk()
        ->assertJsonPath('data.workflow_status', 'approved');

    expect($fixtures['lotA1']->fresh()->qty)->toBe(4)
        ->and($fixtures['lotA2']->fresh()->qty)->toBe(10);

    // Kirim barang memotong saldo gudang asal secara atomik tanpa langsung masuk ke tujuan
    $this->postJson(route('v1.logistics.mutations.ship', $firstId))
        ->assertOk()
        ->assertJsonPath('data.workflow_status', 'shipped');

    expect($fixtures['lotA1']->fresh()->qty)->toBe(0)
        ->and($fixtures['lotA2']->fresh()->qty)->toBe(5)
        ->and(StockLog::query()->where('id_gudang', $fixtures['targetWarehouse']->id)->count())->toBe(0);

    // Konfirmasi penerimaan menambah lot tujuan dengan jumlah masuk sama dengan keluar (4 dan 5)
    $this->postJson(route('v1.logistics.mutations.receive', $firstId))
        ->assertOk()
        ->assertJsonPath('data.workflow_status', 'received');

    $this->assertDatabaseHas('lgs_log_stok', [
        'id_lgs_faktur_detail' => $fixtures['lotA1']->id_lgs_faktur_detail,
        'id_gudang' => $fixtures['targetWarehouse']->id,
        'qty' => 4,
        'harga_jual' => 1500,
    ]);
    $this->assertDatabaseHas('lgs_log_stok', [
        'id_lgs_faktur_detail' => $fixtures['lotA2']->id_lgs_faktur_detail,
        'id_gudang' => $fixtures['targetWarehouse']->id,
        'qty' => 5,
        'harga_jual' => 1800,
    ]);

    // 2. Mutasi lot spesifik lotA2 lagi sebesar 2 -> menambah lotA2 di targetWarehouse dari 5 menjadi 7 (tidak menduplikasi baris stok)
    $second = $this->postJson(route('v1.logistics.mutations.store'), [
        'mutation_date' => '2026-12-09',
        'source_warehouse_id' => $fixtures['sourceWarehouse']->id,
        'target_warehouse_id' => $fixtures['targetWarehouse']->id,
        'items' => [
            [
                'warehouse_stock_id' => $fixtures['lotA2']->id,
                'medicine_id' => $fixtures['medicineA']->id,
                'quantity' => 2,
            ],
        ],
    ])->assertCreated();

    completeMutationWorkflow($this, $second->json('data.id'));

    expect($fixtures['lotA2']->fresh()->qty)->toBe(3);

    $targetLotA2Rows = StockLog::query()
        ->where('id_gudang', $fixtures['targetWarehouse']->id)
        ->where('id_lgs_faktur_detail', $fixtures['lotA2']->id_lgs_faktur_detail)
        ->get();

    expect($targetLotA2Rows)->toHaveCount(1)
        ->and($targetLotA2Rows->first()->qty)->toBe(7);

    // Konservasi total fisik medicineA: total awal = 4 + 10 = 14 -> sisa asal (0+3) + tujuan (4+7) = 14
    $totalSourceA = $fixtures['lotA1']->fresh()->qty + $fixtures['lotA2']->fresh()->qty;
    $totalTargetA = (int) StockLog::query()
        ->where('id_gudang', $fixtures['targetWarehouse']->id)
        ->sum('qty');
    expect($totalSourceA + $totalTargetA)->toBe(14);
});

it('menolak validasi 422, klik ganda melebihi stok, lot gudang lain, kuantitas pecahan, dan rollback atomik bila satu item gagal', function (): void {
    $fixtures = seedMutationFixtures($this->staff->id);
    Auth::signIn($this->staff, menus: [StockMutation::MENU_LINK]);

    // Gudang asal dan tujuan sama
    $this->postJson(route('v1.logistics.mutations.store'), [
        'mutation_date' => '2026-12-09',
        'source_warehouse_id' => $fixtures['sourceWarehouse']->id,
        'target_warehouse_id' => $fixtures['sourceWarehouse']->id,
        'items' => [[
            'warehouse_stock_id' => $fixtures['lotB1']->id,
            'medicine_id' => $fixtures['medicineB']->id,
            'quantity' => 1,
        ]],
    ])->assertUnprocessable()->assertJsonValidationErrors(['target_warehouse_id']);

    // Kuantitas pecahan ditolak 422 (tidak dibulatkan diam-diam)
    $this->postJson(route('v1.logistics.mutations.store'), [
        'mutation_date' => '2026-12-09',
        'source_warehouse_id' => $fixtures['sourceWarehouse']->id,
        'target_warehouse_id' => $fixtures['targetWarehouse']->id,
        'items' => [[
            'warehouse_stock_id' => $fixtures['lotB1']->id,
            'medicine_id' => $fixtures['medicineB']->id,
            'quantity' => 2.5,
        ]],
    ])->assertUnprocessable()->assertJsonValidationErrors(['items.0.quantity']);

    // Gudang nonaktif / obat nonaktif
    $this->postJson(route('v1.logistics.mutations.store'), [
        'mutation_date' => '2026-12-09',
        'source_warehouse_id' => $fixtures['sourceWarehouse']->id,
        'target_warehouse_id' => $fixtures['inactiveWarehouse']->id,
        'items' => [[
            'medicine_id' => $fixtures['inactiveMedicine']->id,
            'quantity' => 1,
        ]],
    ])->assertUnprocessable()->assertJsonValidationErrors(['target_warehouse_id', 'items.0.medicine_id']);

    // warehouse_stock_id milik obat berbeda (spoofing lot)
    $this->postJson(route('v1.logistics.mutations.store'), [
        'mutation_date' => '2026-12-09',
        'source_warehouse_id' => $fixtures['sourceWarehouse']->id,
        'target_warehouse_id' => $fixtures['targetWarehouse']->id,
        'items' => [[
            'warehouse_stock_id' => $fixtures['lotB1']->id,
            'medicine_id' => $fixtures['medicineA']->id,
            'quantity' => 1,
        ]],
    ])->assertUnprocessable()->assertJsonValidationErrors(['items.0.warehouse_stock_id']);

    // Rollback atomik: item 1 cukup (lotB1 qty 3 <= 8), item 2 melebihi saldo (lotA1 qty 99 > 4) -> semua batal
    $this->postJson(route('v1.logistics.mutations.store'), [
        'mutation_date' => '2026-12-09',
        'source_warehouse_id' => $fixtures['sourceWarehouse']->id,
        'target_warehouse_id' => $fixtures['targetWarehouse']->id,
        'items' => [
            [
                'warehouse_stock_id' => $fixtures['lotB1']->id,
                'medicine_id' => $fixtures['medicineB']->id,
                'quantity' => 3,
            ],
            [
                'warehouse_stock_id' => $fixtures['lotA1']->id,
                'medicine_id' => $fixtures['medicineA']->id,
                'quantity' => 99,
            ],
        ],
    ])->assertUnprocessable()->assertJsonValidationErrors(['items.1.quantity']);

    expect(StockMutation::query()->withDeleted()->count())->toBe(0)
        ->and(StockMutationDetail::query()->withDeleted()->count())->toBe(0)
        ->and($fixtures['lotB1']->fresh()->qty)->toBe(8)
        ->and($fixtures['lotA1']->fresh()->qty)->toBe(4);

    // Simulasi dua mutasi bersaing pada lot sama: mutasi 1 kirim 6 dari lotB1 (sisa 2), mutasi 2 kirim 6 ditolak 422
    $payloadDoubleClick = [
        'mutation_date' => '2026-12-09',
        'source_warehouse_id' => $fixtures['sourceWarehouse']->id,
        'target_warehouse_id' => $fixtures['targetWarehouse']->id,
        'items' => [[
            'warehouse_stock_id' => $fixtures['lotB1']->id,
            'medicine_id' => $fixtures['medicineB']->id,
            'quantity' => 6,
        ]],
    ];

    $firstDouble = $this->postJson(route('v1.logistics.mutations.store'), $payloadDoubleClick)->assertCreated();
    $secondDouble = $this->postJson(route('v1.logistics.mutations.store'), $payloadDoubleClick)->assertCreated();

    $this->postJson(route('v1.logistics.mutations.submit', $firstDouble->json('data.id')))->assertOk();
    $this->postJson(route('v1.logistics.mutations.approve', $firstDouble->json('data.id')))->assertOk();
    $this->postJson(route('v1.logistics.mutations.submit', $secondDouble->json('data.id')))->assertOk();
    $this->postJson(route('v1.logistics.mutations.approve', $secondDouble->json('data.id')))->assertOk();

    $this->postJson(route('v1.logistics.mutations.ship', $firstDouble->json('data.id')))->assertOk();
    $this->postJson(route('v1.logistics.mutations.ship', $secondDouble->json('data.id')))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['items']);

    expect($fixtures['lotB1']->fresh()->qty)->toBe(2);
});

it('memfilter daftar, detail, summary konsisten, ekspor CSV bebas formula injection, dan bebas N+1', function (): void {
    $fixtures = seedMutationFixtures($this->staff->id);
    Auth::signIn($this->staff, menus: [StockMutation::MENU_LINK]);

    $first = $this->postJson(route('v1.logistics.mutations.store'), [
        'mutation_date' => '2026-12-01',
        'source_warehouse_id' => $fixtures['sourceWarehouse']->id,
        'target_warehouse_id' => $fixtures['targetWarehouse']->id,
        'notes' => 'Distribusi rutin pagi',
        'items' => [[
            'warehouse_stock_id' => $fixtures['lotB1']->id,
            'medicine_id' => $fixtures['medicineB']->id,
            'quantity' => 3,
        ]],
    ])->assertCreated();

    $second = $this->postJson(route('v1.logistics.mutations.store'), [
        'mutation_date' => '2026-12-05',
        'source_warehouse_id' => $fixtures['sourceWarehouse']->id,
        'target_warehouse_id' => $fixtures['thirdWarehouse']->id,
        'notes' => '=CMD("calc") Berbahaya',
        'items' => [[
            'warehouse_stock_id' => $fixtures['lotA1']->id,
            'medicine_id' => $fixtures['medicineA']->id,
            'quantity' => 2,
        ]],
    ])->assertCreated();

    completeMutationWorkflow($this, $first->json('data.id'));
    completeMutationWorkflow($this, $second->json('data.id'));

    // Detail endpoint
    $this->getJson(route('v1.logistics.mutations.show', $first->json('data.id')))
        ->assertOk()
        ->assertJsonPath('data.source_warehouse', 'Gudang Utama')
        ->assertJsonPath('data.target_warehouse', 'Gudang Rawat Inap')
        ->assertJsonPath('data.items.0.medicine_name', 'Amoxicillin 500mg')
        ->assertJsonPath('data.items.0.batch_number', 'BATCH-B1')
        ->assertJsonPath('data.items.0.quantity', 3)
        ->assertJsonPath('data.items.0.unit_price', 2500)
        ->assertJsonPath('data.items.0.subtotal', 7500);

    // Filter target_warehouse_id + summary sinkron
    $this->getJson(route('v1.logistics.mutations.index', [
        'target_warehouse_id' => $fixtures['thirdWarehouse']->id,
    ]))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.target_warehouse', 'Gudang IGD');

    $this->getJson(route('v1.logistics.mutations.summary', [
        'target_warehouse_id' => $fixtures['thirdWarehouse']->id,
    ]))
        ->assertOk()
        ->assertJsonPath('data.total_count', 1)
        ->assertJsonPath('data.estimated_value', 3000) // 2 * harga_jual 1500
        ->assertJsonPath('data.top_target', 'Gudang IGD')
        ->assertJsonPath('data.integrity_ok', true);

    // Ekspor CSV mengikuti filter & menetralkan formula
    $csv = $this->get(route('v1.logistics.mutations.export', [
        'target_warehouse_id' => $fixtures['thirdWarehouse']->id,
    ]));
    $csv->assertOk();
    $content = $csv->streamedContent();
    expect($content)
        ->toContain('Nomor Mutasi')
        ->toContain('"\'=CMD(""calc"") Berbahaya"')
        ->not->toContain('Distribusi rutin pagi');

    // Bebas N+1: menambah transaksi baru tidak menaikkan jumlah query index
    DB::enableQueryLog();
    $this->getJson(route('v1.logistics.mutations.index', ['per_page' => 15]))->assertOk();
    $baselineQueryCount = count(DB::getQueryLog());
    DB::flushQueryLog();
    DB::disableQueryLog();

    for ($i = 1; $i <= 3; $i++) {
        $this->postJson(route('v1.logistics.mutations.store'), [
            'mutation_date' => '2026-12-08',
            'source_warehouse_id' => $fixtures['sourceWarehouse']->id,
            'target_warehouse_id' => $fixtures['thirdWarehouse']->id,
            'notes' => "Batch N1 {$i}",
            'items' => [[
                'warehouse_stock_id' => $fixtures['lotA2']->id,
                'medicine_id' => $fixtures['medicineA']->id,
                'quantity' => 1,
            ]],
        ])->assertCreated();
    }

    DB::enableQueryLog();
    $this->getJson(route('v1.logistics.mutations.index', ['per_page' => 15]))->assertOk()->assertJsonCount(5, 'data');
    $scaledQueryCount = count(DB::getQueryLog());
    DB::disableQueryLog();

    expect($scaledQueryCount)->toBe($baselineQueryCount);
});

it('mencegah pemindahan stok ganda saat retry dengan kunci idempotensi meski saldo cukup dan menyinkronkan harga ringkasan dengan detail', function (): void {
    $fixtures = seedMutationFixtures($this->staff->id);
    Auth::signIn($this->staff, menus: [StockMutation::MENU_LINK]);

    // Ubah harga lotA1 (total saldo 10 -> lotA1 = 4) -> uji lotB1 (saldo awal 8, kirim 2 unit dua kali -> sisa cukup untuk kedua kali!)
    $payloadIdempotent = [
        'mutation_date' => '2026-12-09',
        'source_warehouse_id' => $fixtures['sourceWarehouse']->id,
        'target_warehouse_id' => $fixtures['targetWarehouse']->id,
        'notes' => 'Retry idempoten',
        'items' => [[
            'warehouse_stock_id' => $fixtures['lotB1']->id,
            'medicine_id' => $fixtures['medicineB']->id,
            'quantity' => 2,
        ]],
    ];

    $firstRes = $this->withHeaders(['Idempotency-Key' => 'mut-retry-001'])
        ->postJson(route('v1.logistics.mutations.store'), $payloadIdempotent)
        ->assertCreated();

    // Hapus seluruh cache sebelum retry -> DB-backed idempotency harus tetap mencegah mutasi ganda
    Cache::flush();

    $secondRes = $this->withHeaders(['Idempotency-Key' => 'mut-retry-001'])
        ->postJson(route('v1.logistics.mutations.store'), $payloadIdempotent)
        ->assertOk()
        ->assertHeader('Idempotent-Replayed', 'true');

    expect($secondRes->json('data.id'))->toBe($firstRes->json('data.id'))
        ->and(StockMutation::query()->count())->toBe(1)
        ->and($fixtures['lotB1']->fresh()->qty)->toBe(8);

    $this->assertDatabaseHas('lgs_mutasi_idempotency', [
        'id_user' => $this->staff->id,
        'id_mutasi' => $firstRes->json('data.id'),
    ]);

    $mutId = $firstRes->json('data.id');
    $this->postJson(route('v1.logistics.mutations.submit', $mutId))->assertOk();
    $this->postJson(route('v1.logistics.mutations.approve', $mutId))->assertOk();
    $this->postJson(route('v1.logistics.mutations.ship', $mutId))
        ->assertOk()
        ->assertJsonPath('data.workflow_status', 'shipped');
    // Retry ship harus idempoten (tidak memotong stok 2 kali)
    $this->postJson(route('v1.logistics.mutations.ship', $mutId))
        ->assertOk()
        ->assertJsonPath('data.workflow_status', 'shipped');

    expect($fixtures['lotB1']->fresh()->qty)->toBe(6);

    $this->postJson(route('v1.logistics.mutations.receive', $mutId))
        ->assertOk()
        ->assertJsonPath('data.workflow_status', 'received');
    // Retry receive harus idempoten (tidak menambah stok tujuan 2 kali)
    $this->postJson(route('v1.logistics.mutations.receive', $mutId))
        ->assertOk()
        ->assertJsonPath('data.workflow_status', 'received');

    $targetStock = StockLog::query()
        ->where('id_gudang', $fixtures['targetWarehouse']->id)
        ->where('id_lgs_faktur_detail', $fixtures['lotB1']->id_lgs_faktur_detail)
        ->firstOrFail();
    expect($targetStock->qty)->toBe(2);

    // Kunci idempotensi sama tapi payload berbeda ditolak 422
    $this->withHeaders(['Idempotency-Key' => 'mut-retry-001'])
        ->postJson(route('v1.logistics.mutations.store'), [
            ...$payloadIdempotent,
            'items' => [[
                'warehouse_stock_id' => $fixtures['lotB1']->id,
                'medicine_id' => $fixtures['medicineB']->id,
                'quantity' => 3,
            ]],
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['idempotency_key']);

    // Naikkan harga_jual di gudang tujuan untuk lot faktur yang sama -> ringkasan & detail harus tetap konsisten memakai harga asal (2500 -> 5000, bukan 9900 -> 19800)
    $targetStock->harga_jual = 9900;
    $targetStock->save();

    $detailRes = $this->getJson(route('v1.logistics.mutations.show', $firstRes->json('data.id')))->assertOk();
    $summaryRes = $this->getJson(route('v1.logistics.mutations.summary'))->assertOk();

    expect((float) $detailRes->json('data.total_value'))->toBe(5000.0)
        ->and((float) $detailRes->json('data.items.0.subtotal'))->toBe(5000.0)
        ->and((float) $summaryRes->json('data.estimated_value'))->toBe(5000.0);

    // Buat mutasi historis tanpa lgs_mutasi_detail_lots (simulasi data pra-rewrite) untuk verifikasi fallback lot aktif vs nonaktif/0
    $legacyMut = Editor::actAs($this->staff->id, static function () use ($fixtures): StockMutation {
        $fixtures['medicineB']->harga_jual = 2000;
        $fixtures['medicineB']->save();

        $oldZeroLog = StockLog::create([
            'id_lgs_faktur_detail' => $fixtures['lotB1']->id_lgs_faktur_detail,
            'id_gudang' => $fixtures['sourceWarehouse']->id,
            'qty' => 0,
            'tanggal_transaksi' => '2026-12-08 08:00:00',
            'harga_jual' => 9000,
            'status' => 1,
        ]);

        $fixtures['lotB1']->harga_jual = 0;
        $fixtures['lotB1']->save();

        $mut = StockMutation::create([
            'id_gudang_asal' => $fixtures['sourceWarehouse']->id,
            'id_gudang_tujuan' => $fixtures['targetWarehouse']->id,
            'note' => 'Legacy fallback test',
            'tanggal' => '2026-12-09',
            'status' => 1,
        ]);

        StockMutationDetail::create([
            'id_mutasi' => $mut->id,
            'id_lgs_faktur_detail' => $oldZeroLog->id_lgs_faktur_detail,
            'qty' => 2,
            'status' => 1,
        ]);

        return $mut;
    });

    $syncedDetail = $this->getJson(route('v1.logistics.mutations.show', $legacyMut->id))->assertOk();
    $syncedSummary = $this->getJson(route('v1.logistics.mutations.summary', ['search' => 'Legacy fallback test']))->assertOk();

    expect((float) $syncedDetail->json('data.total_value'))->toBe(18000.0)
        ->and((float) $syncedDetail->json('data.items.0.unit_price'))->toBe(9000.0)
        ->and((float) $syncedSummary->json('data.estimated_value'))->toBe(18000.0);

    // Lot nonaktif (status = 0, harga 2500) vs lot aktif (status = 1, harga 9000) di gudang asal -> detail & ringkasan harus sama-sama pilih lot aktif 9000
    Editor::actAs($this->staff->id, static function () use ($fixtures): void {
        StockLog::where('id_gudang', $fixtures['sourceWarehouse']->id)
            ->where('id_lgs_faktur_detail', $fixtures['lotB1']->id_lgs_faktur_detail)
            ->where('id', $fixtures['lotB1']->id)
            ->update(['harga_jual' => 2500, 'status' => 0]);
    });

    $activeDetail = $this->getJson(route('v1.logistics.mutations.show', $legacyMut->id))->assertOk();
    $activeSummary = $this->getJson(route('v1.logistics.mutations.summary', ['search' => 'Legacy fallback test']))->assertOk();

    expect((float) $activeDetail->json('data.total_value'))->toBe(18000.0)
        ->and((float) $activeDetail->json('data.items.0.unit_price'))->toBe(9000.0)
        ->and((float) $activeSummary->json('data.estimated_value'))->toBe(18000.0);

    // Dua lot aktif berbeda harga (1800 vs 9000) untuk detail faktur sama: pilih lot 9000 harus tersimpan di lgs_mutasi_detail_lots dan tidak berubah ke 1800
    $splitLots = Editor::actAs($this->staff->id, static function () use ($fixtures): array {
        $fdSplit = InvoiceDetail::create([
            'id_lgs_faktur' => $fixtures['lotA1']->fakturDetail->id_lgs_faktur,
            'id_obat' => $fixtures['medicineA']->id,
            'qty' => 20,
            'harga_beli' => 4.125,
            'diskon' => '0',
            'ed' => '2028-01-15',
            'batch' => 'BATCH-SPLIT',
            'status' => 1,
            'qty_send' => 20,
        ]);

        $lotCheap = StockLog::create([
            'id_lgs_faktur_detail' => $fdSplit->id,
            'id_gudang' => $fixtures['sourceWarehouse']->id,
            'qty' => 5,
            'tanggal_transaksi' => '2026-12-09 07:00:00',
            'harga_jual' => 1800,
            'status' => 1,
        ]);

        $lotExpensive = StockLog::create([
            'id_lgs_faktur_detail' => $fdSplit->id,
            'id_gudang' => $fixtures['sourceWarehouse']->id,
            'qty' => 5,
            'tanggal_transaksi' => '2026-12-09 07:05:00',
            'harga_jual' => 9000,
            'status' => 1,
        ]);

        return ['cheap' => $lotCheap, 'expensive' => $lotExpensive, 'fd' => $fdSplit];
    });

    $splitRes = $this->withHeaders(['Idempotency-Key' => 'mut-split-lot-001'])
        ->postJson(route('v1.logistics.mutations.store'), [
            'mutation_date' => '2026-12-09',
            'source_warehouse_id' => $fixtures['sourceWarehouse']->id,
            'target_warehouse_id' => $fixtures['thirdWarehouse']->id,
            'notes' => 'Pilih lot mahal 9000',
            'items' => [[
                'warehouse_stock_id' => $splitLots['expensive']->id,
                'medicine_id' => $fixtures['medicineA']->id,
                'quantity' => 2,
            ]],
        ])->assertCreated();

    completeMutationWorkflow($this, $splitRes->json('data.id'));

    $splitShow = $this->getJson(route('v1.logistics.mutations.show', $splitRes->json('data.id')))->assertOk();
    $splitSummary = $this->getJson(route('v1.logistics.mutations.summary', ['search' => 'Pilih lot mahal 9000']))->assertOk();

    expect($splitLots['cheap']->fresh()->qty)->toBe(5)
        ->and($splitLots['expensive']->fresh()->qty)->toBe(3)
        ->and((float) $splitShow->json('data.items.0.unit_price'))->toBe(9000.0)
        ->and((float) $splitShow->json('data.total_value'))->toBe(18000.0)
        ->and((float) $splitSummary->json('data.estimated_value'))->toBe(18000.0);

    // Uji pembulatan half-up DECIMAL(20,6) 4.125 -> 4.13 di MySQL 5.7 & SQLite
    Editor::actAs($this->staff->id, static function () use ($fixtures, $splitLots): void {
        $fixtures['medicineA']->harga_jual = 4.125;
        $fixtures['medicineA']->save();

        $lotHalf = StockLog::create([
            'id_lgs_faktur_detail' => $splitLots['fd']->id,
            'id_gudang' => $fixtures['sourceWarehouse']->id,
            'qty' => 3,
            'tanggal_transaksi' => '2026-12-09 07:10:00',
            'harga_jual' => 0,
            'status' => 1,
        ]);

        $mutRound = StockMutation::create([
            'id_gudang_asal' => $fixtures['sourceWarehouse']->id,
            'id_gudang_tujuan' => $fixtures['thirdWarehouse']->id,
            'note' => 'Mutasi 4.125',
            'tanggal' => '2026-12-09',
            'status' => 1,
        ]);

        $detRound = StockMutationDetail::create([
            'id_mutasi' => $mutRound->id,
            'id_lgs_faktur_detail' => $splitLots['fd']->id,
            'qty' => 1,
            'status' => 1,
        ]);

        StockMutationDetailLot::create([
            'id_mutasi_detail' => $detRound->id,
            'id_lgs_log_stok_asal' => $lotHalf->id,
            'harga_satuan' => 4.125,
            'created_at' => now(),
        ]);
    });

    $mutRoundModel = StockMutation::query()->where('note', 'Mutasi 4.125')->firstOrFail();
    $roundShow = $this->getJson(route('v1.logistics.mutations.show', $mutRoundModel->id))->assertOk();
    $roundSummary = $this->getJson(route('v1.logistics.mutations.summary', ['search' => 'Mutasi 4.125']))->assertOk();

    expect((float) $roundShow->json('data.total_value'))->toBe(4.13)
        ->and((float) $roundSummary->json('data.estimated_value'))->toBe(4.13);

    // Presisi historis 2.1249996 (tanpa pembulatan 6 desimal di tengah) harus konsisten 2.12 di detail dan summary
    $mutSubHalf = Editor::actAs($this->staff->id, static function () use ($fixtures, $splitLots): StockMutation {
        $mut = StockMutation::create([
            'id_gudang_asal' => $fixtures['sourceWarehouse']->id,
            'id_gudang_tujuan' => $fixtures['thirdWarehouse']->id,
            'note' => 'Mutasi 2.1249996',
            'tanggal' => '2026-12-09',
            'status' => 1,
        ]);

        $det = StockMutationDetail::create([
            'id_mutasi' => $mut->id,
            'id_lgs_faktur_detail' => $splitLots['fd']->id,
            'qty' => 1,
            'status' => 1,
        ]);

        StockMutationDetailLot::create([
            'id_mutasi_detail' => $det->id,
            'id_lgs_log_stok_asal' => $splitLots['cheap']->id,
            'harga_satuan' => 2.1249996,
            'created_at' => now(),
        ]);

        return $mut;
    });

    $subHalfShow = $this->getJson(route('v1.logistics.mutations.show', $mutSubHalf->id))->assertOk();
    $subHalfSummary = $this->getJson(route('v1.logistics.mutations.summary', ['search' => 'Mutasi 2.1249996']))->assertOk();

    expect((float) $subHalfShow->json('data.total_value'))->toBe(2.12)
        ->and((float) $subHalfSummary->json('data.estimated_value'))->toBe(2.12);

    // Fallback lot harga 0 menyamakan aturan API stok (master obat 5000, bukan lot gudang lain 1800)
    $zeroLotSetup = Editor::actAs($this->staff->id, static function () use ($fixtures): array {
        $fixtures['medicineB']->harga_jual = 5000;
        $fixtures['medicineB']->save();

        $fdZero = InvoiceDetail::create([
            'id_lgs_faktur' => $fixtures['lotB1']->fakturDetail->id_lgs_faktur,
            'id_obat' => $fixtures['medicineB']->id,
            'qty' => 10,
            'harga_beli' => 1200,
            'diskon' => '0',
            'ed' => '2028-03-01',
            'batch' => 'BATCH-ZERO-FALLBACK',
            'status' => 1,
            'qty_send' => 10,
        ]);

        StockLog::create([
            'id_lgs_faktur_detail' => $fdZero->id,
            'id_gudang' => $fixtures['targetWarehouse']->id,
            'qty' => 5,
            'tanggal_transaksi' => '2026-12-09 07:15:00',
            'harga_jual' => 1800,
            'status' => 1,
        ]);

        $zeroSourceLot = StockLog::create([
            'id_lgs_faktur_detail' => $fdZero->id,
            'id_gudang' => $fixtures['sourceWarehouse']->id,
            'qty' => 4,
            'tanggal_transaksi' => '2026-12-09 07:20:00',
            'harga_jual' => 0,
            'status' => 1,
        ]);

        return ['zeroSourceLot' => $zeroSourceLot];
    });

    $stockLookupRes = $this->getJson(route('v1.logistics.warehouse-stocks', [
        'warehouse_id' => $fixtures['sourceWarehouse']->id,
        'search' => 'BATCH-ZERO-FALLBACK',
    ]))->assertOk();
    expect((float) $stockLookupRes->json('data.0.selling_price'))->toBe(5000.0);

    $fallbackSaveRes = $this->withHeaders(['Idempotency-Key' => 'mut-zero-fallback-001'])
        ->postJson(route('v1.logistics.mutations.store'), [
            'mutation_date' => '2026-12-09',
            'source_warehouse_id' => $fixtures['sourceWarehouse']->id,
            'target_warehouse_id' => $fixtures['thirdWarehouse']->id,
            'notes' => 'Fallback master 5000',
            'items' => [[
                'warehouse_stock_id' => $zeroLotSetup['zeroSourceLot']->id,
                'medicine_id' => $fixtures['medicineB']->id,
                'quantity' => 2,
            ]],
        ])->assertCreated();

    expect((float) $fallbackSaveRes->json('data.items.0.unit_price'))->toBe(5000.0)
        ->and((float) $fallbackSaveRes->json('data.total_value'))->toBe(10000.0);

    // Harga beli faktur negatif (-200) ketika harga lot dan master obat nol -> lookup stok & mutasi tersimpan sama-sama 0 (bukan -200)
    $negativePurchaseLot = Editor::actAs($this->staff->id, static function () use ($fixtures): StockLog {
        $fixtures['medicineB']->harga_jual = 0;
        $fixtures['medicineB']->save();

        $fdNeg = InvoiceDetail::create([
            'id_lgs_faktur' => $fixtures['lotB1']->fakturDetail->id_lgs_faktur,
            'id_obat' => $fixtures['medicineB']->id,
            'qty' => 5,
            'harga_beli' => -200,
            'diskon' => '0',
            'ed' => '2028-04-01',
            'batch' => 'BATCH-NEG-BUY',
            'status' => 1,
            'qty_send' => 5,
        ]);

        return StockLog::create([
            'id_lgs_faktur_detail' => $fdNeg->id,
            'id_gudang' => $fixtures['sourceWarehouse']->id,
            'qty' => 5,
            'tanggal_transaksi' => '2026-12-09 07:25:00',
            'harga_jual' => 0,
            'status' => 1,
        ]);
    });

    $negStockLookup = $this->getJson(route('v1.logistics.warehouse-stocks', [
        'warehouse_id' => $fixtures['sourceWarehouse']->id,
        'search' => 'BATCH-NEG-BUY',
    ]))->assertOk();
    expect((float) $negStockLookup->json('data.0.selling_price'))->toBe(0.0);

    $negSaveRes = $this->withHeaders(['Idempotency-Key' => 'mut-neg-buy-001'])
        ->postJson(route('v1.logistics.mutations.store'), [
            'mutation_date' => '2026-12-09',
            'source_warehouse_id' => $fixtures['sourceWarehouse']->id,
            'target_warehouse_id' => $fixtures['thirdWarehouse']->id,
            'notes' => 'Neg buy fallback zero',
            'items' => [[
                'warehouse_stock_id' => $negativePurchaseLot->id,
                'medicine_id' => $fixtures['medicineB']->id,
                'quantity' => 2,
            ]],
        ])->assertCreated();

    expect((float) $negSaveRes->json('data.items.0.unit_price'))->toBe(0.0)
        ->and((float) $negSaveRes->json('data.total_value'))->toBe(0.0);
});

it('tetap menghitung harga lot tersimpan jika rincian faktur sudah hilang', function (): void {
    Auth::signIn($this->staff, menus: [StockMutation::MENU_LINK]);
    $fixtures = seedMutationFixtures($this->staff->id);

    $mutation = Editor::actAs($this->staff->id, static function () use ($fixtures): StockMutation {
        $mutation = StockMutation::create([
            'id_gudang_asal' => $fixtures['sourceWarehouse']->id,
            'id_gudang_tujuan' => $fixtures['targetWarehouse']->id,
            'note' => 'Mutasi dengan harga lot tersimpan',
            'tanggal' => '2026-12-09',
            'status' => 1,
        ]);
        $detail = StockMutationDetail::create([
            'id_mutasi' => $mutation->id,
            'id_lgs_faktur_detail' => 99999999,
            'qty' => 2,
            'status' => 1,
        ]);
        StockMutationDetailLot::create([
            'id_mutasi_detail' => $detail->id,
            'id_lgs_log_stok_asal' => $fixtures['lotA1']->id,
            'harga_satuan' => 9000,
            'created_at' => now(),
        ]);

        return $mutation;
    });

    $this->getJson(route('v1.logistics.mutations.show', $mutation->id))
        ->assertOk()
        ->assertJsonPath('data.total_value', 18000);
    $this->getJson(route('v1.logistics.mutations.summary'))
        ->assertOk()
        ->assertJsonPath('data.estimated_value', 18000);
});

it('mendukung edit dan hapus draf, penolakan, pembatalan dari status dikirim, transaksi pembalik, dan log riwayat status', function (): void {
    $fixtures = seedMutationFixtures($this->staff->id);
    Auth::signIn($this->staff, menus: [StockMutation::MENU_LINK]);

    // 1. Draf dapat diperbarui dan dihapus tanpa mengubah stok
    $draft = $this->postJson(route('v1.logistics.mutations.store'), [
        'mutation_date' => '2026-12-09',
        'source_warehouse_id' => $fixtures['sourceWarehouse']->id,
        'target_warehouse_id' => $fixtures['targetWarehouse']->id,
        'notes' => 'Draf awal',
        'items' => [[
            'warehouse_stock_id' => $fixtures['lotA1']->id,
            'medicine_id' => $fixtures['medicineA']->id,
            'quantity' => 2,
        ]],
    ])->assertCreated();

    $draftId = $draft->json('data.id');

    $this->putJson(route('v1.logistics.mutations.update', $draftId), [
        'mutation_date' => '2026-12-10',
        'source_warehouse_id' => $fixtures['sourceWarehouse']->id,
        'target_warehouse_id' => $fixtures['targetWarehouse']->id,
        'notes' => 'Draf direvisi',
        'items' => [[
            'warehouse_stock_id' => $fixtures['lotA1']->id,
            'medicine_id' => $fixtures['medicineA']->id,
            'quantity' => 3,
        ]],
    ])
        ->assertOk()
        ->assertJsonPath('data.notes', 'Draf direvisi')
        ->assertJsonPath('data.total_quantity', 3);

    $this->deleteJson(route('v1.logistics.mutations.destroy', $draftId))->assertNoContent();
    $this->assertDatabaseHas('lgs_mutasi', ['id' => $draftId, 'status' => 0]);

    // 2. Pengajuan dapat ditolak dengan alasan
    $rejectMut = $this->postJson(route('v1.logistics.mutations.store'), [
        'mutation_date' => '2026-12-10',
        'source_warehouse_id' => $fixtures['sourceWarehouse']->id,
        'target_warehouse_id' => $fixtures['targetWarehouse']->id,
        'items' => [[
            'warehouse_stock_id' => $fixtures['lotA1']->id,
            'medicine_id' => $fixtures['medicineA']->id,
            'quantity' => 2,
        ]],
    ])->assertCreated();
    $rejectId = $rejectMut->json('data.id');

    $this->postJson(route('v1.logistics.mutations.submit', $rejectId))->assertOk();
    $this->postJson(route('v1.logistics.mutations.reject', $rejectId), [
        'reason' => 'Jumlah melebihi kebutuhan mingguan',
    ])
        ->assertOk()
        ->assertJsonPath('data.workflow_status', 'rejected')
        ->assertJsonPath('data.reject_reason', 'Jumlah melebihi kebutuhan mingguan');

    // 3. Pembatalan setelah dikirim mengembalikan stok gudang asal
    $cancelMut = $this->postJson(route('v1.logistics.mutations.store'), [
        'mutation_date' => '2026-12-10',
        'source_warehouse_id' => $fixtures['sourceWarehouse']->id,
        'target_warehouse_id' => $fixtures['targetWarehouse']->id,
        'items' => [[
            'warehouse_stock_id' => $fixtures['lotB1']->id,
            'medicine_id' => $fixtures['medicineB']->id,
            'quantity' => 5,
        ]],
    ])->assertCreated();
    $cancelId = $cancelMut->json('data.id');

    $this->postJson(route('v1.logistics.mutations.submit', $cancelId))->assertOk();
    $this->postJson(route('v1.logistics.mutations.approve', $cancelId))->assertOk();
    $this->postJson(route('v1.logistics.mutations.ship', $cancelId))->assertOk();
    expect($fixtures['lotB1']->fresh()->qty)->toBe(3);

    $this->postJson(route('v1.logistics.mutations.cancel', $cancelId), [
        'reason' => 'Pengiriman dibatalkan karena kesalahan alamat',
    ])
        ->assertOk()
        ->assertJsonPath('data.workflow_status', 'cancelled')
        ->assertJsonPath('data.cancel_reason', 'Pengiriman dibatalkan karena kesalahan alamat');

    expect($fixtures['lotB1']->fresh()->qty)->toBe(8);

    // 4. Transaksi pembalik setelah diterima mengembalikan stok dari tujuan ke asal + log status lengkap
    $revOrigin = $this->postJson(route('v1.logistics.mutations.store'), [
        'mutation_date' => '2026-12-10',
        'source_warehouse_id' => $fixtures['sourceWarehouse']->id,
        'target_warehouse_id' => $fixtures['targetWarehouse']->id,
        'notes' => 'Mutasi yang akan dibalik',
        'items' => [[
            'warehouse_stock_id' => $fixtures['lotB1']->id,
            'medicine_id' => $fixtures['medicineB']->id,
            'quantity' => 4,
        ]],
    ])->assertCreated();
    $originId = $revOrigin->json('data.id');

    completeMutationWorkflow($this, $originId);

    $targetLotB = StockLog::query()
        ->where('id_gudang', $fixtures['targetWarehouse']->id)
        ->where('id_lgs_faktur_detail', $fixtures['lotB1']->id_lgs_faktur_detail)
        ->firstOrFail();

    expect($fixtures['lotB1']->fresh()->qty)->toBe(4)
        ->and($targetLotB->qty)->toBe(4);

    $reversalRes = $this->postJson(route('v1.logistics.mutations.reverse', $originId), [
        'reason' => 'Retur kelebihan distribusi',
    ])
        ->assertCreated()
        ->assertJsonPath('data.workflow_status', 'received')
        ->assertJsonPath('data.reversed_mutation_id', $originId)
        ->assertJsonPath('data.reversal_reason', 'Retur kelebihan distribusi');

    $reversalId = $reversalRes->json('data.id');

    expect($fixtures['lotB1']->fresh()->qty)->toBe(8)
        ->and($targetLotB->fresh()->qty)->toBe(0);

    // Reversal ulang pada mutasi yang sama idempoten mengembalikan mutasi pembalik yg sama (200) tanpa stok ganda
    $this->postJson(route('v1.logistics.mutations.reverse', $originId), [
        'reason' => 'Retur ulang',
    ])
        ->assertOk()
        ->assertJsonPath('data.id', $reversalId);

    expect($fixtures['lotB1']->fresh()->qty)->toBe(8);

    // Mutasi pembalik tidak dapat dibalik kembali
    $this->postJson(route('v1.logistics.mutations.reverse', $reversalId), [
        'reason' => 'Coba balik mutasi pembalik',
    ])->assertConflict();

    $originShow = $this->getJson(route('v1.logistics.mutations.show', $originId))
        ->assertOk()
        ->assertJsonPath('data.reversal_mutation_id', $reversalId);
    expect(count($originShow->json('data.status_logs')))->toBeGreaterThanOrEqual(5);

    // Filter workflow_status & penolakan reversal bila stok tujuan tidak mencukupi
    $insufficientMut = $this->postJson(route('v1.logistics.mutations.store'), [
        'mutation_date' => '2026-12-10',
        'source_warehouse_id' => $fixtures['sourceWarehouse']->id,
        'target_warehouse_id' => $fixtures['targetWarehouse']->id,
        'items' => [[
            'warehouse_stock_id' => $fixtures['lotA1']->id,
            'medicine_id' => $fixtures['medicineA']->id,
            'quantity' => 3,
        ]],
    ])->assertCreated();
    $insufficientId = $insufficientMut->json('data.id');
    completeMutationWorkflow($this, $insufficientId);

    $targetLotA1 = StockLog::query()
        ->where('id_gudang', $fixtures['targetWarehouse']->id)
        ->where('id_lgs_faktur_detail', $fixtures['lotA1']->id_lgs_faktur_detail)
        ->firstOrFail();
    Editor::actAs($this->staff->id, static function () use ($targetLotA1): void {
        $targetLotA1->qty = 1;
        $targetLotA1->save();
    });

    $this->postJson(route('v1.logistics.mutations.reverse', $insufficientId), [
        'reason' => 'Stok tujuan sudah terpakai sebagian',
    ])->assertUnprocessable();

    $this->getJson(route('v1.logistics.mutations.index', ['workflow_status' => 'cancelled']))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $cancelId);
});

it('mencegah stok negatif ketika satu lot dipilih dua kali melalui ID stok dan nomor batch atau agregasi pengiriman', function (): void {
    $fixtures = seedMutationFixtures($this->staff->id);
    Auth::signIn($this->staff, menus: [StockMutation::MENU_LINK]);

    // 1. Pilihan ganda atas lot yang sama (10 unit lotA2): baris 1 via warehouse_stock_id (6), baris 2 via batch_number BATCH-A2 (6)
    $this->postJson(route('v1.logistics.mutations.store'), [
        'mutation_date' => '2026-12-10',
        'source_warehouse_id' => $fixtures['sourceWarehouse']->id,
        'target_warehouse_id' => $fixtures['targetWarehouse']->id,
        'items' => [
            [
                'warehouse_stock_id' => $fixtures['lotA2']->id,
                'medicine_id' => $fixtures['medicineA']->id,
                'quantity' => 6,
            ],
            [
                'medicine_id' => $fixtures['medicineA']->id,
                'batch_number' => 'BATCH-A2',
                'quantity' => 6,
            ],
        ],
    ])->assertUnprocessable()->assertJsonValidationErrors(['items.1.quantity']);

    expect($fixtures['lotA2']->fresh()->qty)->toBe(10);

    // 2. Pengamanan lapis kedua pada submit/ship: meski ada draf dengan 2 baris mengarah ke lotA2 total 12 > 10, ship menolak 422 & stok tetap 10
    $staffId = $this->staff->id;
    $brokenDraft = Editor::actAs($staffId, static function () use ($fixtures, $staffId): StockMutation {
        $mut = StockMutation::create([
            'id_gudang_asal' => $fixtures['sourceWarehouse']->id,
            'id_gudang_tujuan' => $fixtures['targetWarehouse']->id,
            'note' => 'Draf duplikat lot',
            'tanggal' => '2026-12-10',
            'status' => 1,
        ]);
        $mut->state()->create(['status' => 'approved', 'approved_at' => now(), 'approved_by' => $staffId]);
        foreach ([6, 6] as $qty) {
            $d = StockMutationDetail::create([
                'id_mutasi' => $mut->id,
                'id_lgs_faktur_detail' => $fixtures['lotA2']->id_lgs_faktur_detail,
                'qty' => $qty,
                'status' => 1,
            ]);
            StockMutationDetailLot::create([
                'id_mutasi_detail' => $d->id,
                'id_lgs_log_stok_asal' => $fixtures['lotA2']->id,
                'harga_satuan' => 1800,
                'created_at' => now(),
            ]);
        }

        return $mut;
    });

    $this->postJson(route('v1.logistics.mutations.ship', $brokenDraft->id))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['items']);

    expect($fixtures['lotA2']->fresh()->qty)->toBe(10)
        ->and($brokenDraft->fresh()->state->status)->toBe('approved');
});

it('mengalokasikan baris lot spesifik sebelum baris batch agar hasil tidak bergantung pada urutan baris', function (): void {
    $fixtures = seedMutationFixtures($this->staff->id);
    Auth::signIn($this->staff, menus: [StockMutation::MENU_LINK]);

    [$lotShared1, $lotShared2] = Editor::actAs($this->staff->id, static function () use ($fixtures): array {
        $invoiceId = $fixtures['lotA1']->fakturDetail->id_lgs_faktur;
        $fd1 = InvoiceDetail::create([
            'id_lgs_faktur' => $invoiceId,
            'id_obat' => $fixtures['medicineA']->id,
            'qty' => 10,
            'harga_beli' => 1000,
            'diskon' => '0',
            'ed' => '2028-02-01',
            'batch' => 'BATCH-SHARED',
            'status' => 1,
            'qty_send' => 10,
        ]);
        $fd2 = InvoiceDetail::create([
            'id_lgs_faktur' => $invoiceId,
            'id_obat' => $fixtures['medicineA']->id,
            'qty' => 10,
            'harga_beli' => 1000,
            'diskon' => '0',
            'ed' => '2028-06-01',
            'batch' => 'BATCH-SHARED',
            'status' => 1,
            'qty_send' => 10,
        ]);

        return [
            StockLog::create([
                'id_lgs_faktur_detail' => $fd1->id,
                'id_gudang' => $fixtures['sourceWarehouse']->id,
                'qty' => 10,
                'tanggal_transaksi' => '2026-12-09 08:00:00',
                'harga_jual' => 1500,
                'status' => 1,
            ]),
            StockLog::create([
                'id_lgs_faktur_detail' => $fd2->id,
                'id_gudang' => $fixtures['sourceWarehouse']->id,
                'qty' => 10,
                'tanggal_transaksi' => '2026-12-09 08:05:00',
                'harga_jual' => 1500,
                'status' => 1,
            ]),
        ];
    });

    // Baris batch (6) diletakkan DI ATAS baris lot spesifik lotShared1 (6) -> tetap harus berhasil mengalokasikan 12 unit
    $batchFirst = $this->postJson(route('v1.logistics.mutations.store'), [
        'mutation_date' => '2026-12-10',
        'source_warehouse_id' => $fixtures['sourceWarehouse']->id,
        'target_warehouse_id' => $fixtures['targetWarehouse']->id,
        'items' => [
            [
                'medicine_id' => $fixtures['medicineA']->id,
                'batch_number' => 'BATCH-SHARED',
                'quantity' => 6,
            ],
            [
                'warehouse_stock_id' => $lotShared1->id,
                'medicine_id' => $fixtures['medicineA']->id,
                'quantity' => 6,
            ],
        ],
    ])->assertCreated()
        ->assertJsonPath('data.total_quantity', 12);

    // Urutan dibalik: lot spesifik dulu, batch kedua -> hasil total harus identik (12 unit)
    $specificFirst = $this->postJson(route('v1.logistics.mutations.store'), [
        'mutation_date' => '2026-12-10',
        'source_warehouse_id' => $fixtures['sourceWarehouse']->id,
        'target_warehouse_id' => $fixtures['targetWarehouse']->id,
        'items' => [
            [
                'warehouse_stock_id' => $lotShared1->id,
                'medicine_id' => $fixtures['medicineA']->id,
                'quantity' => 6,
            ],
            [
                'medicine_id' => $fixtures['medicineA']->id,
                'batch_number' => 'BATCH-SHARED',
                'quantity' => 6,
            ],
        ],
    ])->assertCreated()
        ->assertJsonPath('data.total_quantity', 12);

    // Jalankan alur lengkap pada batchFirst -> saldo lotShared1 + lotShared2 terpotong 12 unit dan target menerima 12 unit
    $this->deleteJson(route('v1.logistics.mutations.destroy', $specificFirst->json('data.id')))->assertNoContent();
    completeMutationWorkflow($this, $batchFirst->json('data.id'));

    expect($lotShared1->fresh()->qty + $lotShared2->fresh()->qty)->toBe(8)
        ->and($lotShared1->fresh()->qty)->toBeGreaterThanOrEqual(0)
        ->and($lotShared2->fresh()->qty)->toBeGreaterThanOrEqual(0);
});
