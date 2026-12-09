<?php

use App\Enums\ActiveFlag;
use App\Models\Logistics\Invoice;
use App\Models\Logistics\InvoiceDetail;
use App\Models\Logistics\StockLog;
use App\Models\Logistics\StockMutation;
use App\Models\MasterData\Medicine;
use App\Models\MasterData\MedicineCategory;
use App\Models\MasterData\MedicineUnit;
use App\Models\MasterData\Supplier;
use App\Models\MasterData\Warehouse;
use App\Models\User;
use App\Support\Editor;
use Illuminate\Support\Facades\DB;
use Tests\Support\Auth;

function seedOpnameFixtures(User $user): array
{
    return Editor::actAs($user->id, function (): array {
        $unit = MedicineUnit::create([
            'nama' => 'Tablet',
            'status' => '1',
        ]);

        $category = MedicineCategory::create([
            'nama' => 'Analgesik',
            'status' => '1',
        ]);

        $supplier = Supplier::create([
            'nama' => 'PBF Formula Test',
            'status' => 1,
        ]);

        $mainWarehouse = Warehouse::create([
            'kode' => 'GDG-01',
            'nama' => 'Gudang Utama',
            'status' => ActiveFlag::Active,
        ]);

        $rajalWarehouse = Warehouse::create([
            'kode' => 'GDG-02',
            'nama' => 'Apotek Rajal',
            'status' => ActiveFlag::Active,
        ]);

        $medA = Medicine::create([
            'kode' => 'OBT-001',
            'nama' => 'Paracetamol 500mg',
            'id_kategori_obat' => $category->id,
            'id_satuan_obat' => $unit->id,
            'status' => '1',
        ]);

        $medB = Medicine::create([
            'kode' => '=CMD|calc',
            'nama' => '+Amoxicillin 500mg',
            'id_kategori_obat' => $category->id,
            'id_satuan_obat' => $unit->id,
            'status' => '1',
        ]);

        $invoice = Invoice::create([
            'nomor' => 'FKT-SO-001',
            'id_supplier' => $supplier->id,
            'tanggal' => '2026-12-01',
            'jumlah' => 100000,
            'diskon' => 0,
            'ppn' => 0,
            'total' => 100000,
            'lunas' => 1,
            'status' => 1,
        ]);

        $detailA = InvoiceDetail::create([
            'id_lgs_faktur' => $invoice->id,
            'id_obat' => $medA->id,
            'qty' => 50,
            'harga_beli' => 1000,
            'ed' => '2028-06-30',
            'batch' => 'BATCH-ALP-01',
            'status' => 1,
        ]);

        $detailB = InvoiceDetail::create([
            'id_lgs_faktur' => $invoice->id,
            'id_obat' => $medB->id,
            'qty' => 20,
            'harga_beli' => 1800,
            'ed' => '2026-01-01',
            'batch' => '-BATCH-EXP',
            'status' => 1,
        ]);

        $stockActive = StockLog::create([
            'id_lgs_faktur_detail' => $detailA->id,
            'id_gudang' => $mainWarehouse->id,
            'qty' => 50,
            'tanggal_transaksi' => '2026-12-01 09:00:00',
            'harga_jual' => 1500,
            'status' => 1,
        ]);

        $stockZero = StockLog::create([
            'id_lgs_faktur_detail' => $detailB->id,
            'id_gudang' => $rajalWarehouse->id,
            'qty' => 0,
            'tanggal_transaksi' => '2026-12-01 09:05:00',
            'harga_jual' => 2500,
            'status' => 1,
        ]);

        $stockSharedB = StockLog::create([
            'id_lgs_faktur_detail' => $detailB->id,
            'id_gudang' => $mainWarehouse->id,
            'qty' => 15,
            'tanggal_transaksi' => '2026-12-01 09:10:00',
            'harga_jual' => 2600,
            'status' => 1,
        ]);

        return compact(
            'unit',
            'mainWarehouse',
            'rajalWarehouse',
            'medA',
            'medB',
            'detailA',
            'detailB',
            'stockActive',
            'stockZero',
            'stockSharedB',
        );
    });
}

it('mengatur izin daftar, detail, ekspor Stok Opname dan lookup gudang secara ketat', function () {
    $user = User::factory()->create();
    $fixtures = seedOpnameFixtures($user);
    $stockId = $fixtures['stockActive']->id;

    // Tamu -> 401
    $this->getJson(route('v1.logistics.stock-opnames.index'))->assertUnauthorized();
    $this->getJson(route('v1.logistics.stock-opnames.show', $stockId))->assertUnauthorized();
    $this->getJson(route('v1.logistics.stock-opnames.export'))->assertUnauthorized();
    $this->getJson(route('v1.lookups.warehouses'))->assertUnauthorized();

    // Grup lain tanpa izin stok opname -> 403
    Auth::signIn(User::factory()->create(), menus: [StockMutation::MENU_LINK]);
    $this->getJson(route('v1.logistics.stock-opnames.index'))->assertForbidden();
    $this->getJson(route('v1.logistics.stock-opnames.show', $stockId))->assertForbidden();
    $this->get(route('v1.logistics.stock-opnames.export'))->assertForbidden();
    $this->getJson(route('v1.lookups.warehouses'))->assertOk();

    // Grup pemilik Stok Opname bisa mengakses list, detail, export, dan lookup gudang, tetapi ditolak CRUD Gudang
    Auth::signIn($user, menus: [StockLog::OPNAME_MENU_LINK]);
    $this->getJson(route('v1.logistics.stock-opnames.index'))->assertOk();
    $this->getJson(route('v1.logistics.stock-opnames.show', $stockId))->assertOk();
    $this->get(route('v1.logistics.stock-opnames.export'))->assertOk();
    $this->getJson(route('v1.lookups.warehouses'))->assertOk()->assertJsonCount(2, 'data');

    $this->getJson(route('v1.master-data.warehouses.index'))->assertForbidden();
    $this->postJson(route('v1.master-data.warehouses.store'), [])->assertForbidden();
});

it('menampilkan daftar, detail, filter, pencarian, urutan, validasi 422, dan mencegah N+1 pada Stok Opname', function () {
    $user = User::factory()->create();
    $fixtures = seedOpnameFixtures($user);
    Auth::signIn($user, menus: [StockLog::OPNAME_MENU_LINK]);

    // Default menyembunyikan stok 0 (2 dari 3 baris aktif memiliki qty > 0)
    $defaultRes = $this->getJson(route('v1.logistics.stock-opnames.index'));
    $defaultRes->assertOk()
        ->assertJsonPath('meta.total', 2)
        ->assertJsonPath('data.0.warehouse.name', 'Gudang Utama')
        ->assertJsonPath('data.0.medicine.name', 'Paracetamol 500mg')
        ->assertJsonPath('data.0.unit.name', 'Tablet')
        ->assertJsonPath('data.0.batch_number', 'BATCH-ALP-01')
        ->assertJsonPath('data.0.expiration_date', '2028-06-30')
        ->assertJsonPath('data.0.expiration_date_display', '30/06/2028')
        ->assertJsonPath('data.0.stock', 50);

    // Menampilkan stok 0 saat hide_zero_stock=0
    $withZeroRes = $this->getJson(route('v1.logistics.stock-opnames.index', ['hide_zero_stock' => 0]));
    $withZeroRes->assertOk()->assertJsonPath('meta.total', 3);

    // Filter per gudang termasuk gudang dengan stok 0
    $this->getJson(route('v1.logistics.stock-opnames.index', [
        'warehouse_id' => $fixtures['rajalWarehouse']->id,
        'hide_zero_stock' => 0,
    ]))->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $fixtures['stockZero']->id);

    // warehouse_id=all diperlakukan sebagai semua gudang
    $this->getJson(route('v1.logistics.stock-opnames.index', ['warehouse_id' => 'all']))
        ->assertOk()
        ->assertJsonPath('meta.total', 2);

    // Pencarian nama obat, kode, batch, dan satuan
    $this->getJson(route('v1.logistics.stock-opnames.index', ['search' => 'BATCH-ALP-01']))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $fixtures['stockActive']->id);

    // Sortir berdasarkan stok desc
    $this->getJson(route('v1.logistics.stock-opnames.index', ['sort' => 'quantity', 'direction' => 'desc']))
        ->assertOk()
        ->assertJsonPath('data.0.stock', 50);

    // Detail baris stok
    $this->getJson(route('v1.logistics.stock-opnames.show', $fixtures['stockSharedB']->id))
        ->assertOk()
        ->assertJsonPath('data.is_expired', true)
        ->assertJsonPath('data.selling_price', 2600)
        ->assertJsonPath('data.stock', 15);

    // Baris nonaktif mengembalikan 404
    Editor::actAs($user->id, function () use ($fixtures): void {
        $fixtures['stockZero']->status = 0;
        $fixtures['stockZero']->save();
    });
    $this->getJson(route('v1.logistics.stock-opnames.show', $fixtures['stockZero']->id))->assertNotFound();

    // Validasi parameter 422
    $this->getJson(route('v1.logistics.stock-opnames.index', ['per_page' => 500]))->assertUnprocessable();
    $this->getJson(route('v1.logistics.stock-opnames.index', ['sort' => 'kolom_palsu']))->assertUnprocessable();
    $this->getJson(route('v1.logistics.stock-opnames.index', ['warehouse_id' => 999999]))->assertUnprocessable();
    $this->getJson(route('v1.logistics.stock-opnames.index', ['hide_zero_stock' => 'bukan-bool']))->assertUnprocessable();

    // Uji bebas N+1: query count tetap kecil dan konstan
    DB::flushQueryLog();
    DB::enableQueryLog();
    $this->getJson(route('v1.logistics.stock-opnames.index', ['per_page' => 15]))->assertOk();
    $queries = count(DB::getQueryLog());
    DB::disableQueryLog();
    expect($queries)->toBeLessThanOrEqual(12);
});

it('mengekspor CSV Stok Opname dengan cakupan filter sama dan sanitasi formula spreadsheet', function () {
    $user = User::factory()->create();
    $fixtures = seedOpnameFixtures($user);
    Auth::signIn($user, menus: [StockLog::OPNAME_MENU_LINK]);

    $response = $this->get(route('v1.logistics.stock-opnames.export', [
        'warehouse_id' => $fixtures['mainWarehouse']->id,
        'search' => 'Amoxicillin',
    ]));

    $response->assertOk();
    $content = $response->streamedContent();
    expect($content)->toContain('"Kode Obat","Nama Obat",Satuan,"Nomor Batch",Kedaluwarsa,"Harga Jual","Stok Saat Ini"')
        ->and($content)->toContain("'=CMD|calc")
        ->and($content)->toContain("'+Amoxicillin 500mg")
        ->and($content)->toContain("'-BATCH-EXP")
        ->and($content)->not->toContain('BATCH-ALP-01');
});

it('menahan jalur tulis tambah dan edit baris Stok Opname (405) tanpa mengubah saldo maupun ED batch', function () {
    $user = User::factory()->create();
    $fixtures = seedOpnameFixtures($user);
    Auth::signIn($user, menus: [StockLog::OPNAME_MENU_LINK]);

    $this->postJson('/api/v1/logistics/stock-opnames', [
        'warehouse_id' => $fixtures['mainWarehouse']->id,
    ])->assertStatus(405);

    $this->patchJson("/api/v1/logistics/stock-opnames/{$fixtures['stockSharedB']->id}", [
        'stock' => 99,
        'selling_price' => 9999,
        'expiration_date' => '2030-01-01',
    ])->assertStatus(405);

    expect($fixtures['stockSharedB']->fresh()->qty)->toBe(15)
        ->and((float) $fixtures['stockSharedB']->fresh()->harga_jual)->toBe(2600.0)
        ->and($fixtures['detailB']->fresh()->ed)->toBe('2026-01-01');
});
