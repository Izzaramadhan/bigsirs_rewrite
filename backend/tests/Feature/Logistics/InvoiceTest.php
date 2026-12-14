<?php

use App\Enums\ActiveFlag;
use App\Models\Logistics\Invoice;
use App\Models\Logistics\InvoiceDetail;
use App\Models\Logistics\StockLog;
use App\Models\MasterData\District;
use App\Models\MasterData\Medicine;
use App\Models\MasterData\MedicineUnit;
use App\Models\MasterData\Supplier;
use App\Models\MasterData\Warehouse;
use App\Models\User;
use App\Support\Editor;
use Illuminate\Support\Facades\DB;
use Tests\Support\Auth;

beforeEach(function (): void {
    $this->staff = User::factory()->create();
});

it('mengatur izin CRUD Faktur dan akses baca lookup terkait berdasarkan izin menu', function (): void {
    $this->getJson(route('v1.logistics.invoices.index'))->assertUnauthorized();
    $this->getJson(route('v1.logistics.invoices.summary'))->assertUnauthorized();
    $this->getJson(route('v1.logistics.invoices.export'))->assertUnauthorized();
    $this->postJson(route('v1.logistics.invoices.store'), [])->assertUnauthorized();
    $this->getJson(route('v1.lookups.suppliers'))->assertUnauthorized();
    $this->getJson(route('v1.lookups.medicines'))->assertUnauthorized();
    $this->getJson(route('v1.lookups.warehouses'))->assertUnauthorized();

    // Grup tanpa menu logistik atau master terkait mendapat 403
    Auth::signIn(User::factory()->create(), menus: [District::MENU_LINK]);
    $this->getJson(route('v1.logistics.invoices.index'))->assertForbidden();
    $this->getJson(route('v1.logistics.invoices.summary'))->assertForbidden();
    $this->getJson(route('v1.logistics.invoices.export'))->assertForbidden();
    $this->postJson(route('v1.logistics.invoices.store'), [])->assertForbidden();
    $this->getJson(route('v1.lookups.suppliers'))->assertForbidden();
    $this->getJson(route('v1.lookups.medicines'))->assertForbidden();
    $this->getJson(route('v1.lookups.warehouses'))->assertForbidden();

    // Pemilik lookup Master Data dapat membaca lookup masing-masing tetapi mendapat 403 di endpoint Faktur
    Auth::signIn(User::factory()->create(), menus: [Supplier::MENU_LINK]);
    $this->getJson(route('v1.lookups.suppliers'))->assertOk();
    $this->getJson(route('v1.logistics.invoices.index'))->assertForbidden();
    $this->postJson(route('v1.logistics.invoices.store'), [])->assertForbidden();

    Auth::signIn(User::factory()->create(), menus: [Medicine::MENU_LINK]);
    $this->getJson(route('v1.lookups.medicines'))->assertOk();
    $this->getJson(route('v1.logistics.invoices.index'))->assertForbidden();

    Auth::signIn(User::factory()->create(), menus: [Warehouse::MENU_LINK]);
    $this->getJson(route('v1.lookups.warehouses'))->assertOk();
    $this->getJson(route('v1.logistics.invoices.index'))->assertForbidden();

    // Grup pemilik modul Faktur bisa mengakses lookup baca-saja dan endpoint Faktur, tetapi ditolak pada CRUD Master Data
    Auth::signIn($this->staff, menus: [Invoice::MENU_LINK]);
    $this->getJson(route('v1.lookups.suppliers'))->assertOk();
    $this->getJson(route('v1.lookups.medicines'))->assertOk();
    $this->getJson(route('v1.lookups.warehouses'))->assertOk();
    $this->getJson(route('v1.logistics.invoices.index'))->assertOk();
    $this->getJson(route('v1.logistics.invoices.summary'))->assertOk();
    $this->get(route('v1.logistics.invoices.export'))->assertOk();

    $this->getJson(route('v1.master-data.suppliers.index'))->assertForbidden();
    $this->postJson(route('v1.master-data.suppliers.store'), ['name' => 'PT Uji'])->assertForbidden();
    $this->getJson(route('v1.master-data.medicines.index'))->assertForbidden();
    $this->getJson(route('v1.master-data.warehouses.index'))->assertForbidden();
});

it('membuat faktur lunas dan belum lunas dengan perhitungan server, lgs_log_stok, dan audit lengkap', function (): void {
    $supplier = Editor::actAs($this->staff->id, fn (): Supplier => Supplier::create([
        'nama' => 'PT Kimia Farma',
        'telp' => '0215550101',
        'alamat' => 'Jakarta Pusat',
        'status' => 1,
    ]));

    $warehouse = Editor::actAs($this->staff->id, fn (): Warehouse => Warehouse::create([
        'kode' => 'GDG-01',
        'nama' => 'Gudang Utama Farmasi',
        'status' => ActiveFlag::Active,
    ]));

    $unit = Editor::actAs($this->staff->id, fn (): MedicineUnit => MedicineUnit::create([
        'nama' => 'Box',
        'status' => '1',
    ]));

    $medicineA = Editor::actAs($this->staff->id, fn (): Medicine => Medicine::create([
        'kode' => 'MED-A',
        'nama' => 'Paracetamol 500mg',
        'id_satuan_obat' => $unit->id,
        'status' => '1',
    ]));

    $medicineB = Editor::actAs($this->staff->id, fn (): Medicine => Medicine::create([
        'kode' => 'MED-B',
        'nama' => 'Amoxicillin 500mg',
        'id_satuan_obat' => $unit->id,
        'status' => '1',
    ]));

    Auth::signIn($this->staff, menus: [Invoice::MENU_LINK]);

    // 1. Faktur Belum Lunas dengan PPN 11%, diskon persentase + nominal, margin, dan repack
    $created = $this->postJson(route('v1.logistics.invoices.store'), [
        'invoice_number' => ' FKT-2026-001 ',
        'invoice_date' => '2026-12-01',
        'due_date' => '2026-12-31',
        'supplier_id' => $supplier->id,
        'warehouse_id' => $warehouse->id,
        'status' => 'Belum Lunas',
        'tax_type' => 'ppn_11',
        'notes' => ' Pengiriman batch pertama ',
        'items' => [
            [
                'medicine_id' => $medicineA->id,
                'quantity' => 10,
                'price' => 10000,
                'discount_type' => 'percentage',
                'discount' => 10, // Rp 10.000
                'is_repack' => false,
                'margin' => 0.25, // harga jual = 12.500
                'batch_number' => ' BATCH-A1 ',
                'expired_date' => '2028-06-30',
            ],
            [
                'medicine_id' => $medicineB->id,
                'quantity' => 5,
                'price' => 20000,
                'discount_type' => 'nominal',
                'discount' => 5000, // Rp 5.000
                'is_repack' => true,
                'margin' => 0.20, // harga jual = 24.000
                'batch_number' => 'BATCH-B2',
                'expired_date' => '2028-12-31',
            ],
        ],
    ])
        ->assertCreated()
        ->assertJsonPath('data.invoice_number', 'FKT-2026-001')
        ->assertJsonPath('data.status', 'Belum Lunas')
        ->assertJsonPath('data.tax_type', 'ppn_11')
        ->assertJsonPath('data.subtotal_amount', 200000)
        ->assertJsonPath('data.discount_amount', 15000)
        ->assertJsonPath('data.tax_amount', 20350)
        ->assertJsonPath('data.total_amount', 205350)
        ->assertJsonPath('data.paid_amount', 0)
        ->assertJsonPath('data.paid_at', null)
        ->assertJsonPath('data.warehouse_id', $warehouse->id)
        ->assertJsonPath('data.warehouse_name', 'Gudang Utama Farmasi')
        ->assertJsonCount(2, 'data.items');

    $invoiceId = $created->json('data.id');

    $this->assertDatabaseHas('lgs_faktur', [
        'id' => $invoiceId,
        'nomor' => 'FKT-2026-001',
        'id_supplier' => $supplier->id,
        'jumlah' => 200000,
        'diskon' => 15000,
        'ppn' => 20350,
        'total' => 205350,
        'lunas' => 0,
        'jatuh_tempo' => '2026-12-31',
        'id_user' => $this->staff->id,
        'status' => 1,
    ]);

    $this->assertDatabaseHas('lgs_faktur_detail', [
        'id_lgs_faktur' => $invoiceId,
        'id_obat' => $medicineA->id,
        'qty' => 10,
        'qty_send' => 10,
        'harga_beli' => 10000,
        'diskon' => '10000',
        'batch' => 'BATCH-A1',
        'ed' => '2028-06-30',
        'repackaged_status' => 0,
        'id_user' => $this->staff->id,
    ]);

    $this->assertDatabaseHas('lgs_faktur_detail', [
        'id_lgs_faktur' => $invoiceId,
        'id_obat' => $medicineB->id,
        'qty' => 5,
        'qty_send' => 5,
        'harga_beli' => 20000,
        'diskon' => '5000',
        'batch' => 'BATCH-B2',
        'ed' => '2028-12-31',
        'repackaged_status' => 1,
        'id_user' => $this->staff->id,
    ]);

    $detailA = InvoiceDetail::query()->where('id_lgs_faktur', $invoiceId)->where('id_obat', $medicineA->id)->firstOrFail();
    $this->assertDatabaseHas('lgs_log_stok', [
        'id_lgs_faktur_detail' => $detailA->id,
        'id_gudang' => $warehouse->id,
        'qty' => 10,
        'harga_jual' => 12500,
        'id_user' => $this->staff->id,
        'status' => 1,
    ]);

    // 2. Detail (show)
    $this->getJson(route('v1.logistics.invoices.show', $invoiceId))
        ->assertOk()
        ->assertJsonPath('data.items.0.medicine_name', 'Paracetamol 500mg')
        ->assertJsonPath('data.items.0.unit', 'Box')
        ->assertJsonPath('data.items.0.subtotal', 90000)
        ->assertJsonPath('data.items.0.selling_price', 12500)
        ->assertJsonPath('data.items.1.is_repack', true)
        ->assertJsonPath('data.items.1.subtotal', 95000);

    // 3. Faktur Lunas (jatuh tempo dikosongkan dan jumlah_bayar = total)
    $paid = $this->postJson(route('v1.logistics.invoices.store'), [
        'invoice_number' => 'FKT-2026-002',
        'invoice_date' => '2026-12-05',
        'due_date' => '2026-12-20',
        'supplier_id' => $supplier->id,
        'warehouse_id' => $warehouse->id,
        'status' => 'Lunas',
        'tax_type' => 'non_tax',
        'items' => [
            [
                'medicine_id' => $medicineA->id,
                'quantity' => 3,
                'price' => 15000,
                'discount_type' => 'percentage',
                'discount' => 0,
                'margin' => 0,
                'batch_number' => 'BATCH-C1',
                'expired_date' => '2029-01-01',
            ],
        ],
    ])
        ->assertCreated()
        ->assertJsonPath('data.status', 'Lunas')
        ->assertJsonPath('data.due_date', null)
        ->assertJsonPath('data.total_amount', 45000)
        ->assertJsonPath('data.paid_amount', 45000);

    expect($paid->json('data.paid_at'))->not->toBeNull();
});

it('menolak input tidak valid (422) termasuk kuantitas pecahan, nomor duplikat, batas kolom, dan rollback transaksi', function (): void {
    $supplier = Editor::actAs($this->staff->id, fn (): Supplier => Supplier::create([
        'nama' => 'PT Aktif',
        'status' => 1,
    ]));
    $inactiveSupplier = Editor::actAs($this->staff->id, fn (): Supplier => Supplier::create([
        'nama' => 'PT Nonaktif',
        'status' => 0,
    ]));

    $warehouse = Editor::actAs($this->staff->id, fn (): Warehouse => Warehouse::create([
        'kode' => 'GDG-01',
        'nama' => 'Gudang Aktif',
        'status' => ActiveFlag::Active,
    ]));
    $inactiveWarehouse = Editor::actAs($this->staff->id, fn (): Warehouse => Warehouse::create([
        'kode' => 'GDG-00',
        'nama' => 'Gudang Nonaktif',
        'status' => ActiveFlag::Inactive,
    ]));

    $medicine = Editor::actAs($this->staff->id, fn (): Medicine => Medicine::create([
        'kode' => 'OBT-1',
        'nama' => 'Obat Aktif',
        'status' => '1',
    ]));
    $inactiveMedicine = Editor::actAs($this->staff->id, fn (): Medicine => Medicine::create([
        'kode' => 'OBT-0',
        'nama' => 'Obat Nonaktif',
        'status' => '0',
    ]));

    Auth::signIn($this->staff, menus: [Invoice::MENU_LINK]);

    // Kuantitas pecahan wajib 422 (tidak dibulatkan diam-diam)
    $this->postJson(route('v1.logistics.invoices.store'), [
        'invoice_number' => 'FKT-FRAC-1',
        'invoice_date' => '2026-12-01',
        'due_date' => '2026-12-10',
        'supplier_id' => $supplier->id,
        'warehouse_id' => $warehouse->id,
        'status' => 'Belum Lunas',
        'tax_type' => 'non_tax',
        'items' => [[
            'medicine_id' => $medicine->id,
            'quantity' => 1.5,
            'price' => 5000,
            'discount_type' => 'percentage',
            'discount' => 0,
            'batch_number' => 'B-1',
            'expired_date' => '2028-01-01',
        ]],
    ])->assertUnprocessable()->assertJsonValidationErrors(['items.0.quantity']);

    // Jatuh tempo wajib saat Belum Lunas & tidak boleh sebelum tanggal faktur
    $this->postJson(route('v1.logistics.invoices.store'), [
        'invoice_number' => 'FKT-DUE-1',
        'invoice_date' => '2026-12-10',
        'due_date' => '2026-12-01',
        'supplier_id' => $supplier->id,
        'warehouse_id' => $warehouse->id,
        'status' => 'Belum Lunas',
        'tax_type' => 'non_tax',
        'items' => [[
            'medicine_id' => $medicine->id,
            'quantity' => 2,
            'price' => 5000,
            'discount_type' => 'percentage',
            'discount' => 0,
            'batch_number' => 'B-1',
            'expired_date' => '2028-01-01',
        ]],
    ])->assertUnprocessable()->assertJsonValidationErrors(['due_date']);

    // Batas panjang nomor (50) & batch (50), plus supplier/gudang/obat nonaktif -> seluruhnya 422 dan 0 baris tersimpan
    $this->postJson(route('v1.logistics.invoices.store'), [
        'invoice_number' => str_repeat('X', 51),
        'invoice_date' => '2026-12-01',
        'supplier_id' => $inactiveSupplier->id,
        'warehouse_id' => $inactiveWarehouse->id,
        'status' => 'Lunas',
        'tax_type' => 'non_tax',
        'items' => [[
            'medicine_id' => $inactiveMedicine->id,
            'quantity' => 2,
            'price' => 5000,
            'discount_type' => 'percentage',
            'discount' => 101,
            'batch_number' => str_repeat('B', 51),
            'expired_date' => '2028-01-01',
        ]],
    ])->assertUnprocessable()->assertJsonValidationErrors([
        'invoice_number',
        'supplier_id',
        'warehouse_id',
        'items.0.medicine_id',
        'items.0.discount',
        'items.0.batch_number',
    ]);

    // Rollback atomik: jika item ke-2 gagal validasi di server, item ke-1 dan header ikut batal
    $this->postJson(route('v1.logistics.invoices.store'), [
        'invoice_number' => 'FKT-ROLLBACK-1',
        'invoice_date' => '2026-12-01',
        'supplier_id' => $supplier->id,
        'warehouse_id' => $warehouse->id,
        'status' => 'Lunas',
        'tax_type' => 'non_tax',
        'items' => [
            [
                'medicine_id' => $medicine->id,
                'quantity' => 5,
                'price' => 1000,
                'discount_type' => 'percentage',
                'discount' => 0,
                'batch_number' => 'OK-1',
                'expired_date' => '2028-01-01',
            ],
            [
                'medicine_id' => $inactiveMedicine->id,
                'quantity' => 5,
                'price' => 1000,
                'discount_type' => 'percentage',
                'discount' => 0,
                'batch_number' => 'BAD-2',
                'expired_date' => '2028-01-01',
            ],
        ],
    ])->assertUnprocessable();

    expect(Invoice::query()->withDeleted()->count())->toBe(0)
        ->and(InvoiceDetail::query()->withDeleted()->count())->toBe(0)
        ->and(StockLog::query()->withDeleted()->count())->toBe(0);

    // Nomor faktur unik
    $validPayload = [
        'invoice_number' => 'FKT-UNIK-01',
        'invoice_date' => '2026-12-01',
        'supplier_id' => $supplier->id,
        'warehouse_id' => $warehouse->id,
        'status' => 'Lunas',
        'tax_type' => 'non_tax',
        'items' => [[
            'medicine_id' => $medicine->id,
            'quantity' => 2,
            'price' => 1000,
            'discount_type' => 'percentage',
            'discount' => 0,
            'batch_number' => 'BATCH-1',
            'expired_date' => '2028-01-01',
        ]],
    ];

    $this->postJson(route('v1.logistics.invoices.store'), $validPayload)->assertCreated();
    $this->postJson(route('v1.logistics.invoices.store'), $validPayload)
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['invoice_number']);
});

it('memfilter daftar, summary, ekspor CSV dengan proteksi formula injection, membaca data historis SIMRS, dan bebas N+1', function (): void {
    $supplierA = Editor::actAs($this->staff->id, fn (): Supplier => Supplier::create([
        'nama' => 'PT Kimia Farma',
        'status' => 1,
    ]));
    $supplierB = Editor::actAs($this->staff->id, fn (): Supplier => Supplier::create([
        'nama' => '=SUM(A1) Supplier',
        'status' => 1,
    ]));

    $warehouseA = Editor::actAs($this->staff->id, fn (): Warehouse => Warehouse::create([
        'kode' => 'GDG-A',
        'nama' => 'Gudang Utama',
        'status' => ActiveFlag::Active,
    ]));
    $warehouseB = Editor::actAs($this->staff->id, fn (): Warehouse => Warehouse::create([
        'kode' => 'GDG-B',
        'nama' => 'Gudang IGD',
        'status' => ActiveFlag::Active,
    ]));

    $medicine = Editor::actAs($this->staff->id, fn (): Medicine => Medicine::create([
        'kode' => 'OBT-01',
        'nama' => 'Paracetamol',
        'status' => '1',
    ]));

    Auth::signIn($this->staff, menus: [Invoice::MENU_LINK]);

    // 1. Faktur Lunas di Gudang A
    $this->postJson(route('v1.logistics.invoices.store'), [
        'invoice_number' => 'FKT-PAID-01',
        'invoice_date' => '2026-11-01',
        'supplier_id' => $supplierA->id,
        'warehouse_id' => $warehouseA->id,
        'status' => 'Lunas',
        'tax_type' => 'non_tax',
        'items' => [[
            'medicine_id' => $medicine->id,
            'quantity' => 10,
            'price' => 10000,
            'discount_type' => 'nominal',
            'discount' => 0,
            'batch_number' => 'B1',
            'expired_date' => '2028-01-01',
        ]],
    ])->assertCreated();

    // 2. Faktur Belum Lunas & lewat jatuh tempo di Gudang B dengan nomor berpotensi formula
    $this->postJson(route('v1.logistics.invoices.store'), [
        'invoice_number' => '=1+1-FKT',
        'invoice_date' => '2026-10-01',
        'due_date' => '2026-10-15',
        'supplier_id' => $supplierB->id,
        'warehouse_id' => $warehouseB->id,
        'status' => 'Belum Lunas',
        'tax_type' => 'non_tax',
        'items' => [[
            'medicine_id' => $medicine->id,
            'quantity' => 5,
            'price' => 10000,
            'discount_type' => 'nominal',
            'discount' => 0,
            'batch_number' => 'B2',
            'expired_date' => '2028-01-01',
        ]],
    ])->assertCreated();

    // 3. Data historis SIMRS: lunas = NULL, diskon detail = '0,5' (50%), jatuh_tempo = null
    $legacyInvoice = Editor::actAs($this->staff->id, fn (): Invoice => Invoice::create([
        'nomor' => 'SIMRS-LEGACY-1',
        'id_supplier' => $supplierA->id,
        'tanggal' => '2026-09-01',
        'jumlah' => 25000,
        'diskon' => 0,
        'ppn' => 0,
        'total' => 25000,
        'lunas' => null,
        'jatuh_tempo' => null,
        'status' => 1,
    ]));
    Editor::actAs($this->staff->id, fn (): InvoiceDetail => InvoiceDetail::create([
        'id_lgs_faktur' => $legacyInvoice->id,
        'id_obat' => $medicine->id,
        'qty' => 500,
        'harga_beli' => 100,
        'diskon' => '0,5',
        'ed' => '2027-01-01',
        'batch' => 'LEG-1',
        'status' => 1,
    ]));

    // Summary keseluruhan (1 Lunas = 100.000, 2 Belum Lunas [termasuk lunas NULL] = 75.000, 1 overdue)
    $this->getJson(route('v1.logistics.invoices.summary'))
        ->assertOk()
        ->assertJsonPath('data.total_count', 3)
        ->assertJsonPath('data.total_amount', 175000)
        ->assertJsonPath('data.paid_count', 1)
        ->assertJsonPath('data.paid_amount', 100000)
        ->assertJsonPath('data.unpaid_count', 2)
        ->assertJsonPath('data.unpaid_amount', 75000)
        ->assertJsonPath('data.overdue_count', 1);

    // Filter warehouse_id = B & summary terfilter sinkron
    $this->getJson(route('v1.logistics.invoices.index', ['warehouse_id' => $warehouseB->id]))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.invoice_number', '=1+1-FKT');

    $this->getJson(route('v1.logistics.invoices.summary', ['warehouse_id' => $warehouseB->id]))
        ->assertOk()
        ->assertJsonPath('data.total_count', 1)
        ->assertJsonPath('data.total_amount', 50000);

    // Detail faktur historis membaca diskon '0,5' (50% dari 50.000 = 25.000)
    $this->getJson(route('v1.logistics.invoices.show', $legacyInvoice->id))
        ->assertOk()
        ->assertJsonPath('data.status', 'Belum Lunas')
        ->assertJsonPath('data.items.0.discount_type', 'percentage')
        ->assertJsonPath('data.items.0.discount', 50)
        ->assertJsonPath('data.items.0.subtotal', 25000);

    // Ekspor CSV mengikuti filter & menetralkan formula berbahaya
    $csvResponse = $this->get(route('v1.logistics.invoices.export', ['warehouse_id' => $warehouseB->id]));
    $csvResponse->assertOk();
    $csvContent = $csvResponse->streamedContent();
    expect($csvContent)
        ->toContain('Nomor Faktur')
        ->toContain("'=1+1-FKT")
        ->toContain("'=SUM(A1) Supplier")
        ->not->toContain('FKT-PAID-01');

    // Bebas N+1: menambah faktur tidak menambah jumlah query index
    DB::enableQueryLog();
    $this->getJson(route('v1.logistics.invoices.index', ['per_page' => 15]))->assertOk();
    $baselineQueryCount = count(DB::getQueryLog());
    DB::flushQueryLog();
    DB::disableQueryLog();

    for ($i = 1; $i <= 3; $i++) {
        $this->postJson(route('v1.logistics.invoices.store'), [
            'invoice_number' => "FKT-N1-{$i}",
            'invoice_date' => '2026-11-10',
            'supplier_id' => $supplierA->id,
            'warehouse_id' => $warehouseA->id,
            'status' => 'Lunas',
            'tax_type' => 'non_tax',
            'items' => [[
                'medicine_id' => $medicine->id,
                'quantity' => 1,
                'price' => 1000,
                'discount_type' => 'nominal',
                'discount' => 0,
                'batch_number' => "B-{$i}",
                'expired_date' => '2028-01-01',
            ]],
        ])->assertCreated();
    }

    DB::enableQueryLog();
    $this->getJson(route('v1.logistics.invoices.index', ['per_page' => 15]))->assertOk()->assertJsonCount(6, 'data');
    $scaledQueryCount = count(DB::getQueryLog());
    DB::disableQueryLog();

    expect($scaledQueryCount)->toBe($baselineQueryCount);

    // Tolak presisi harga melebihi 4 angka di belakang koma (konsisten dengan form frontend)
    $this->postJson(route('v1.logistics.invoices.store'), [
        'invoice_number' => 'FKT-PREC-BAD',
        'invoice_date' => '2026-11-10',
        'supplier_id' => $supplierA->id,
        'warehouse_id' => $warehouseA->id,
        'status' => 'Lunas',
        'tax_type' => 'non_tax',
        'items' => [[
            'medicine_id' => $medicine->id,
            'quantity' => 1,
            'price' => 123.454999999998,
            'discount_type' => 'percentage',
            'discount' => 0,
            'batch_number' => 'B-PREC-BAD',
            'expired_date' => '2028-01-01',
        ]],
    ])->assertUnprocessable()->assertJsonValidationErrors(['items.0.price']);

    // Terima maksimal 4 desimal (10.075 -> 10.08 dan 100.005 x 2 -> 200.02)
    $this->postJson(route('v1.logistics.invoices.store'), [
        'invoice_number' => 'FKT-PREC-OK',
        'invoice_date' => '2026-11-10',
        'supplier_id' => $supplierA->id,
        'warehouse_id' => $warehouseA->id,
        'status' => 'Lunas',
        'tax_type' => 'non_tax',
        'items' => [
            [
                'medicine_id' => $medicine->id,
                'quantity' => 1,
                'price' => 10.075,
                'discount_type' => 'percentage',
                'discount' => 0,
                'batch_number' => 'B-PREC-1',
                'expired_date' => '2028-01-01',
            ],
            [
                'medicine_id' => $medicine->id,
                'quantity' => 2,
                'price' => 100.005,
                'discount_type' => 'percentage',
                'discount' => 0,
                'batch_number' => 'B-PREC-2',
                'expired_date' => '2028-01-01',
            ],
        ],
    ])->assertCreated()->assertJsonPath('data.total_amount', 210.1);

    // Diskon nominal sebesar subtotal yang sudah dibulatkan (100.005 x 2 -> 200.02) harus diterima
    $this->postJson(route('v1.logistics.invoices.store'), [
        'invoice_number' => 'FKT-DISC-ROUND',
        'invoice_date' => '2026-11-10',
        'supplier_id' => $supplierA->id,
        'warehouse_id' => $warehouseA->id,
        'status' => 'Lunas',
        'tax_type' => 'non_tax',
        'items' => [[
            'medicine_id' => $medicine->id,
            'quantity' => 2,
            'price' => 100.005,
            'discount_type' => 'nominal',
            'discount' => 200.02,
            'batch_number' => 'B-DISC-200',
            'expired_date' => '2028-01-01',
        ]],
    ])->assertCreated()->assertJsonPath('data.total_amount', 0);
});

it('memperbarui pembayaran faktur belum lunas menjadi lunas serta mendukung koreksi dan pembatalan faktur', function (): void {
    $supplier = Editor::actAs($this->staff->id, fn (): Supplier => Supplier::create([
        'nama' => 'PT Pembayaran Faktur',
        'status' => 1,
    ]));
    $warehouse = Editor::actAs($this->staff->id, fn (): Warehouse => Warehouse::create([
        'kode' => 'GDG-FKT-PAY',
        'nama' => 'Gudang Faktur Bayar',
        'status' => ActiveFlag::Active,
    ]));
    $medicine = Editor::actAs($this->staff->id, fn (): Medicine => Medicine::create([
        'kode' => 'OBT-FKT-PAY',
        'nama' => 'Cefixime 100mg',
        'status' => '1',
    ]));

    Auth::signIn($this->staff, menus: [Invoice::MENU_LINK]);

    $created = $this->postJson(route('v1.logistics.invoices.store'), [
        'invoice_number' => 'FKT-PAY-001',
        'invoice_date' => '2026-12-01',
        'due_date' => '2026-12-31',
        'supplier_id' => $supplier->id,
        'warehouse_id' => $warehouse->id,
        'status' => 'Belum Lunas',
        'tax_type' => 'non_tax',
        'items' => [[
            'medicine_id' => $medicine->id,
            'quantity' => 10,
            'price' => 10000,
            'discount_type' => 'nominal',
            'discount' => 0,
            'margin' => 0.2,
            'batch_number' => 'BATCH-PAY-1',
            'expired_date' => '2028-12-31',
        ]],
    ])->assertCreated();

    $invoiceId = $created->json('data.id');

    // 1. Pembayaran sebagian (tetap Belum Lunas) & validasi jumlah melebihi total / tanggal pelunasan tidak valid
    $this->patchJson(route('v1.logistics.invoices.payment', $invoiceId), [
        'status' => 'Belum Lunas',
        'paid_amount' => 150000,
    ])->assertUnprocessable()->assertJsonValidationErrors(['paid_amount']);

    $this->patchJson(route('v1.logistics.invoices.payment', $invoiceId), [
        'status' => 'Lunas',
        'paid_amount' => 50000,
        'paid_at' => '2026-12-05',
    ])->assertUnprocessable()->assertJsonValidationErrors(['paid_amount']);

    $this->patchJson(route('v1.logistics.invoices.payment', $invoiceId), [
        'status' => 'Belum Lunas',
        'paid_amount' => 40000,
        'due_date' => '2027-01-15',
    ])->assertOk()
        ->assertJsonPath('data.status', 'Belum Lunas')
        ->assertJsonPath('data.paid_amount', 40000)
        ->assertJsonPath('data.remaining_amount', 60000);

    // 2. Lunasi faktur -> status menjadi Lunas dan summary terbarui
    $this->patchJson(route('v1.logistics.invoices.payment', $invoiceId), [
        'status' => 'Lunas',
        'paid_amount' => 100000,
        'paid_at' => '2026-12-10',
    ])->assertOk()
        ->assertJsonPath('data.status', 'Lunas')
        ->assertJsonPath('data.paid_amount', 100000)
        ->assertJsonPath('data.remaining_amount', 0)
        ->assertJsonPath('data.paid_at', '2026-12-10')
        ->assertJsonPath('data.due_date', null);

    $this->getJson(route('v1.logistics.invoices.summary'))
        ->assertOk()
        ->assertJsonPath('data.paid_count', 1)
        ->assertJsonPath('data.unpaid_count', 0);

    // 3. Koreksi faktur sebelum stok bergerak (ubah qty 10 -> 15 dan tambah PPN 11% => total 166.500)
    // Pembayaran tercatat (100.000) HARUS dipertahankan dan status dihitung ulang menjadi Belum Lunas (sisa 66.500)
    $this->putJson(route('v1.logistics.invoices.update', $invoiceId), [
        'invoice_number' => 'FKT-PAY-001-REV',
        'invoice_date' => '2026-12-01',
        'due_date' => '2027-01-20',
        'supplier_id' => $supplier->id,
        'warehouse_id' => $warehouse->id,
        'status' => 'Lunas',
        'tax_type' => 'ppn_11',
        'notes' => 'Koreksi kuantitas dan PPN',
        'items' => [[
            'medicine_id' => $medicine->id,
            'quantity' => 15,
            'price' => 10000,
            'discount_type' => 'nominal',
            'discount' => 0,
            'margin' => 0.2,
            'batch_number' => 'BATCH-PAY-1',
            'expired_date' => '2028-12-31',
        ]],
    ])->assertOk()
        ->assertJsonPath('data.invoice_number', 'FKT-PAY-001-REV')
        ->assertJsonPath('data.total_amount', 166500)
        ->assertJsonPath('data.paid_amount', 100000)
        ->assertJsonPath('data.remaining_amount', 66500)
        ->assertJsonPath('data.status', 'Belum Lunas')
        ->assertJsonPath('data.paid_at', null);

    // Lunasi sisa pembayaran lalu uji edit berikutnya dengan status 'Belum Lunas' tidak mengubah faktur lunas menjadi Belum Lunas
    $this->patchJson(route('v1.logistics.invoices.payment', $invoiceId), [
        'status' => 'Lunas',
        'paid_amount' => 166500,
        'paid_at' => '2026-12-12',
    ])->assertOk()
        ->assertJsonPath('data.status', 'Lunas')
        ->assertJsonPath('data.paid_amount', 166500);

    $this->putJson(route('v1.logistics.invoices.update', $invoiceId), [
        'invoice_number' => 'FKT-PAY-001-REV',
        'invoice_date' => '2026-12-01',
        'supplier_id' => $supplier->id,
        'warehouse_id' => $warehouse->id,
        'status' => 'Belum Lunas',
        'tax_type' => 'ppn_11',
        'notes' => 'Catatan diperbarui',
        'items' => [[
            'medicine_id' => $medicine->id,
            'quantity' => 15,
            'price' => 10000,
            'discount_type' => 'nominal',
            'discount' => 0,
            'margin' => 0.2,
            'batch_number' => 'BATCH-PAY-1',
            'expired_date' => '2028-12-31',
        ]],
    ])->assertOk()
        ->assertJsonPath('data.status', 'Lunas')
        ->assertJsonPath('data.paid_amount', 166500)
        ->assertJsonPath('data.remaining_amount', 0)
        ->assertJsonPath('data.paid_at', '2026-12-12');

    $activeStock = StockLog::query()->where('id_gudang', $warehouse->id)->where('status', 1)->sole();
    expect($activeStock->qty)->toBe(15);

    // 4. Ketika sebagian stok sudah bergerak, koreksi item/pajak ditolak (422) & hapus ditolak (409), tetapi metadata boleh diperbarui (status tetap mengikuti saldo bayar)
    $activeStock->update(['qty' => 12]);
    $this->putJson(route('v1.logistics.invoices.update', $invoiceId), [
        'invoice_number' => 'FKT-PAY-001-REV',
        'invoice_date' => '2026-12-01',
        'supplier_id' => $supplier->id,
        'warehouse_id' => $warehouse->id,
        'status' => 'Lunas',
        'tax_type' => 'non_tax',
        'items' => [[
            'medicine_id' => $medicine->id,
            'quantity' => 20,
            'price' => 10000,
            'discount_type' => 'nominal',
            'discount' => 0,
            'margin' => 0.2,
            'batch_number' => 'BATCH-PAY-1',
            'expired_date' => '2028-12-31',
        ]],
    ])->assertUnprocessable()->assertJsonValidationErrors(['items']);

    $this->deleteJson(route('v1.logistics.invoices.destroy', $invoiceId))->assertConflict();

    // 5. Faktur baru yang belum terpakai stoknya dapat dibatalkan/dihapus dan stoknya ikut terhapus
    $unused = $this->postJson(route('v1.logistics.invoices.store'), [
        'invoice_number' => 'FKT-DEL-001',
        'invoice_date' => '2026-12-02',
        'supplier_id' => $supplier->id,
        'warehouse_id' => $warehouse->id,
        'status' => 'Lunas',
        'tax_type' => 'non_tax',
        'items' => [[
            'medicine_id' => $medicine->id,
            'quantity' => 5,
            'price' => 5000,
            'discount_type' => 'nominal',
            'discount' => 0,
            'batch_number' => 'BATCH-DEL-1',
            'expired_date' => '2028-12-31',
        ]],
    ])->assertCreated()->json('data.id');

    $this->deleteJson(route('v1.logistics.invoices.destroy', $unused))->assertNoContent();
    $this->getJson(route('v1.logistics.invoices.show', $unused))->assertNotFound();
    expect(StockLog::query()->where('id_gudang', $warehouse->id)->where('status', 1)->count())->toBe(1);

    // 6. Validasi konsistensi tanggal faktur, pelunasan, dan jatuh tempo pada saat koreksi
    $lunasFaktur = $this->postJson(route('v1.logistics.invoices.store'), [
        'invoice_number' => 'FKT-DATE-01',
        'invoice_date' => '2026-12-10',
        'supplier_id' => $supplier->id,
        'warehouse_id' => $warehouse->id,
        'status' => 'Lunas',
        'tax_type' => 'non_tax',
        'items' => [[
            'medicine_id' => $medicine->id,
            'quantity' => 5,
            'price' => 1000,
            'discount_type' => 'nominal',
            'discount' => 0,
            'margin' => 0.2,
            'batch_number' => 'BATCH-D1',
            'expired_date' => '2028-12-31',
        ]],
    ])->assertCreated()->json('data.id');

    $this->patchJson(route('v1.logistics.invoices.payment', $lunasFaktur), [
        'status' => 'Lunas',
        'paid_amount' => 5000,
        'paid_at' => '2026-12-12',
    ])->assertOk();

    // 6a. Faktur bertanggal 2026-12-14 tidak boleh menyimpan paid_at tercatat 2026-12-12
    $this->putJson(route('v1.logistics.invoices.update', $lunasFaktur), [
        'invoice_number' => 'FKT-DATE-01',
        'invoice_date' => '2026-12-14',
        'supplier_id' => $supplier->id,
        'warehouse_id' => $warehouse->id,
        'status' => 'Lunas',
        'tax_type' => 'non_tax',
        'items' => [[
            'medicine_id' => $medicine->id,
            'quantity' => 5,
            'price' => 1000,
            'discount_type' => 'nominal',
            'discount' => 0,
            'margin' => 0.2,
            'batch_number' => 'BATCH-D1',
            'expired_date' => '2028-12-31',
        ]],
    ])->assertUnprocessable()->assertJsonValidationErrors(['invoice_date']);

    // 6b. Faktur Lunas yang naik totalnya menjadi Belum Lunas wajib menyertakan jatuh tempo
    $this->putJson(route('v1.logistics.invoices.update', $lunasFaktur), [
        'invoice_number' => 'FKT-DATE-01',
        'invoice_date' => '2026-12-10',
        'supplier_id' => $supplier->id,
        'warehouse_id' => $warehouse->id,
        'status' => 'Belum Lunas',
        'tax_type' => 'non_tax',
        'items' => [[
            'medicine_id' => $medicine->id,
            'quantity' => 10,
            'price' => 1000,
            'discount_type' => 'nominal',
            'discount' => 0,
            'margin' => 0.2,
            'batch_number' => 'BATCH-D1',
            'expired_date' => '2028-12-31',
        ]],
    ])->assertUnprocessable()->assertJsonValidationErrors(['due_date']);

    // 6c. Faktur Belum Lunas dengan due_date lama (2026-12-12) gagal bila invoice_date dimajukan ke 2026-12-14 tanpa due_date baru
    $unpaidFaktur = $this->postJson(route('v1.logistics.invoices.store'), [
        'invoice_number' => 'FKT-DATE-02',
        'invoice_date' => '2026-12-01',
        'due_date' => '2026-12-12',
        'supplier_id' => $supplier->id,
        'warehouse_id' => $warehouse->id,
        'status' => 'Belum Lunas',
        'tax_type' => 'non_tax',
        'items' => [[
            'medicine_id' => $medicine->id,
            'quantity' => 5,
            'price' => 1000,
            'discount_type' => 'nominal',
            'discount' => 0,
            'margin' => 0.2,
            'batch_number' => 'BATCH-D2',
            'expired_date' => '2028-12-31',
        ]],
    ])->assertCreated()->json('data.id');

    $this->putJson(route('v1.logistics.invoices.update', $unpaidFaktur), [
        'invoice_number' => 'FKT-DATE-02',
        'invoice_date' => '2026-12-14',
        'supplier_id' => $supplier->id,
        'warehouse_id' => $warehouse->id,
        'status' => 'Belum Lunas',
        'tax_type' => 'non_tax',
        'items' => [[
            'medicine_id' => $medicine->id,
            'quantity' => 5,
            'price' => 1000,
            'discount_type' => 'nominal',
            'discount' => 0,
            'margin' => 0.2,
            'batch_number' => 'BATCH-D2',
            'expired_date' => '2028-12-31',
        ]],
    ])->assertUnprocessable()->assertJsonValidationErrors(['due_date']);

    // 6d. Tambah Faktur Lunas bertanggal masa depan (2026-12-21) harus memiliki paid_at >= invoice_date dan menolak paid_at lebih awal
    $this->postJson(route('v1.logistics.invoices.store'), [
        'invoice_number' => 'FKT-DATE-03-BAD',
        'invoice_date' => '2026-12-21',
        'paid_at' => '2026-12-14',
        'supplier_id' => $supplier->id,
        'warehouse_id' => $warehouse->id,
        'status' => 'Lunas',
        'tax_type' => 'non_tax',
        'items' => [[
            'medicine_id' => $medicine->id,
            'quantity' => 5,
            'price' => 1000,
            'discount_type' => 'nominal',
            'discount' => 0,
            'margin' => 0.2,
            'batch_number' => 'BATCH-D3',
            'expired_date' => '2028-12-31',
        ]],
    ])->assertUnprocessable()->assertJsonValidationErrors(['paid_at']);

    $futurePaidRes = $this->postJson(route('v1.logistics.invoices.store'), [
        'invoice_number' => 'FKT-DATE-03',
        'invoice_date' => '2026-12-21',
        'supplier_id' => $supplier->id,
        'warehouse_id' => $warehouse->id,
        'status' => 'Lunas',
        'tax_type' => 'non_tax',
        'items' => [[
            'medicine_id' => $medicine->id,
            'quantity' => 5,
            'price' => 1000,
            'discount_type' => 'nominal',
            'discount' => 0,
            'margin' => 0.2,
            'batch_number' => 'BATCH-D3',
            'expired_date' => '2028-12-31',
        ]],
    ])->assertCreated();
    expect($futurePaidRes->json('data.paid_at'))->toBeGreaterThanOrEqual('2026-12-21');

    // 6e. Perbarui Pembayaran mengubah Lunas -> Belum Lunas (Rp4.000 dari Rp5.000) wajib menyertakan due_date >= invoice_date
    $futurePaidId = $futurePaidRes->json('data.id');
    $this->patchJson(route('v1.logistics.invoices.payment', $futurePaidId), [
        'status' => 'Belum Lunas',
        'paid_amount' => 4000,
    ])->assertUnprocessable()->assertJsonValidationErrors(['due_date']);

    $this->patchJson(route('v1.logistics.invoices.payment', $futurePaidId), [
        'status' => 'Belum Lunas',
        'paid_amount' => 4000,
        'due_date' => '2026-12-28',
    ])->assertOk()
        ->assertJsonPath('data.status', 'Belum Lunas')
        ->assertJsonPath('data.paid_amount', 4000)
        ->assertJsonPath('data.due_date', '2026-12-28')
        ->assertJsonPath('data.paid_at', null);

    // 6f. Faktur Rp0 (diskon 100%) konsisten wajib berstatus Lunas pada jalur buat, koreksi, dan perbarui pembayaran
    $this->postJson(route('v1.logistics.invoices.store'), [
        'invoice_number' => 'FKT-ZERO-BAD',
        'invoice_date' => '2026-12-14',
        'due_date' => '2026-12-28',
        'supplier_id' => $supplier->id,
        'warehouse_id' => $warehouse->id,
        'status' => 'Belum Lunas',
        'tax_type' => 'non_tax',
        'items' => [[
            'medicine_id' => $medicine->id,
            'quantity' => 5,
            'price' => 1000,
            'discount_type' => 'percentage',
            'discount' => 100,
            'margin' => 0.2,
            'batch_number' => 'BATCH-Z1',
            'expired_date' => '2028-12-31',
        ]],
    ])->assertUnprocessable()->assertJsonValidationErrors(['status']);

    $zeroInvoiceRes = $this->postJson(route('v1.logistics.invoices.store'), [
        'invoice_number' => 'FKT-ZERO-OK',
        'invoice_date' => '2026-12-14',
        'supplier_id' => $supplier->id,
        'warehouse_id' => $warehouse->id,
        'status' => 'Lunas',
        'tax_type' => 'non_tax',
        'items' => [[
            'medicine_id' => $medicine->id,
            'quantity' => 5,
            'price' => 1000,
            'discount_type' => 'percentage',
            'discount' => 100,
            'margin' => 0.2,
            'batch_number' => 'BATCH-Z1',
            'expired_date' => '2028-12-31',
        ]],
    ])->assertCreated()
        ->assertJsonPath('data.total_amount', 0)
        ->assertJsonPath('data.status', 'Lunas');

    $zeroInvoiceId = $zeroInvoiceRes->json('data.id');
    $this->patchJson(route('v1.logistics.invoices.payment', $zeroInvoiceId), [
        'status' => 'Belum Lunas',
        'paid_amount' => 0,
        'due_date' => '2026-12-28',
    ])->assertUnprocessable()->assertJsonValidationErrors(['status']);

    // 6g. Ringkasan Faktur memperhitungkan pembayaran sebagian (Rp4.000 terbayar, Rp1.000 sisa tagihan dari Rp5.000)
    $this->getJson(route('v1.logistics.invoices.summary', ['search' => 'FKT-DATE-03']))
        ->assertOk()
        ->assertJsonPath('data.total_count', 1)
        ->assertJsonPath('data.total_amount', 5000)
        ->assertJsonPath('data.paid_count', 0)
        ->assertJsonPath('data.paid_amount', 4000)
        ->assertJsonPath('data.unpaid_count', 1)
        ->assertJsonPath('data.unpaid_amount', 1000);

    // 6h. Faktur lama Rp0 (mis. dari kode e90bf10 dengan lunas = 0 & jatuh_tempo) terbaca Lunas dan dinormalisasi migrasi
    $legacyZeroInvoice = Editor::actAs($this->staff->id, fn (): Invoice => Invoice::create([
        'nomor' => 'FKT-LEGACY-ZERO',
        'id_supplier' => $supplier->id,
        'tanggal' => '2026-12-14',
        'jumlah' => 5000,
        'diskon' => 5000,
        'ppn' => 0,
        'total' => 0,
        'lunas' => 0,
        'jatuh_tempo' => '2026-10-01',
        'tanggal_lunas' => null,
        'jumlah_bayar' => 0,
        'status' => 1,
    ]));

    $this->getJson(route('v1.logistics.invoices.show', $legacyZeroInvoice->id))
        ->assertOk()
        ->assertJsonPath('data.status', 'Lunas')
        ->assertJsonPath('data.due_date', null)
        ->assertJsonPath('data.paid_amount', 0)
        ->assertJsonPath('data.remaining_amount', 0)
        ->assertJsonPath('data.paid_at', '2026-12-14');

    $this->getJson(route('v1.logistics.invoices.index', ['status' => 'Lunas', 'search' => 'FKT-LEGACY-ZERO']))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.status', 'Lunas');

    $this->getJson(route('v1.logistics.invoices.index', ['status' => 'Belum Lunas', 'search' => 'FKT-LEGACY-ZERO']))
        ->assertOk()
        ->assertJsonCount(0, 'data');

    $this->getJson(route('v1.logistics.invoices.summary', ['search' => 'FKT-LEGACY-ZERO']))
        ->assertOk()
        ->assertJsonPath('data.total_count', 1)
        ->assertJsonPath('data.total_amount', 0)
        ->assertJsonPath('data.paid_count', 1)
        ->assertJsonPath('data.paid_amount', 0)
        ->assertJsonPath('data.unpaid_count', 0)
        ->assertJsonPath('data.unpaid_amount', 0)
        ->assertJsonPath('data.overdue_count', 0);

    $legacyZeroPaidId = DB::table('lgs_faktur')->insertGetId([
        'nomor' => 'FKT-ZERO-WITH-PAID',
        'id_supplier' => $supplier->id,
        'tanggal' => '2026-12-14',
        'jumlah' => 5000,
        'diskon' => 5000,
        'ppn' => 0,
        'total' => 0,
        'lunas' => 0,
        'jatuh_tempo' => '2026-10-01',
        'tanggal_lunas' => null,
        'jumlah_bayar' => 2500,
        'id_user' => $this->staff->id,
        'status' => 1,
        'deleted_at' => null,
    ]);

    $archivedZeroId = DB::table('lgs_faktur')->insertGetId([
        'nomor' => 'FKT-ARCHIVED-ZERO',
        'id_supplier' => $supplier->id,
        'tanggal' => '2026-12-14',
        'jumlah' => 5000,
        'diskon' => 5000,
        'ppn' => 0,
        'total' => 0,
        'lunas' => 0,
        'jatuh_tempo' => '2026-10-01',
        'tanggal_lunas' => null,
        'jumlah_bayar' => 0,
        'id_user' => $this->staff->id,
        'status' => 0,
        'deleted_at' => now(),
    ]);

    $negativeInvoice = Editor::actAs($this->staff->id, fn (): Invoice => Invoice::create([
        'nomor' => 'FKT-NEGATIVE-HIST',
        'id_supplier' => $supplier->id,
        'tanggal' => '2026-12-14',
        'jumlah' => -5000,
        'diskon' => 0,
        'ppn' => 0,
        'total' => -5000,
        'lunas' => 0,
        'jatuh_tempo' => '2026-10-01',
        'tanggal_lunas' => null,
        'jumlah_bayar' => -4000,
        'status' => 1,
    ]));

    $migration0007 = require database_path('migrations/2026_12_14_000007_mark_zero_total_invoices_as_paid.php');
    $migration0007->up();

    $this->assertDatabaseHas('lgs_faktur', [
        'id' => $legacyZeroInvoice->id,
        'lunas' => 1,
        'jumlah_bayar' => 0,
        'jatuh_tempo' => null,
        'tanggal_lunas' => '2026-12-14',
    ]);
    $this->assertDatabaseHas('lgs_faktur', [
        'id' => $legacyZeroPaidId,
        'lunas' => 1,
        'jumlah_bayar' => 2500,
        'jatuh_tempo' => null,
        'tanggal_lunas' => '2026-12-14',
    ]);
    $this->assertDatabaseHas('lgs_faktur', [
        'id' => $archivedZeroId,
        'lunas' => 0,
        'jatuh_tempo' => '2026-10-01',
        'status' => 0,
    ]);
    $this->assertDatabaseHas('lgs_faktur', [
        'id' => $negativeInvoice->id,
        'total' => -5000,
        'lunas' => 0,
        'jumlah_bayar' => -4000,
        'jatuh_tempo' => '2026-10-01',
    ]);

    // Faktur negatif tidak dianggap Lunas dan nominal pembayarannya tetap sinkron antara detail & ringkasan
    $this->getJson(route('v1.logistics.invoices.show', $negativeInvoice->id))
        ->assertOk()
        ->assertJsonPath('data.status', 'Belum Lunas')
        ->assertJsonPath('data.paid_amount', -4000)
        ->assertJsonPath('data.overpayment_amount', 0);

    $this->getJson(route('v1.logistics.invoices.summary', ['search' => 'FKT-NEGATIVE-HIST']))
        ->assertOk()
        ->assertJsonPath('data.total_count', 1)
        ->assertJsonPath('data.paid_count', 0)
        ->assertJsonPath('data.unpaid_count', 1)
        ->assertJsonPath('data.paid_amount', -4000)
        ->assertJsonPath('data.overpayment_amount', 0);

    // 6i. Pembayaran historis melebihi total (Rp7.000 pada faktur Rp5.000) konsisten antara detail & ringkasan + kelebihan bayar eksplisit
    $overpaidInvoice = Editor::actAs($this->staff->id, fn (): Invoice => Invoice::create([
        'nomor' => 'FKT-HIST-OVERPAY',
        'id_supplier' => $supplier->id,
        'tanggal' => '2026-12-14',
        'jumlah' => 5000,
        'diskon' => 0,
        'ppn' => 0,
        'total' => 5000,
        'lunas' => 1,
        'jatuh_tempo' => null,
        'tanggal_lunas' => '2026-12-14',
        'jumlah_bayar' => 7000,
        'status' => 1,
    ]));

    $this->getJson(route('v1.logistics.invoices.show', $overpaidInvoice->id))
        ->assertOk()
        ->assertJsonPath('data.status', 'Lunas')
        ->assertJsonPath('data.total_amount', 5000)
        ->assertJsonPath('data.paid_amount', 7000)
        ->assertJsonPath('data.remaining_amount', 0)
        ->assertJsonPath('data.overpayment_amount', 2000);

    $this->getJson(route('v1.logistics.invoices.summary', ['search' => 'FKT-HIST-OVERPAY']))
        ->assertOk()
        ->assertJsonPath('data.total_count', 1)
        ->assertJsonPath('data.total_amount', 5000)
        ->assertJsonPath('data.paid_count', 1)
        ->assertJsonPath('data.paid_amount', 7000)
        ->assertJsonPath('data.unpaid_count', 0)
        ->assertJsonPath('data.unpaid_amount', 0)
        ->assertJsonPath('data.overpayment_amount', 2000);

    // 6j. Koreksi catatan saja pada faktur kelebihan bayar ketika stok utuh berhasil mempertahankan pembayaran historis
    $overpaidWithStockRes = $this->postJson(route('v1.logistics.invoices.store'), [
        'invoice_number' => 'FKT-OVERPAY-EDIT',
        'invoice_date' => '2026-12-14',
        'supplier_id' => $supplier->id,
        'warehouse_id' => $warehouse->id,
        'status' => 'Lunas',
        'tax_type' => 'non_tax',
        'items' => [[
            'medicine_id' => $medicine->id,
            'quantity' => 5,
            'price' => 1000,
            'discount_type' => 'nominal',
            'discount' => 0,
            'margin' => 0.2,
            'batch_number' => 'BATCH-OP1',
            'expired_date' => '2028-12-31',
        ]],
    ])->assertCreated();

    $overpaidWithStockId = $overpaidWithStockRes->json('data.id');
    DB::table('lgs_faktur')->where('id', $overpaidWithStockId)->update(['jumlah_bayar' => 7000]);
    $initialDetail = InvoiceDetail::query()->where('id_lgs_faktur', $overpaidWithStockId)->sole();
    $initialLot = StockLog::query()->where('id_lgs_faktur_detail', $initialDetail->id)->sole();

    $this->putJson(route('v1.logistics.invoices.update', $overpaidWithStockId), [
        'invoice_number' => 'FKT-OVERPAY-EDIT',
        'invoice_date' => '2026-12-14',
        'supplier_id' => $supplier->id,
        'warehouse_id' => $warehouse->id,
        'tax_type' => 'non_tax',
        'notes' => 'Perbarui catatan tanpa ubah total',
        'items' => [[
            'medicine_id' => $medicine->id,
            'quantity' => 5,
            'price' => 1000,
            'discount_type' => 'nominal',
            'discount' => 0,
            'margin' => 0.2,
            'batch_number' => 'BATCH-OP1',
            'expired_date' => '2028-12-31',
        ]],
    ])->assertOk()
        ->assertJsonPath('data.notes', 'Perbarui catatan tanpa ubah total')
        ->assertJsonPath('data.total_amount', 5000)
        ->assertJsonPath('data.paid_amount', 7000)
        ->assertJsonPath('data.overpayment_amount', 2000)
        ->assertJsonPath('data.items.0.id', $initialDetail->id);

    expect(InvoiceDetail::query()->where('id_lgs_faktur', $overpaidWithStockId)->sole()->id)->toBe($initialDetail->id)
        ->and($initialLot->fresh()->getAttributes())->toBe($initialLot->getAttributes());

    // Penurunan total (5.000 -> 4.000) di bawah pembayaran tercatat tetap ditolak (422)
    $this->putJson(route('v1.logistics.invoices.update', $overpaidWithStockId), [
        'invoice_number' => 'FKT-OVERPAY-EDIT',
        'invoice_date' => '2026-12-14',
        'supplier_id' => $supplier->id,
        'warehouse_id' => $warehouse->id,
        'tax_type' => 'non_tax',
        'items' => [[
            'medicine_id' => $medicine->id,
            'quantity' => 4,
            'price' => 1000,
            'discount_type' => 'nominal',
            'discount' => 0,
            'margin' => 0.2,
            'batch_number' => 'BATCH-OP1',
            'expired_date' => '2028-12-31',
        ]],
    ])->assertUnprocessable()->assertJsonValidationErrors(['items']);
});
