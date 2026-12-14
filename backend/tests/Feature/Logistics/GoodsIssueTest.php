<?php

use App\Enums\ActiveFlag;
use App\Models\Logistics\GoodsIssue;
use App\Models\Logistics\GoodsIssueDetail;
use App\Models\Logistics\Invoice;
use App\Models\Logistics\InvoiceDetail;
use App\Models\Logistics\StockLog;
use App\Models\Logistics\StockMutation;
use App\Models\MasterData\Employee;
use App\Models\MasterData\MasterPersonIndex;
use App\Models\MasterData\Medicine;
use App\Models\MasterData\MedicineCategory;
use App\Models\MasterData\MedicineUnit;
use App\Models\MasterData\Supplier;
use App\Models\MasterData\Warehouse;
use App\Models\User;
use App\Support\Editor;
use Illuminate\Support\Facades\DB;
use Tests\Support\Auth;

function seedGoodsIssueFixtures(User $user): array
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
            'nama' => 'PBF Pengeluaran Test',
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

        $mpi = MasterPersonIndex::create([
            'nama' => '=Apt. Petugas Pengeluaran',
            'no_hp' => '08123456789',
            'status' => ActiveFlag::Active,
        ]);

        $employee = Employee::create([
            'id_mpi' => $mpi->id,
            'nip' => '19900101',
            'status' => ActiveFlag::Active,
        ]);

        $med = Medicine::create([
            'kode' => 'OBT-GI-01',
            'nama' => 'Paracetamol 500mg',
            'id_kategori_obat' => $category->id,
            'id_satuan_obat' => $unit->id,
            'status' => '1',
        ]);

        $invoice = Invoice::create([
            'nomor' => 'FKT-GI-001',
            'id_supplier' => $supplier->id,
            'tanggal' => '2026-12-01',
            'jumlah' => 50000,
            'diskon' => 0,
            'ppn' => 0,
            'total' => 50000,
            'lunas' => 1,
            'status' => 1,
        ]);

        $validFakturDetail = InvoiceDetail::create([
            'id_lgs_faktur' => $invoice->id,
            'id_obat' => $med->id,
            'qty' => 50,
            'harga_beli' => 800,
            'ed' => '2028-12-31',
            'batch' => 'BATCH-VALID',
            'status' => 1,
        ]);

        $expiredFakturDetail = InvoiceDetail::create([
            'id_lgs_faktur' => $invoice->id,
            'id_obat' => $med->id,
            'qty' => 20,
            'harga_beli' => 800,
            'ed' => '2025-01-01',
            'batch' => 'BATCH-EXPIRED',
            'status' => 1,
        ]);

        $validStock = StockLog::create([
            'id_lgs_faktur_detail' => $validFakturDetail->id,
            'id_gudang' => $mainWarehouse->id,
            'qty' => 40,
            'tanggal_transaksi' => '2026-12-01 09:00:00',
            'harga_jual' => 1200,
            'status' => 1,
        ]);

        $expiredStock = StockLog::create([
            'id_lgs_faktur_detail' => $expiredFakturDetail->id,
            'id_gudang' => $mainWarehouse->id,
            'qty' => 20,
            'tanggal_transaksi' => '2026-12-01 09:05:00',
            'harga_jual' => 1200,
            'status' => 1,
        ]);

        $otherWarehouseStock = StockLog::create([
            'id_lgs_faktur_detail' => $validFakturDetail->id,
            'id_gudang' => $rajalWarehouse->id,
            'qty' => 15,
            'tanggal_transaksi' => '2026-12-01 09:10:00',
            'harga_jual' => 1250,
            'status' => 1,
        ]);

        // 1. Pengeluaran eksplisit (`flag = 'pengeluaran'`)
        $explicitIssue = GoodsIssue::create([
            'tanggal' => '2026-12-05',
            'id_pegawai' => $employee->id,
            'keperluan' => '+Barang Rusak Kemasan',
            'status' => 1,
            'flag' => GoodsIssue::FLAG_PENGELUARAN,
        ]);
        GoodsIssueDetail::create([
            'id_lgs_pengeluaran' => $explicitIssue->id,
            'id_lgs_log_stok' => $validStock->id,
            'jumlah' => 5,
            'status' => 1,
        ]);

        // 2. Pengeluaran historis (`flag = NULL`, `pembeli = NULL`)
        $legacyNullFlagIssue = GoodsIssue::create([
            'tanggal' => '2021-07-02',
            'id_pegawai' => $employee->id,
            'keperluan' => 'Baksos historis',
            'status' => 1,
            'pembeli' => null,
            'flag' => null,
        ]);
        GoodsIssueDetail::create([
            'id_lgs_pengeluaran' => $legacyNullFlagIssue->id,
            'id_lgs_log_stok' => $otherWarehouseStock->id,
            'jumlah' => 2.5,
            'status' => 1,
        ]);

        // 3. Penjualan Bebas (`flag = 'apotek_bebas'`) -> HARUS terisolasi!
        $posSale = GoodsIssue::create([
            'tanggal' => '2026-12-05',
            'id_pegawai' => $employee->id,
            'keperluan' => null,
            'status' => 1,
            'pembeli' => 'Pasien Bebas',
            'flag' => GoodsIssue::FLAG_POS_SALE,
        ]);
        GoodsIssueDetail::create([
            'id_lgs_pengeluaran' => $posSale->id,
            'id_lgs_log_stok' => $validStock->id,
            'jumlah' => 3,
            'status' => 1,
        ]);

        return compact(
            'mainWarehouse',
            'rajalWarehouse',
            'employee',
            'validStock',
            'expiredStock',
            'otherWarehouseStock',
            'explicitIssue',
            'legacyNullFlagIssue',
            'posSale',
        );
    });
}

it('mengatur izin daftar, detail, ekspor Pengeluaran Barang dan lookup pendukung tanpa memperluas CRUD Master Data', function () {
    $user = User::factory()->create();
    $fixtures = seedGoodsIssueFixtures($user);
    $issueId = $fixtures['explicitIssue']->id;

    // Tamu -> 401
    $this->getJson(route('v1.logistics.goods-issues.index'))->assertUnauthorized();
    $this->getJson(route('v1.logistics.goods-issues.summary'))->assertUnauthorized();
    $this->getJson(route('v1.logistics.goods-issues.show', $issueId))->assertUnauthorized();
    $this->getJson(route('v1.logistics.goods-issues.export'))->assertUnauthorized();

    // Grup lain tanpa izin Pengeluaran Barang -> 403
    Auth::signIn(User::factory()->create(), menus: [StockMutation::MENU_LINK]);
    $this->getJson(route('v1.logistics.goods-issues.index'))->assertForbidden();
    $this->getJson(route('v1.logistics.goods-issues.summary'))->assertForbidden();
    $this->getJson(route('v1.logistics.goods-issues.show', $issueId))->assertForbidden();
    $this->getJson(route('v1.logistics.goods-issues.export'))->assertForbidden();

    // Pemilik menu Pengeluaran Barang bisa membaca list, summary, detail, export, dan lookup pegawai/gudang/stok
    Auth::signIn($user, menus: [GoodsIssue::MENU_LINK]);
    $this->getJson(route('v1.logistics.goods-issues.index'))->assertOk();
    $this->getJson(route('v1.logistics.goods-issues.summary'))->assertOk();
    $this->getJson(route('v1.logistics.goods-issues.show', $issueId))->assertOk();
    $this->getJson(route('v1.logistics.goods-issues.export'))->assertOk();
    $this->getJson(route('v1.lookups.warehouses'))->assertOk()->assertJsonCount(2, 'data');
    $this->getJson(route('v1.lookups.employees'))->assertOk()->assertJsonCount(1, 'data');
    $this->getJson(route('v1.logistics.warehouse-stocks', [
        'warehouse_id' => $fixtures['mainWarehouse']->id,
        'issue_date' => '2026-12-09',
    ]))->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $fixtures['validStock']->id);

    // Akses lookup tidak memberi izin CRUD Master Data Gudang/Pegawai maupun Mutasi
    $this->getJson(route('v1.master-data.warehouses.index'))->assertForbidden();
    $this->getJson(route('v1.master-data.employees.index'))->assertForbidden();
    $this->getJson(route('v1.logistics.mutations.index'))->assertForbidden();
});

it('mengisolasi apotek_bebas, menyertakan flag NULL pengeluaran historis, memverifikasi kepemilikan item, ringkasan, dan bebas N+1', function () {
    $user = User::factory()->create();
    $fixtures = seedGoodsIssueFixtures($user);
    Auth::signIn($user, menus: [GoodsIssue::MENU_LINK]);

    // Hanya explicitIssue (pengeluaran) & legacyNullFlagIssue (flag=NULL, pembeli=NULL) yang muncul; apotek_bebas terisolasi
    $listRes = $this->getJson(route('v1.logistics.goods-issues.index'));
    $listRes->assertOk()
        ->assertJsonPath('meta.total', 2)
        ->assertJsonPath('data.0.id', $fixtures['explicitIssue']->id)
        ->assertJsonPath('data.1.id', $fixtures['legacyNullFlagIssue']->id);

    // Filter warehouse_id & issue_date konsisten antara list dan summary
    $filteredSummary = $this->getJson(route('v1.logistics.goods-issues.summary', [
        'warehouse_id' => $fixtures['mainWarehouse']->id,
    ]));
    $filteredSummary->assertOk()
        ->assertJsonPath('data.total_documents', 1)
        ->assertJsonPath('data.total_item_out', 5)
        ->assertJsonPath('data.estimated_value', 6000)
        ->assertJsonPath('data.damaged_goods_count', 1);

    // Detail hanya memuat item milik header tersebut
    $detailRes = $this->getJson(route('v1.logistics.goods-issues.show', $fixtures['explicitIssue']->id));
    $detailRes->assertOk()
        ->assertJsonCount(1, 'data.items')
        ->assertJsonPath('data.items.0.goods_issue_id', $fixtures['explicitIssue']->id)
        ->assertJsonPath('data.items.0.warehouse_stock_id', $fixtures['validStock']->id);

    // Akses silang ke record apotek_bebas melalui endpoint pengeluaran barang ditolak 404
    $this->getJson(route('v1.logistics.goods-issues.show', $fixtures['posSale']->id))->assertNotFound();

    // Validasi parameter filter invalid -> 422
    $this->getJson(route('v1.logistics.goods-issues.index', ['per_page' => 500]))->assertUnprocessable();
    $this->getJson(route('v1.logistics.goods-issues.index', ['warehouse_id' => 999999]))->assertUnprocessable();
    $this->getJson(route('v1.logistics.warehouse-stocks', [
        'warehouse_id' => $fixtures['mainWarehouse']->id,
        'issue_date' => 'bukan-tanggal',
    ]))->assertUnprocessable();

    // Uji bebas N+1
    DB::flushQueryLog();
    DB::enableQueryLog();
    $this->getJson(route('v1.logistics.goods-issues.index'))->assertOk();
    $queries = count(DB::getQueryLog());
    DB::disableQueryLog();
    expect($queries)->toBeLessThanOrEqual(15);
});

it('mengekspor CSV Pengeluaran Barang dengan cakupan filter konsisten dan sanitasi formula spreadsheet', function () {
    $user = User::factory()->create();
    $fixtures = seedGoodsIssueFixtures($user);
    Auth::signIn($user, menus: [GoodsIssue::MENU_LINK]);

    $response = $this->get(route('v1.logistics.goods-issues.export', [
        'warehouse_id' => $fixtures['mainWarehouse']->id,
    ]));

    $response->assertOk();
    $content = $response->streamedContent();
    expect($content)->toContain('No,Tanggal,Petugas,Keperluan')
        ->and($content)->toContain("'=Apt. Petugas Pengeluaran")
        ->and($content)->toContain("'+Barang Rusak Kemasan")
        ->and($content)->not->toContain('Baksos historis')
        ->and($content)->not->toContain('Pasien Bebas');
});

it('mengelola draf dan sediaan, memfinalisasi serta membatalkan pengeluaran tepat satu kali', function () {
    $user = User::factory()->create();
    $fixtures = seedGoodsIssueFixtures($user);
    $stock = $fixtures['validStock'];
    $base = '/api/v1/logistics/goods-issues';
    $payload = ['issue_date' => '2026-12-09', 'officer_id' => $fixtures['employee']->id, 'recipient_name' => 'Unit IGD', 'purpose' => 'Kebutuhan Internal'];
    $this->postJson($base, $payload)->assertUnauthorized();
    Auth::signIn(User::factory()->create(), menus: [GoodsIssue::POS_SALE_MENU_LINK]);
    $this->postJson($base, $payload)->assertForbidden();
    Auth::signIn($user, menus: [GoodsIssue::MENU_LINK]);

    $this->postJson($base, [...$payload, 'issue_date' => '2026-02-31', 'officer_id' => 999999])
        ->assertUnprocessable()->assertJsonValidationErrors(['issue_date', 'officer_id']);
    $id = $this->postJson($base, $payload)->assertCreated()->assertJsonPath('data.status', 'draft')->json('data.id');
    $url = $base.'/'.$id;
    $this->getJson($url)->assertOk()->assertJsonPath('data.purpose', 'Kebutuhan Internal');
    $this->putJson($url, [...$payload, 'purpose' => 'Distribusi Internal'])->assertOk()->assertJsonPath('data.purpose', 'Distribusi Internal');
    $this->postJson($url.'/finalize')->assertUnprocessable()->assertJsonValidationErrors('items');

    $lot = ['warehouse_stock_id' => $stock->id, 'quantity' => 4];
    $this->postJson($url.'/items', [...$lot, 'quantity' => 0.5])->assertUnprocessable()->assertJsonValidationErrors('quantity');
    $this->postJson($url.'/items', [...$lot, 'warehouse_id' => $fixtures['rajalWarehouse']->id])
        ->assertUnprocessable()->assertJsonValidationErrors('warehouse_stock_id');
    $this->postJson($url.'/items', [...$lot, 'warehouse_stock_id' => $fixtures['expiredStock']->id])
        ->assertUnprocessable()->assertJsonValidationErrors('warehouse_stock_id');
    $item = $this->postJson($url.'/items', $lot)->assertCreated()->json('data.id');
    $this->postJson($url.'/items', $lot)->assertUnprocessable()->assertJsonValidationErrors('warehouse_stock_id');
    $this->putJson($url.'/items/'.$item, ['quantity' => 7])->assertOk()->assertJsonPath('data.quantity', 7);
    expect($stock->fresh()->qty)->toBe(40);

    $this->getJson($base.'/summary')->assertOk()->assertJsonPath('data.total_item_out', 7.5);
    $this->postJson($url.'/finalize')->assertOk()->assertJsonPath('data.status', 'completed')->assertJsonPath('data.completed_by', $user->id);
    $this->postJson($url.'/finalize')->assertOk();
    expect($stock->fresh()->qty)->toBe(33);
    $this->getJson($base.'/summary')->assertOk()->assertJsonPath('data.total_item_out', 14.5);
    $this->deleteJson($url)->assertConflict();
    $this->postJson($url.'/cancel', [])->assertUnprocessable()->assertJsonValidationErrors('reason');
    $this->postJson($url.'/cancel', ['reason' => 'Dokumen ganda'])->assertOk()
        ->assertJsonPath('data.status', 'cancelled')->assertJsonPath('data.cancelled_by', $user->id);
    $this->postJson($url.'/cancel', ['reason' => 'Pengiriman ulang'])->assertOk()->assertJsonPath('data.cancel_reason', 'Dokumen ganda');
    expect($stock->fresh()->qty)->toBe(40);
    $this->getJson($base.'/summary')->assertOk()->assertJsonPath('data.total_item_out', 7.5);
});

it('menjaga saldo saat finalisasi gagal, menghapus draf, dan mengunci dokumen historis', function () {
    $user = User::factory()->create();
    $fixtures = seedGoodsIssueFixtures($user);
    $stock = $fixtures['validStock'];
    $otherStock = $fixtures['otherWarehouseStock'];
    $base = '/api/v1/logistics/goods-issues';
    Auth::signIn($user, menus: [GoodsIssue::MENU_LINK]);

    $this->postJson($base.'/'.$fixtures['explicitIssue']->id.'/finalize')->assertConflict();
    $this->postJson($base.'/'.$fixtures['legacyNullFlagIssue']->id.'/cancel', ['reason' => 'Uji'])->assertConflict();
    $this->postJson($base.'/'.$fixtures['posSale']->id.'/finalize')->assertNotFound();

    $id = $this->postJson($base, [
        'issue_date' => '2026-12-09', 'officer_id' => $fixtures['employee']->id, 'recipient_name' => 'Unit Poli', 'purpose' => 'Kebutuhan Internal',
    ])->assertCreated()->json('data.id');
    $url = $base.'/'.$id;
    $this->postJson($url.'/items', ['warehouse_stock_id' => $stock->id, 'quantity' => 2])->assertCreated();
    $secondItem = $this->postJson($url.'/items', ['warehouse_stock_id' => $otherStock->id, 'quantity' => 8])
        ->assertCreated()->json('data.id');
    $otherStock->update(['qty' => 1]);
    $this->postJson($url.'/finalize')->assertUnprocessable()->assertJsonValidationErrors('quantity');
    $this->getJson($url)->assertOk()->assertJsonPath('data.status', 'draft');
    expect($stock->fresh()->qty)->toBe(40)->and($otherStock->fresh()->qty)->toBe(1);

    $foreignItem = $fixtures['explicitIssue']->items()->firstOrFail()->id;
    $this->deleteJson($url.'/items/'.$foreignItem)->assertNotFound();
    $this->deleteJson($url.'/items/'.$secondItem)->assertNoContent();
    $this->deleteJson($url)->assertNoContent();
    $this->getJson($url)->assertNotFound();
    expect($stock->fresh()->qty)->toBe(40)->and($otherStock->fresh()->qty)->toBe(1);
});

it('menyamakan perhitungan nilai daftar, detail, ringkasan, dan CSV ketika harga stok 0 memakai fallback harga master obat', function () {
    $user = User::factory()->create();
    $fixtures = seedGoodsIssueFixtures($user);
    Auth::signIn($user, menus: [GoodsIssue::MENU_LINK]);

    Editor::actAs($user->id, static function () use ($fixtures): void {
        $medicine = $fixtures['validStock']->fakturDetail->medicine;
        $medicine->harga_jual = 2000;
        $medicine->save();

        $fixtures['validStock']->harga_jual = 0;
        $fixtures['validStock']->save();
    });

    // explicitIssue has 5 units of validStock -> 5 * 2000 = 10000 across ALL endpoints
    $list = $this->getJson(route('v1.logistics.goods-issues.index', [
        'warehouse_id' => $fixtures['mainWarehouse']->id,
    ]))->assertOk();
    expect((float) $list->json('data.0.total_value'))->toBe(10000.0)
        ->and($list->json('data.0.price_is_estimated'))->toBeTrue();

    $detail = $this->getJson(route('v1.logistics.goods-issues.show', $fixtures['explicitIssue']->id))->assertOk();
    expect((float) $detail->json('data.total_value'))->toBe(10000.0)
        ->and($detail->json('data.price_is_estimated'))->toBeTrue()
        ->and($detail->json('data.items.0.price_is_estimated'))->toBeTrue()
        ->and((float) $detail->json('data.items.0.unit_price'))->toBe(2000.0)
        ->and((float) $detail->json('data.items.0.subtotal'))->toBe(10000.0);

    $summary = $this->getJson(route('v1.logistics.goods-issues.summary', [
        'warehouse_id' => $fixtures['mainWarehouse']->id,
    ]))->assertOk();
    expect((float) $summary->json('data.estimated_value'))->toBe(10000.0)
        ->and($summary->json('data.price_is_estimated'))->toBeTrue();

    $csv = $this->get(route('v1.logistics.goods-issues.export', [
        'warehouse_id' => $fixtures['mainWarehouse']->id,
    ]))->assertOk()->streamedContent();
    expect($csv)->toContain(',5,10000');

    // Harga stok negatif (-100) harus jatuh ke harga master (5000) baik di detail maupun summary/CSV -> 5 * 5000 = 25000
    Editor::actAs($user->id, static function () use ($fixtures): void {
        $medicine = $fixtures['validStock']->fakturDetail->medicine;
        $medicine->harga_jual = 5000;
        $medicine->save();

        $fixtures['validStock']->harga_jual = -100;
        $fixtures['validStock']->save();
    });

    $negDetail = $this->getJson(route('v1.logistics.goods-issues.show', $fixtures['explicitIssue']->id))->assertOk();
    $negSummary = $this->getJson(route('v1.logistics.goods-issues.summary', [
        'warehouse_id' => $fixtures['mainWarehouse']->id,
    ]))->assertOk();
    $negCsv = $this->get(route('v1.logistics.goods-issues.export', [
        'warehouse_id' => $fixtures['mainWarehouse']->id,
    ]))->assertOk()->streamedContent();

    expect((float) $negDetail->json('data.total_value'))->toBe(25000.0)
        ->and((float) $negSummary->json('data.estimated_value'))->toBe(25000.0)
        ->and($negCsv)->toContain(',5,25000');

    // Pembulatan half-up 4.125 (0.125 * 33) harus konsisten 4.13 di detail dan summary
    Editor::actAs($user->id, static function () use ($fixtures): void {
        $fixtures['validStock']->harga_jual = 33;
        $fixtures['validStock']->save();

        GoodsIssueDetail::query()
            ->where('id_lgs_pengeluaran', $fixtures['explicitIssue']->id)
            ->update(['jumlah' => 0.125]);
    });

    $roundDetail = $this->getJson(route('v1.logistics.goods-issues.show', $fixtures['explicitIssue']->id))->assertOk();
    $roundSummary = $this->getJson(route('v1.logistics.goods-issues.summary', [
        'warehouse_id' => $fixtures['mainWarehouse']->id,
    ]))->assertOk();

    expect((float) $roundDetail->json('data.total_value'))->toBe(4.13)
        ->and((float) $roundSummary->json('data.estimated_value'))->toBe(4.13);

    // Presisi historis 2.1249996 x 1 harus konsisten 2.12 di detail dan summary
    Editor::actAs($user->id, static function () use ($fixtures): void {
        $fixtures['validStock']->harga_jual = 2.1249996;
        $fixtures['validStock']->save();

        GoodsIssueDetail::query()
            ->where('id_lgs_pengeluaran', $fixtures['explicitIssue']->id)
            ->update(['jumlah' => 1]);
    });

    $subHalfDetail = $this->getJson(route('v1.logistics.goods-issues.show', $fixtures['explicitIssue']->id))->assertOk();
    $subHalfSummary = $this->getJson(route('v1.logistics.goods-issues.summary', [
        'warehouse_id' => $fixtures['mainWarehouse']->id,
    ]))->assertOk();

    expect((float) $subHalfDetail->json('data.total_value'))->toBe(2.12)
        ->and((float) $subHalfSummary->json('data.estimated_value'))->toBe(2.12);

    // Baris historis dengan referensi lgs_log_stok yang hilang tetap dihitung pada total kuantitas (1.5 + 7 = 8.5) dengan nilai 0
    Editor::actAs($user->id, static function () use ($fixtures): void {
        $fixtures['validStock']->harga_jual = 1000;
        $fixtures['validStock']->save();

        GoodsIssueDetail::query()
            ->where('id_lgs_pengeluaran', $fixtures['explicitIssue']->id)
            ->update(['jumlah' => 1.5]);

        GoodsIssueDetail::create([
            'id_lgs_pengeluaran' => $fixtures['explicitIssue']->id,
            'id_lgs_log_stok' => 99999999,
            'jumlah' => 7,
            'status' => 1,
        ]);
    });

    $orphanDetail = $this->getJson(route('v1.logistics.goods-issues.show', $fixtures['explicitIssue']->id))->assertOk();
    $orphanSummary = $this->getJson(route('v1.logistics.goods-issues.summary', [
        'warehouse_id' => $fixtures['mainWarehouse']->id,
    ]))->assertOk();

    expect((float) $orphanDetail->json('data.total_quantity'))->toBe(8.5)
        ->and((float) $orphanSummary->json('data.total_item_out'))->toBe(8.5)
        ->and((float) $orphanDetail->json('data.total_value'))->toBe(1500.0)
        ->and((float) $orphanSummary->json('data.estimated_value'))->toBe(1500.0);
});

it('mencatat penerima terpisah dari petugas dan mengunci harga pengeluaran saat finalisasi agar bukti cetak aktif', function () {
    $user = User::factory()->create();
    $fixtures = seedGoodsIssueFixtures($user);
    Auth::signIn($user, menus: [GoodsIssue::MENU_LINK]);

    $id = $this->postJson(route('v1.logistics.goods-issues.store'), [
        'issue_date' => '2026-12-09',
        'officer_id' => $fixtures['employee']->id,
        'recipient_name' => 'Unit IGD / Ns. Sinta',
        'purpose' => 'Buffer Ruangan IGD',
    ])->assertCreated()
        ->assertJsonPath('data.recipient_name', 'Unit IGD / Ns. Sinta')
        ->assertJsonPath('data.officer_id', $fixtures['employee']->id)
        ->json('data.id');

    $issue = GoodsIssue::findOrFail($id);
    expect($issue->pembeli)->toBeNull()
        ->and($issue->isPengeluaran())->toBeTrue();

    $this->postJson(route('v1.logistics.goods-issues.items.store', $id), [
        'warehouse_stock_id' => $fixtures['validStock']->id,
        'quantity' => 3,
    ])->assertCreated()->assertJsonPath('data.price_is_estimated', false);

    $finalized = $this->postJson(route('v1.logistics.goods-issues.finalize', $id))
        ->assertOk()
        ->assertJsonPath('data.status', 'completed')
        ->assertJsonPath('data.price_is_estimated', false)
        ->assertJsonPath('data.price_source', 'recorded')
        ->assertJsonPath('data.recipient_name', 'Unit IGD / Ns. Sinta')
        ->assertJsonPath('data.total_value', 3600);

    // Ubah harga jual stok setelah finalisasi: nilai pengeluaran yang tercatat tidak ikut berubah
    Editor::actAs($user->id, static fn () => $fixtures['validStock']->update(['harga_jual' => 9900]));
    $this->getJson(route('v1.logistics.goods-issues.show', $id))
        ->assertOk()
        ->assertJsonPath('data.price_is_estimated', false)
        ->assertJsonPath('data.total_value', 3600);

    $csv = $this->get(route('v1.logistics.goods-issues.export', [
        'purpose' => 'Buffer Ruangan IGD',
    ]))->assertOk()->streamedContent();
    expect($csv)->toContain('Penerima')
        ->and($csv)->toContain('Unit IGD / Ns. Sinta')
        ->and($csv)->toContain(',3,3600,');
});

it('menolak pembuatan dan finalisasi pengeluaran barang ketika penerima kosong termasuk draf lama', function () {
    $user = User::factory()->create();
    $fixtures = seedGoodsIssueFixtures($user);
    Auth::signIn($user, menus: [GoodsIssue::MENU_LINK]);

    // 1. Pembuatan melalui API tanpa penerima wajib ditolak 422
    $this->postJson(route('v1.logistics.goods-issues.store'), [
        'issue_date' => '2026-12-09',
        'officer_id' => $fixtures['employee']->id,
        'purpose' => 'Kebutuhan Internal',
    ])->assertUnprocessable()->assertJsonValidationErrors(['recipient_name']);

    // 2. Draf lama tanpa penerima di DB tetap tidak boleh difinalisasi dan stok tidak berkurang
    $legacyDraft = Editor::actAs($user->id, static function () use ($fixtures): GoodsIssue {
        $issue = GoodsIssue::create([
            'tanggal' => '2026-12-09',
            'id_pegawai' => $fixtures['employee']->id,
            'keperluan' => 'Draf lama tanpa penerima',
            'flag' => GoodsIssue::FLAG_PENGELUARAN,
            'status' => 1,
        ]);
        $issue->goodsIssueState()->create([
            'status' => 'draft',
            'recipient_name' => null,
            'recipient_employee_id' => null,
        ]);
        $issue->items()->create([
            'id_lgs_log_stok' => $fixtures['validStock']->id,
            'jumlah' => 4,
            'status' => 1,
        ]);

        return $issue;
    });

    $this->postJson(route('v1.logistics.goods-issues.finalize', $legacyDraft->id))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['recipient_name']);

    expect($fixtures['validStock']->fresh()->qty)->toBe(40)
        ->and($legacyDraft->goodsIssueState()->firstOrFail()->status)->toBe('draft');
});
