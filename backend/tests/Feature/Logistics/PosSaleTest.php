<?php

use App\Enums\ActiveFlag;
use App\Models\Logistics\GoodsIssue;
use App\Models\Logistics\GoodsIssueDetail;
use App\Models\Logistics\Invoice;
use App\Models\Logistics\InvoiceDetail;
use App\Models\Logistics\StockLog;
use App\Models\MasterData\Employee;
use App\Models\MasterData\MasterPersonIndex;
use App\Models\MasterData\Medicine;
use App\Models\MasterData\MedicineCategory;
use App\Models\MasterData\MedicineUnit;
use App\Models\MasterData\Position;
use App\Models\MasterData\Supplier;
use App\Models\MasterData\Warehouse;
use App\Models\User;
use App\Support\Editor;
use Illuminate\Support\Facades\DB;
use Tests\Support\Auth;

function seedPosSaleFixtures(User $user): array
{
    return Editor::actAs($user->id, static function (): array {
        $category = MedicineCategory::create(['nama' => 'Obat Bebas', 'status' => '1']);
        $unit = MedicineUnit::create(['nama' => 'Tablet', 'status' => '1']);
        $supplier = Supplier::create([
            'nama' => 'PT Supplier POS',
            'status' => 1,
        ]);

        $mainWarehouse = Warehouse::create([
            'kode' => 'GDG-POS-01',
            'nama' => 'Apotek Bebas Pusat',
            'status' => ActiveFlag::Active,
        ]);

        $branchWarehouse = Warehouse::create([
            'kode' => 'GDG-POS-02',
            'nama' => 'Apotek Rawat Jalan',
            'status' => ActiveFlag::Active,
        ]);

        $mpi = MasterPersonIndex::create([
            'nama' => 'Apt. Kasir POS',
            'no_hp' => '08123456789',
            'status' => ActiveFlag::Active,
        ]);

        $employee = Employee::create([
            'id_mpi' => $mpi->id,
            'nip' => '19920202',
            'status' => ActiveFlag::Active,
        ]);

        $med = Medicine::create([
            'kode' => 'OBT-POS-01',
            'nama' => 'Vitamin C 50mg',
            'id_kategori_obat' => $category->id,
            'id_satuan_obat' => $unit->id,
            'status' => '1',
        ]);

        $invoice = Invoice::create([
            'nomor' => 'FKT-POS-001',
            'id_supplier' => $supplier->id,
            'tanggal' => '2026-12-01',
            'jumlah' => 80000,
            'diskon' => 0,
            'ppn' => 0,
            'total' => 80000,
            'lunas' => 1,
            'status' => 1,
        ]);

        $validDetail = InvoiceDetail::create([
            'id_lgs_faktur' => $invoice->id,
            'id_obat' => $med->id,
            'qty' => 100,
            'harga_beli' => 700,
            'ed' => '2028-12-31',
            'batch' => 'BATCH-POS-OK',
            'status' => 1,
        ]);

        $expiredDetail = InvoiceDetail::create([
            'id_lgs_faktur' => $invoice->id,
            'id_obat' => $med->id,
            'qty' => 25,
            'harga_beli' => 700,
            'ed' => '2025-01-01',
            'batch' => 'BATCH-POS-EXP',
            'status' => 1,
        ]);

        $validStock = StockLog::create([
            'id_lgs_faktur_detail' => $validDetail->id,
            'id_gudang' => $mainWarehouse->id,
            'qty' => 50,
            'tanggal_transaksi' => '2026-12-01 09:00:00',
            'harga_jual' => 1500,
            'status' => 1,
        ]);

        $expiredStock = StockLog::create([
            'id_lgs_faktur_detail' => $expiredDetail->id,
            'id_gudang' => $mainWarehouse->id,
            'qty' => 10,
            'tanggal_transaksi' => '2026-12-01 09:05:00',
            'harga_jual' => 1500,
            'status' => 1,
        ]);

        $branchStock = StockLog::create([
            'id_lgs_faktur_detail' => $validDetail->id,
            'id_gudang' => $branchWarehouse->id,
            'qty' => 30,
            'tanggal_transaksi' => '2026-12-01 09:10:00',
            'harga_jual' => 1500,
            'status' => 1,
        ]);

        // 1. Transaksi Penjualan Bebas utama (`flag = 'apotek_bebas'`)
        $mainSale = GoodsIssue::create([
            'tanggal' => '2026-12-09',
            'id_pegawai' => $employee->id,
            'keperluan' => null,
            'status' => 1,
            'pembeli' => '=Pembeli Formula',
            'flag' => GoodsIssue::FLAG_POS_SALE,
        ]);
        GoodsIssueDetail::create([
            'id_lgs_pengeluaran' => $mainSale->id,
            'id_lgs_log_stok' => $validStock->id,
            'jumlah' => 4,
            'status' => 1,
        ]);

        // 2. Transaksi Penjualan Bebas cabang lain
        $branchSale = GoodsIssue::create([
            'tanggal' => '2026-12-08',
            'id_pegawai' => $employee->id,
            'keperluan' => null,
            'status' => 1,
            'pembeli' => 'Budi Santoso',
            'flag' => GoodsIssue::FLAG_POS_SALE,
        ]);
        GoodsIssueDetail::create([
            'id_lgs_pengeluaran' => $branchSale->id,
            'id_lgs_log_stok' => $branchStock->id,
            'jumlah' => 2,
            'status' => 1,
        ]);

        // 3. Pengeluaran Barang (`flag = 'pengeluaran'`) & historis (`flag = NULL`) -> HARUS terisolasi!
        $goodsIssue = GoodsIssue::create([
            'tanggal' => '2026-12-09',
            'id_pegawai' => $employee->id,
            'keperluan' => 'Barang Rusak Gudang',
            'status' => 1,
            'pembeli' => null,
            'flag' => GoodsIssue::FLAG_PENGELUARAN,
        ]);
        GoodsIssueDetail::create([
            'id_lgs_pengeluaran' => $goodsIssue->id,
            'id_lgs_log_stok' => $validStock->id,
            'jumlah' => 5,
            'status' => 1,
        ]);

        $nullFlagIssue = GoodsIssue::create([
            'tanggal' => '2021-07-02',
            'id_pegawai' => $employee->id,
            'keperluan' => 'Pengeluaran historis',
            'status' => 1,
            'pembeli' => null,
            'flag' => null,
        ]);

        return compact(
            'mainWarehouse',
            'branchWarehouse',
            'employee',
            'validStock',
            'expiredStock',
            'branchStock',
            'mainSale',
            'branchSale',
            'goodsIssue',
            'nullFlagIssue',
        );
    });
}

it('mengatur izin daftar, detail, ekspor Penjualan Bebas dan lookup pendukung tanpa memperluas CRUD Master Data', function () {
    $user = User::factory()->create();
    $fixtures = seedPosSaleFixtures($user);
    $saleId = $fixtures['mainSale']->id;

    // Tamu -> 401
    $this->getJson(route('v1.logistics.pos-sales.index'))->assertUnauthorized();
    $this->getJson(route('v1.logistics.pos-sales.summary'))->assertUnauthorized();
    $this->getJson(route('v1.logistics.pos-sales.show', $saleId))->assertUnauthorized();
    $this->getJson(route('v1.logistics.pos-sales.export'))->assertUnauthorized();

    // Grup Pengeluaran Barang tidak otomatis mendapat akses Penjualan Bebas (403)
    Auth::signIn(User::factory()->create(), menus: [GoodsIssue::MENU_LINK]);
    $this->getJson(route('v1.logistics.pos-sales.index'))->assertForbidden();
    $this->getJson(route('v1.logistics.pos-sales.summary'))->assertForbidden();
    $this->getJson(route('v1.logistics.pos-sales.show', $saleId))->assertForbidden();
    $this->getJson(route('v1.logistics.pos-sales.export'))->assertForbidden();

    // Pemilik menu Penjualan Bebas bisa membaca list, summary, detail, export, dan lookup pendukung
    Auth::signIn($user, menus: [GoodsIssue::POS_SALE_MENU_LINK]);
    $this->getJson(route('v1.logistics.pos-sales.index'))->assertOk();
    $this->getJson(route('v1.logistics.pos-sales.summary'))->assertOk();
    $this->getJson(route('v1.logistics.pos-sales.show', $saleId))->assertOk();
    $this->getJson(route('v1.logistics.pos-sales.export'))->assertOk();
    $this->getJson(route('v1.lookups.warehouses'))->assertOk()->assertJsonCount(2, 'data');
    $this->getJson(route('v1.lookups.employees'))->assertOk()->assertJsonCount(1, 'data');
    $this->getJson(route('v1.logistics.warehouse-stocks', [
        'warehouse_id' => $fixtures['mainWarehouse']->id,
        'issue_date' => '2026-12-09',
    ]))->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $fixtures['validStock']->id);

    // Akses lookup tidak memberi izin CRUD Master Data maupun Pengeluaran Barang
    $this->getJson(route('v1.master-data.warehouses.index'))->assertForbidden();
    $this->getJson(route('v1.master-data.employees.index'))->assertForbidden();
    $this->getJson(route('v1.logistics.goods-issues.index'))->assertForbidden();
});

it('mengisolasi Pengeluaran Barang (flag pengeluaran/NULL), menghitung ringkasan konsisten, memverifikasi kepemilikan item, dan bebas N+1', function () {
    $user = User::factory()->create();
    $fixtures = seedPosSaleFixtures($user);
    Auth::signIn($user, menus: [GoodsIssue::POS_SALE_MENU_LINK]);

    // Hanya apotek_bebas yang tampil; flag pengeluaran & NULL terisolasi
    $listRes = $this->getJson(route('v1.logistics.pos-sales.index'));
    $listRes->assertOk()
        ->assertJsonPath('meta.total', 2)
        ->assertJsonPath('data.0.id', $fixtures['mainSale']->id)
        ->assertJsonPath('data.1.id', $fixtures['branchSale']->id);

    // Filter warehouse_id konsisten antara list dan summary
    $filteredSummary = $this->getJson(route('v1.logistics.pos-sales.summary', [
        'warehouse_id' => $fixtures['mainWarehouse']->id,
    ]));
    $filteredSummary->assertOk()
        ->assertJsonPath('data.total_transactions', 1)
        ->assertJsonPath('data.total_items_sold', 4)
        ->assertJsonPath('data.total_sales', 6000)
        ->assertJsonPath('data.average_transaction_value', 6000);

    // Detail hanya memuat item milik transaksi tersebut
    $detailRes = $this->getJson(route('v1.logistics.pos-sales.show', $fixtures['mainSale']->id));
    $detailRes->assertOk()
        ->assertJsonCount(1, 'data.items')
        ->assertJsonPath('data.items.0.pos_sale_id', $fixtures['mainSale']->id)
        ->assertJsonPath('data.items.0.warehouse_stock_id', $fixtures['validStock']->id)
        ->assertJsonPath('data.total_amount', 6000);

    // Akses silang record Pengeluaran Barang / flag NULL lewat endpoint Penjualan Bebas ditolak 404
    $this->getJson(route('v1.logistics.pos-sales.show', $fixtures['goodsIssue']->id))->assertNotFound();
    $this->getJson(route('v1.logistics.pos-sales.show', $fixtures['nullFlagIssue']->id))->assertNotFound();

    // Validasi parameter filter invalid -> 422
    $this->getJson(route('v1.logistics.pos-sales.index', ['per_page' => 500]))->assertUnprocessable();
    $this->getJson(route('v1.logistics.pos-sales.index', ['warehouse_id' => 999999]))->assertUnprocessable();
    $this->getJson(route('v1.logistics.pos-sales.index', ['start_date' => 'bukan-tanggal']))->assertUnprocessable();

    // Bebas N+1
    DB::flushQueryLog();
    DB::enableQueryLog();
    $this->getJson(route('v1.logistics.pos-sales.index'))->assertOk();
    $queries = count(DB::getQueryLog());
    DB::disableQueryLog();
    expect($queries)->toBeLessThanOrEqual(15);
});

it('mengekspor CSV Penjualan Bebas dengan cakupan filter konsisten dan sanitasi formula spreadsheet', function () {
    $user = User::factory()->create();
    $fixtures = seedPosSaleFixtures($user);
    Auth::signIn($user, menus: [GoodsIssue::POS_SALE_MENU_LINK]);

    $response = $this->get(route('v1.logistics.pos-sales.export', [
        'warehouse_id' => $fixtures['mainWarehouse']->id,
    ]));

    $response->assertOk();
    $content = $response->streamedContent();
    expect($content)->toContain('No,"No Transaksi",Tanggal,Pembeli,"Jumlah Item","Total Kuantitas",Total,Gudang,Status,"Sumber Nominal"')
        ->and($content)->toContain("'=Pembeli Formula")
        ->and($content)->not->toContain('Budi Santoso')
        ->and($content)->not->toContain('Barang Rusak Gudang');
});

it('membatasi perubahan Penjualan Bebas pada draf baru dan menjaga dokumen historis', function () {
    $user = User::factory()->create();
    $fixtures = seedPosSaleFixtures($user);
    $payload = ['transaction_date' => '2026-12-09', 'customer_id' => $fixtures['employee']->id];

    $this->postJson(route('v1.logistics.pos-sales.store'), $payload)->assertUnauthorized();
    Auth::signIn($user, menus: [GoodsIssue::MENU_LINK]);
    $this->postJson(route('v1.logistics.pos-sales.store'), $payload)->assertForbidden();
    Auth::signIn($user, menus: [GoodsIssue::POS_SALE_MENU_LINK]);

    $this->postJson(route('v1.logistics.pos-sales.store'), [])->assertUnprocessable();
    $this->putJson(route('v1.logistics.pos-sales.update', $fixtures['goodsIssue']->id), $payload)->assertNotFound();
    $this->putJson(route('v1.logistics.pos-sales.update', $fixtures['mainSale']->id), $payload)->assertConflict();
    $this->deleteJson(route('v1.logistics.pos-sales.destroy', $fixtures['mainSale']->id))->assertConflict();
    $this->postJson(route('v1.logistics.pos-sales.cancel', $fixtures['mainSale']->id), ['reason' => 'Batal'])->assertConflict();

    $draft = $this->postJson(route('v1.logistics.pos-sales.store'), $payload)
        ->assertCreated()->assertJsonPath('data.status', 'draft')->json('data.id');
    $this->postJson(route('v1.logistics.pos-sales.items.store', $draft), [
        'warehouse_stock_id' => $fixtures['validStock']->id,
        'quantity' => 5,
    ])->assertCreated();
    $this->deleteJson(route('v1.logistics.pos-sales.destroy', $draft))->assertNoContent();
    $this->getJson(route('v1.logistics.pos-sales.show', $draft))->assertNotFound();
    expect(GoodsIssue::query()->withDeleted()->findOrFail($draft)->isDeleted())->toBeTrue()
        ->and(GoodsIssueDetail::query()->withDeleted()->where('id_lgs_pengeluaran', $draft)->sole()->isDeleted())->toBeTrue()
        ->and($fixtures['validStock']->fresh()->qty)->toBe(50);
});

it('mencari pembeli pegawai aktif dan menyimpan identitas dari referensi tanpa menebak data lama', function () {
    $user = User::factory()->create();
    $fixtures = seedPosSaleFixtures($user);
    [$buyer, $inactive] = Editor::actAs($user->id, static function (): array {
        $position = Position::create(['kode' => 'JBT-POS-DR', 'jabatan' => 'Dokter', 'status' => ActiveFlag::Active]);
        $person = MasterPersonIndex::create(['nama' => 'Person Pembeli POS', 'no_hp' => '08123456780']);
        $buyer = Employee::create(['id_mpi' => $person->id, 'id_jabatan' => $position->id, 'nip' => 'POS001', 'status' => ActiveFlag::Active]);
        $inactive = Employee::create(['id_mpi' => $person->id, 'nip' => 'POS002', 'status' => ActiveFlag::Inactive]);

        return [$buyer, $inactive];
    });
    Auth::signIn($user, menus: [GoodsIssue::POS_SALE_MENU_LINK]);

    $this->getJson(route('v1.lookups.employees', ['search' => 'Person Pembeli', 'is_active' => 1]))
        ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $buyer->id)
        ->assertJsonPath('data.0.profession', 'Dokter')->assertJsonPath('data.0.code', 'POS001');

    $store = route('v1.logistics.pos-sales.store');
    $header = ['transaction_date' => '2026-12-10', 'customer_name' => 'Nama dari klien'];
    $this->postJson($store, $header)->assertUnprocessable()->assertJsonValidationErrors('customer_id');
    $this->postJson($store, $header + ['customer_id' => $inactive->id])
        ->assertUnprocessable()->assertJsonValidationErrors('customer_id');
    $this->postJson($store, $header + ['customer_id' => 999999])
        ->assertUnprocessable()->assertJsonValidationErrors('customer_id');
    $id = $this->postJson($store, $header + ['customer_id' => $buyer->id])->assertCreated()
        ->assertJsonPath('data.customer_id', $buyer->id)
        ->assertJsonPath('data.customer.profession', 'Dokter')
        ->assertJsonPath('data.buyer_name', 'Person Pembeli POS')->json('data.id');

    $sale = GoodsIssue::findOrFail($id);
    expect($sale->pembeli)->toBe('Person Pembeli POS')
        ->and($sale->posSaleState?->customer_id)->toBe($buyer->id)
        ->and($sale->id_pegawai)->not->toBe($buyer->id);
    $buyer->person?->update(['nama' => 'Nama Pegawai Diperbarui']);
    $this->getJson(route('v1.logistics.pos-sales.show', $id))->assertOk()
        ->assertJsonPath('data.customer_id', $buyer->id)->assertJsonPath('data.buyer_name', 'Person Pembeli POS');
    $this->putJson(route('v1.logistics.pos-sales.update', $id), $header + ['customer_id' => $fixtures['employee']->id])
        ->assertOk()->assertJsonPath('data.customer_id', $fixtures['employee']->id)
        ->assertJsonPath('data.buyer_name', 'Apt. Kasir POS');

    $legacy = $fixtures['mainSale'];
    $this->getJson(route('v1.logistics.pos-sales.show', $legacy->id))
        ->assertOk()->assertJsonPath('data.customer_id', null)->assertJsonPath('data.buyer_name', $legacy->pembeli);
    $legacy->posSaleState()->create(['status' => 'draft']);
    $this->postJson(route('v1.logistics.pos-sales.finalize', $legacy->id), ['payment_method' => 'tunai', 'paid_amount' => 10000])
        ->assertUnprocessable()->assertJsonValidationErrors('customer_id');
    expect($fixtures['validStock']->fresh()->qty)->toBe(50);
});

it('mengubah draf, mencatat harga penjualan, dan membatalkan tanpa mengembalikan stok dua kali', function () {
    $user = User::factory()->create();
    $fixtures = seedPosSaleFixtures($user);
    Auth::signIn($user, menus: [GoodsIssue::POS_SALE_MENU_LINK]);

    $draft = $this->postJson(route('v1.logistics.pos-sales.store'), [
        'transaction_date' => '2026-12-09',
        'customer_id' => $fixtures['employee']->id,
    ])->assertCreated()->json('data.id');
    $this->putJson(route('v1.logistics.pos-sales.update', $draft), [
        'transaction_date' => '2026-12-10',
        'customer_id' => $fixtures['employee']->id,
    ])->assertOk()->assertJsonPath('data.buyer_name', 'Apt. Kasir POS')->assertJsonPath('data.sale_date', '2026-12-10');

    $payment = ['payment_method' => 'tunai', 'paid_amount' => 5000];
    $finalize = route('v1.logistics.pos-sales.finalize', $draft);
    $this->postJson($finalize, $payment)->assertUnprocessable()->assertJsonValidationErrors('items');
    $this->postJson(route('v1.logistics.pos-sales.items.store', $draft), [
        'warehouse_stock_id' => $fixtures['expiredStock']->id,
        'quantity' => 1,
    ])->assertUnprocessable()->assertJsonValidationErrors('warehouse_stock_id');

    $line = $this->postJson(route('v1.logistics.pos-sales.items.store', $draft), [
        'warehouse_stock_id' => $fixtures['validStock']->id,
        'quantity' => 2,
        'unit_price' => 0,
    ])->assertCreated()->assertJsonPath('data.unit_price', 1500)->json('data.id');
    $this->putJson(route('v1.logistics.pos-sales.items.update', [$draft, $line]), ['quantity' => 3])
        ->assertOk()->assertJsonPath('data.quantity', 3);
    $removable = $this->postJson(route('v1.logistics.pos-sales.items.store', $draft), [
        'warehouse_stock_id' => $fixtures['branchStock']->id,
        'quantity' => 1,
    ])->assertCreated()->json('data.id');
    $this->deleteJson(route('v1.logistics.pos-sales.items.destroy', [$draft, $removable]))->assertNoContent();

    $summary = route('v1.logistics.pos-sales.summary', ['buyer_name' => 'Apt. Kasir POS']);
    $this->getJson($summary)->assertOk()->assertJsonPath('data.total_transactions', 0);
    expect($fixtures['validStock']->fresh()->qty)->toBe(50);

    // Validasi nominal bayar wajib dan tidak kurang dari total (4500)
    $this->postJson($finalize, ['payment_method' => 'tunai'])
        ->assertUnprocessable()->assertJsonValidationErrors('paid_amount');
    $this->postJson($finalize, ['payment_method' => 'tunai', 'paid_amount' => 4000])
        ->assertUnprocessable()->assertJsonValidationErrors('paid_amount');
    expect($fixtures['validStock']->fresh()->qty)->toBe(50);

    $this->postJson($finalize, $payment)->assertOk()
        ->assertJsonPath('data.status', 'completed')
        ->assertJsonPath('data.payment_method', 'tunai')
        ->assertJsonPath('data.total_amount', 4500)
        ->assertJsonPath('data.paid_amount', 5000)
        ->assertJsonPath('data.change_amount', 500)
        ->assertJsonPath('data.price_is_estimated', false);
    $this->postJson($finalize, $payment)->assertOk()->assertJsonPath('data.id', $draft);
    expect($fixtures['validStock']->fresh()->qty)->toBe(47);

    Editor::actAs($user->id, static fn () => $fixtures['validStock']->update(['harga_jual' => 2200]));
    $this->getJson(route('v1.logistics.pos-sales.show', $draft))->assertOk()->assertJsonPath('data.total_amount', 4500);
    $this->getJson($summary)->assertOk()->assertJsonPath('data.total_sales', 4500)->assertJsonPath('data.price_is_estimated', false);
    $this->deleteJson(route('v1.logistics.pos-sales.destroy', $draft))->assertConflict();
    $this->putJson(route('v1.logistics.pos-sales.items.update', [$draft, $line]), ['quantity' => 1])->assertConflict();

    $cancel = route('v1.logistics.pos-sales.cancel', $draft);
    $this->postJson($cancel, ['reason' => 'Pembeli mengembalikan barang'])->assertOk()
        ->assertJsonPath('data.status', 'cancelled')
        ->assertJsonPath('data.cancel_reason', 'Pembeli mengembalikan barang');
    $this->postJson($cancel, ['reason' => 'Permintaan diulang'])->assertOk();
    expect($fixtures['validStock']->fresh()->qty)->toBe(50);
    $this->getJson($summary)->assertOk()->assertJsonPath('data.total_sales', 0);
});

it('memeriksa ulang saldo seluruh lot dan membatalkan pengurangan parsial saat finalisasi gagal', function () {
    $user = User::factory()->create();
    $fixtures = seedPosSaleFixtures($user);
    Auth::signIn($user, menus: [GoodsIssue::POS_SALE_MENU_LINK]);

    $draft = $this->postJson(route('v1.logistics.pos-sales.store'), [
        'transaction_date' => '2026-12-09',
        'customer_id' => $fixtures['employee']->id,
    ])->assertCreated()->json('data.id');
    foreach ([$fixtures['validStock'], $fixtures['branchStock']] as $stock) {
        $this->postJson(route('v1.logistics.pos-sales.items.store', $draft), [
            'warehouse_stock_id' => $stock->id,
            'quantity' => 5,
        ])->assertCreated();
    }
    Editor::actAs($user->id, static fn () => $fixtures['branchStock']->update(['qty' => 3]));
    $this->postJson(route('v1.logistics.pos-sales.finalize', $draft), ['payment_method' => 'non_tunai'])
        ->assertUnprocessable()->assertJsonValidationErrors('quantity');
    expect($fixtures['validStock']->fresh()->qty)->toBe(50)
        ->and($fixtures['branchStock']->fresh()->qty)->toBe(3);
    $this->getJson(route('v1.logistics.pos-sales.show', $draft))->assertOk()->assertJsonPath('data.status', 'draft');
});

it('menyamakan perhitungan total daftar, detail, ringkasan, dan CSV ketika harga stok 0 memakai fallback harga master obat', function () {
    $user = User::factory()->create();
    $fixtures = seedPosSaleFixtures($user);
    Auth::signIn($user, menus: [GoodsIssue::POS_SALE_MENU_LINK]);

    Editor::actAs($user->id, static function () use ($fixtures): void {
        $medicine = $fixtures['validStock']->fakturDetail->medicine;
        $medicine->harga_jual = 2500;
        $medicine->save();

        $fixtures['validStock']->harga_jual = 0;
        $fixtures['validStock']->save();
    });

    // mainSale has 4 units of validStock -> 4 * 2500 = 10000 across ALL endpoints
    $list = $this->getJson(route('v1.logistics.pos-sales.index', [
        'warehouse_id' => $fixtures['mainWarehouse']->id,
    ]))->assertOk();
    expect((float) $list->json('data.0.total_amount'))->toBe(10000.0)
        ->and($list->json('data.0.price_is_estimated'))->toBeTrue();

    $detail = $this->getJson(route('v1.logistics.pos-sales.show', $fixtures['mainSale']->id))->assertOk();
    expect((float) $detail->json('data.total_amount'))->toBe(10000.0)
        ->and($detail->json('data.price_is_estimated'))->toBeTrue()
        ->and($detail->json('data.items.0.price_is_estimated'))->toBeTrue()
        ->and((float) $detail->json('data.items.0.unit_price'))->toBe(2500.0)
        ->and((float) $detail->json('data.items.0.subtotal'))->toBe(10000.0);

    $summary = $this->getJson(route('v1.logistics.pos-sales.summary', [
        'warehouse_id' => $fixtures['mainWarehouse']->id,
    ]))->assertOk();
    expect((float) $summary->json('data.total_sales'))->toBe(10000.0)
        ->and($summary->json('data.price_is_estimated'))->toBeTrue();

    $csv = $this->get(route('v1.logistics.pos-sales.export', [
        'warehouse_id' => $fixtures['mainWarehouse']->id,
    ]))->assertOk()->streamedContent();
    expect($csv)->toContain(',4,10000,');

    // Harga stok negatif (-100) harus jatuh ke harga master (5000) baik di detail maupun summary/CSV -> 4 * 5000 = 20000
    Editor::actAs($user->id, static function () use ($fixtures): void {
        $medicine = $fixtures['validStock']->fakturDetail->medicine;
        $medicine->harga_jual = 5000;
        $medicine->save();

        $fixtures['validStock']->harga_jual = -100;
        $fixtures['validStock']->save();
    });

    $negDetail = $this->getJson(route('v1.logistics.pos-sales.show', $fixtures['mainSale']->id))->assertOk();
    $negSummary = $this->getJson(route('v1.logistics.pos-sales.summary', [
        'warehouse_id' => $fixtures['mainWarehouse']->id,
    ]))->assertOk();
    $negCsv = $this->get(route('v1.logistics.pos-sales.export', [
        'warehouse_id' => $fixtures['mainWarehouse']->id,
    ]))->assertOk()->streamedContent();

    expect((float) $negDetail->json('data.total_amount'))->toBe(20000.0)
        ->and((float) $negSummary->json('data.total_sales'))->toBe(20000.0)
        ->and($negCsv)->toContain(',4,20000,');

    // Pembulatan half-up 4.125 (0.125 * 33) harus konsisten 4.13 di detail dan summary
    Editor::actAs($user->id, static function () use ($fixtures): void {
        $fixtures['validStock']->harga_jual = 33;
        $fixtures['validStock']->save();

        GoodsIssueDetail::query()
            ->where('id_lgs_pengeluaran', $fixtures['mainSale']->id)
            ->update(['jumlah' => 0.125]);
    });

    $roundDetail = $this->getJson(route('v1.logistics.pos-sales.show', $fixtures['mainSale']->id))->assertOk();
    $roundSummary = $this->getJson(route('v1.logistics.pos-sales.summary', [
        'warehouse_id' => $fixtures['mainWarehouse']->id,
    ]))->assertOk();

    expect((float) $roundDetail->json('data.total_amount'))->toBe(4.13)
        ->and((float) $roundSummary->json('data.total_sales'))->toBe(4.13);

    // Presisi historis 2.1249996 x 1 harus konsisten 2.12 di detail dan summary
    Editor::actAs($user->id, static function () use ($fixtures): void {
        $fixtures['validStock']->harga_jual = 2.1249996;
        $fixtures['validStock']->save();

        GoodsIssueDetail::query()
            ->where('id_lgs_pengeluaran', $fixtures['mainSale']->id)
            ->update(['jumlah' => 1]);
    });

    $subHalfDetail = $this->getJson(route('v1.logistics.pos-sales.show', $fixtures['mainSale']->id))->assertOk();
    $subHalfSummary = $this->getJson(route('v1.logistics.pos-sales.summary', [
        'warehouse_id' => $fixtures['mainWarehouse']->id,
    ]))->assertOk();

    expect((float) $subHalfDetail->json('data.total_amount'))->toBe(2.12)
        ->and((float) $subHalfSummary->json('data.total_sales'))->toBe(2.12);

    // Baris historis dengan referensi lgs_log_stok yang hilang tetap dihitung pada total kuantitas (1.5 + 7 = 8.5) dengan nilai 0
    Editor::actAs($user->id, static function () use ($fixtures): void {
        $fixtures['validStock']->harga_jual = 1000;
        $fixtures['validStock']->save();

        GoodsIssueDetail::query()
            ->where('id_lgs_pengeluaran', $fixtures['mainSale']->id)
            ->update(['jumlah' => 1.5]);

        GoodsIssueDetail::create([
            'id_lgs_pengeluaran' => $fixtures['mainSale']->id,
            'id_lgs_log_stok' => 99999999,
            'jumlah' => 7,
            'status' => 1,
        ]);
    });

    $orphanDetail = $this->getJson(route('v1.logistics.pos-sales.show', $fixtures['mainSale']->id))->assertOk();
    $orphanSummary = $this->getJson(route('v1.logistics.pos-sales.summary', [
        'warehouse_id' => $fixtures['mainWarehouse']->id,
    ]))->assertOk();

    expect((float) $orphanDetail->json('data.total_quantity'))->toBe(8.5)
        ->and((float) $orphanSummary->json('data.total_items_sold'))->toBe(8.5)
        ->and((float) $orphanDetail->json('data.total_amount'))->toBe(1500.0)
        ->and((float) $orphanSummary->json('data.total_sales'))->toBe(1500.0);
});

it('menolak penambahan dan finalisasi item Penjualan Bebas ketika harga lot dan master sama-sama Rp0', function () {
    $user = User::factory()->create();
    $fixtures = seedPosSaleFixtures($user);
    Auth::signIn($user, menus: [GoodsIssue::POS_SALE_MENU_LINK]);

    $zeroStock = Editor::actAs($user->id, static function () use ($fixtures): StockLog {
        $med = new Medicine([
            'kode' => 'OBT-ZERO-POS',
            'nama' => 'Obat Tanpa Harga',
            'status' => '1',
        ]);
        $med->harga_jual = 0;
        $med->save();
        $invoice = Invoice::query()->firstOrFail();
        $detail = InvoiceDetail::create([
            'id_lgs_faktur' => $invoice->id,
            'id_obat' => $med->id,
            'qty' => 10,
            'harga_beli' => 0,
            'ed' => '2029-12-31',
            'batch' => 'BATCH-ZERO-PRICE',
            'status' => 1,
        ]);

        return StockLog::create([
            'id_lgs_faktur_detail' => $detail->id,
            'id_gudang' => $fixtures['mainWarehouse']->id,
            'qty' => 10,
            'tanggal_transaksi' => '2026-12-01 09:00:00',
            'harga_jual' => 0,
            'status' => 1,
        ]);
    });

    $draft = $this->postJson(route('v1.logistics.pos-sales.store'), [
        'transaction_date' => '2026-12-09',
        'customer_id' => $fixtures['employee']->id,
    ])->assertCreated()->json('data.id');

    $this->postJson(route('v1.logistics.pos-sales.items.store', $draft), [
        'warehouse_stock_id' => $zeroStock->id,
        'quantity' => 2,
    ])->assertUnprocessable()->assertJsonValidationErrors('warehouse_stock_id');

    // Simulasikan lot yang awalnya berharga 1500 lalu diturunkan menjadi 0 sebelum finalisasi
    $lineId = $this->postJson(route('v1.logistics.pos-sales.items.store', $draft), [
        'warehouse_stock_id' => $fixtures['validStock']->id,
        'quantity' => 2,
    ])->assertCreated()->json('data.id');

    Editor::actAs($user->id, static function () use ($fixtures): void {
        $med = $fixtures['validStock']->fakturDetail->medicine;
        $med->harga_jual = 0;
        $med->save();
        $fixtures['validStock']->update(['harga_jual' => 0]);
    });

    $this->postJson(route('v1.logistics.pos-sales.finalize', $draft), [
        'payment_method' => 'tunai',
        'paid_amount' => 1000,
    ])->assertUnprocessable()->assertJsonValidationErrors('warehouse_stock_id');

    expect($zeroStock->fresh()->qty)->toBe(10)
        ->and($fixtures['validStock']->fresh()->qty)->toBe(50)
        ->and(GoodsIssueDetail::findOrFail($lineId)->id_lgs_pengeluaran)->toBe($draft);
});
