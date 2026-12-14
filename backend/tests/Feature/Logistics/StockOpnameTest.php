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

it('mencegah perubahan saldo langsung tanpa catatan opname', function () {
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

it('membuat, menampilkan, mengedit dan menerapkan opname dengan audit dan versi yang konsisten', function () {
    $user = User::factory()->create();
    $fixtures = seedOpnameFixtures($user);
    $stock = $fixtures['stockSharedB'];
    $base = '/api/v1/logistics/stock-opnames/counts';
    $payload = ['stock_id' => $stock->id, 'system_quantity' => 15, 'counted_quantity' => 12, 'notes' => 'Hasil hitung fisik'];

    $this->getJson($base)->assertUnauthorized();
    $this->postJson($base, $payload)->assertUnauthorized();
    $otherUser = User::factory()->create();
    Auth::signIn($otherUser, menus: [StockMutation::MENU_LINK]);
    $this->postJson($base, $payload)->assertForbidden();

    Auth::signIn($user, menus: [StockLog::OPNAME_MENU_LINK]);
    $id = $this->postJson($base, $payload)->assertCreated()
        ->assertJsonPath('data.status', 'draft')->assertJsonPath('data.version', 1)
        ->assertJsonPath('data.difference', -3)->json('data.id');
    $url = $base.'/'.$id;

    Auth::signIn($otherUser, menus: [StockMutation::MENU_LINK]);
    $this->postJson($url.'/apply', ['version' => 1])->assertForbidden();
    $this->deleteJson($url)->assertForbidden();
    Auth::signIn($user, menus: [StockLog::OPNAME_MENU_LINK]);

    $this->postJson($base, $payload)->assertConflict();
    $this->getJson($base.'?search='.urlencode($fixtures['detailB']->batch))->assertOk()->assertJsonPath('meta.total', 1);
    $this->getJson($url)->assertOk()->assertJsonPath('data.editor_id', $user->id);
    $this->putJson($url, [...$payload, 'counted_quantity' => 0, 'version' => 1])
        ->assertOk()->assertJsonPath('data.counted_quantity', 0)->assertJsonPath('data.version', 2);
    expect($stock->fresh()->qty)->toBe(15);

    $this->postJson($url.'/apply', ['version' => 1])->assertConflict();
    $this->postJson($url.'/apply', ['version' => 2])->assertOk()->assertJsonPath('data.status', 'applied');
    $this->postJson($url.'/apply', ['version' => 2])->assertOk();
    $this->putJson($url, [...$payload, 'version' => 3])->assertConflict();
    $this->deleteJson($url)->assertConflict();
    expect($stock->fresh()->qty)->toBe(0)
        ->and($stock->fresh()->id_user)->toBe($user->id)
        ->and($stock->fresh()->harga_jual)->toBe(2600.0)
        ->and($fixtures['detailB']->fresh()->ed)->toBe('2026-01-01');
});

it('menolak data atau saldo kedaluwarsa dan mengizinkan penghapusan draf tanpa mengubah stok', function () {
    $user = User::factory()->create();
    $fixtures = seedOpnameFixtures($user);
    $stock = $fixtures['stockSharedB'];
    $base = '/api/v1/logistics/stock-opnames/counts';
    Auth::signIn($user, menus: [StockLog::OPNAME_MENU_LINK]);
    $payload = ['stock_id' => $stock->id, 'system_quantity' => 15, 'counted_quantity' => 10, 'notes' => 'Hitung ulang'];

    $this->postJson($base, [...$payload, 'counted_quantity' => 0.5, 'notes' => ''])
        ->assertUnprocessable()->assertJsonValidationErrors(['counted_quantity', 'notes']);
    $this->postJson($base, [...$payload, 'stock_id' => 999999])
        ->assertUnprocessable()->assertJsonValidationErrors('stock_id');
    $this->postJson($base, [...$payload, 'system_quantity' => 999])->assertConflict();

    $id = $this->postJson($base, $payload)->assertCreated()->json('data.id');
    $url = $base.'/'.$id;
    $stock->update(['qty' => 14]);
    $this->postJson($url.'/apply', ['version' => 1])->assertConflict();
    $this->getJson($url)->assertOk()->assertJsonPath('data.current_quantity', 14)->assertJsonPath('data.status', 'draft');
    $this->putJson($url, [...$payload, 'system_quantity' => 14, 'version' => 1])
        ->assertOk()->assertJsonPath('data.system_quantity', 14)->assertJsonPath('data.version', 2);
    $this->deleteJson($url)->assertNoContent();
    $this->getJson($url)->assertNotFound();
    $this->getJson($base)->assertOk()->assertJsonPath('meta.total', 0);
    $this->postJson($base, [...$payload, 'system_quantity' => 14])->assertCreated();
    expect($stock->fresh()->qty)->toBe(14);
});

it('memisahkan identitas pencatat dan penerap ketika pengguna kedua menerapkan opname', function () {
    $recorder = User::factory()->create(['nama' => 'Petugas Pencatat']);
    $applier = User::factory()->create(['nama' => 'Kepala Gudang']);
    $fixtures = seedOpnameFixtures($recorder);
    $stock = $fixtures['stockSharedB'];
    $base = '/api/v1/logistics/stock-opnames/counts';

    Auth::signIn($recorder, menus: [StockLog::OPNAME_MENU_LINK]);
    $id = $this->postJson($base, [
        'stock_id' => $stock->id,
        'system_quantity' => 15,
        'counted_quantity' => 11,
        'notes' => 'Hitung fisik shift pagi',
    ])->assertCreated()
        ->assertJsonPath('data.recorder_id', $recorder->id)
        ->assertJsonPath('data.recorder_name', 'Petugas Pencatat')
        ->assertJsonPath('data.applied_by_id', null)
        ->json('data.id');

    Auth::signIn($applier, menus: [StockLog::OPNAME_MENU_LINK]);
    $this->postJson($base.'/'.$id.'/apply', ['version' => 1])
        ->assertOk()
        ->assertJsonPath('data.status', 'applied')
        ->assertJsonPath('data.recorder_id', $recorder->id)
        ->assertJsonPath('data.recorder_name', 'Petugas Pencatat')
        ->assertJsonPath('data.applied_by_id', $applier->id)
        ->assertJsonPath('data.applied_by_name', 'Kepala Gudang');

    $this->getJson($base.'/'.$id)
        ->assertOk()
        ->assertJsonPath('data.recorder_id', $recorder->id)
        ->assertJsonPath('data.applied_by_id', $applier->id);

    // Simulasi data historis pra-migrasi: catatan lama dibuat user 101 lalu diterapkan user 102 (id_user terisi 102)
    $legacyAppliedId = DB::table('lgs_stock_opname_counts')->insertGetId([
        'id_lgs_log_stok' => $stock->id,
        'system_quantity' => 11,
        'counted_quantity' => 10,
        'notes' => 'Opname historis diterapkan',
        'version' => 1,
        'id_user' => $applier->id,
        'created_by' => null,
        'applied_by' => null,
        'applied_at' => now(),
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    $legacyDraftId = DB::table('lgs_stock_opname_counts')->insertGetId([
        'id_lgs_log_stok' => $stock->id,
        'system_quantity' => 11,
        'counted_quantity' => 11,
        'notes' => 'Draf historis belum diedit',
        'version' => 1,
        'id_user' => $recorder->id,
        'created_by' => null,
        'applied_by' => null,
        'applied_at' => null,
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    $legacyEditedDraftId = DB::table('lgs_stock_opname_counts')->insertGetId([
        'id_lgs_log_stok' => $stock->id,
        'system_quantity' => 11,
        'counted_quantity' => 9,
        'notes' => 'Draf historis pernah diedit',
        'version' => 2,
        'id_user' => $applier->id,
        'created_by' => null,
        'applied_by' => null,
        'applied_at' => null,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $thirdUser = User::factory()->create(['nama' => 'Penerap Ketiga']);

    // Catatan baru yang dibuat & diterapkan oleh petugas yang sama (recorder_verified = true) HARUS tetap mempertahankan pencatat
    Auth::signIn($recorder, menus: [StockLog::OPNAME_MENU_LINK]);
    $sameUserCountId = $this->postJson($base, [
        'stock_id' => $fixtures['stockActive']->id,
        'system_quantity' => 50,
        'counted_quantity' => 48,
        'notes' => 'Hitung dan terapkan satu petugas',
    ])->assertCreated()->json('data.id');
    $this->postJson($base.'/'.$sameUserCountId.'/apply', ['version' => 1])
        ->assertOk()
        ->assertJsonPath('data.recorder_id', $recorder->id)
        ->assertJsonPath('data.applied_by_id', $recorder->id);

    // Simulasi upgrade dari database d332cdd: catatan lama dibuat 101, salah diatribusikan ke 102 oleh migrasi d332cdd, lalu diterapkan 103
    $d332AppliedId = DB::table('lgs_stock_opname_counts')->insertGetId([
        'id_lgs_log_stok' => $stock->id,
        'system_quantity' => 11,
        'counted_quantity' => 10,
        'notes' => 'Upgrade dari d332cdd berantai',
        'version' => 3,
        'id_user' => $thirdUser->id,
        'created_by' => $applier->id,
        'recorder_verified' => false,
        'applied_by' => $thirdUser->id,
        'applied_at' => now(),
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    $d332EditedDraftId = DB::table('lgs_stock_opname_counts')->insertGetId([
        'id_lgs_log_stok' => $stock->id,
        'system_quantity' => 11,
        'counted_quantity' => 8,
        'notes' => 'Upgrade dari d332cdd draf diedit',
        'version' => 2,
        'id_user' => $applier->id,
        'created_by' => $applier->id,
        'recorder_verified' => false,
        'applied_by' => null,
        'applied_at' => null,
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    $c6fded0TwoUserId = DB::table('lgs_stock_opname_counts')->insertGetId([
        'id_lgs_log_stok' => $stock->id,
        'system_quantity' => 11,
        'counted_quantity' => 9,
        'notes' => 'Upgrade dari c6fded0 dua petugas',
        'version' => 2,
        'id_user' => $applier->id,
        'created_by' => $recorder->id,
        'recorder_verified' => false,
        'applied_by' => $applier->id,
        'applied_at' => now(),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $migration0003 = require database_path('migrations/2026_12_14_000003_add_recorder_and_applier_to_stock_opname_counts.php');
    $migration0003->up();

    $migration0005 = require database_path('migrations/2026_12_14_000005_fix_legacy_stock_opname_recorder_attribution.php');
    $migration0005->up();

    $migration0006 = require database_path('migrations/2026_12_14_000006_add_recorder_verified_to_stock_opname_counts.php');
    $migration0006->up();

    // Historical created_by values stay preserved in DB for tracing even when recorder_verified is false.
    $this->assertDatabaseHas('lgs_stock_opname_counts', [
        'id' => $d332AppliedId,
        'created_by' => $applier->id,
        'recorder_verified' => 0,
    ]);
    $this->assertDatabaseHas('lgs_stock_opname_counts', [
        'id' => $d332EditedDraftId,
        'created_by' => $applier->id,
        'recorder_verified' => 0,
    ]);
    $this->assertDatabaseHas('lgs_stock_opname_counts', [
        'id' => $c6fded0TwoUserId,
        'created_by' => $recorder->id,
        'applied_by' => $applier->id,
        'recorder_verified' => 0,
    ]);

    $this->getJson($base.'/'.$legacyAppliedId)
        ->assertOk()
        ->assertJsonPath('data.recorder_id', null)
        ->assertJsonPath('data.recorder_name', 'Tidak diketahui')
        ->assertJsonPath('data.applied_by_id', $applier->id)
        ->assertJsonPath('data.applied_by_name', 'Kepala Gudang');

    $this->getJson($base.'/'.$legacyDraftId)
        ->assertOk()
        ->assertJsonPath('data.recorder_id', $recorder->id)
        ->assertJsonPath('data.recorder_name', 'Petugas Pencatat')
        ->assertJsonPath('data.applied_by_id', null);

    $this->getJson($base.'/'.$legacyEditedDraftId)
        ->assertOk()
        ->assertJsonPath('data.recorder_id', null)
        ->assertJsonPath('data.recorder_name', 'Tidak diketahui');

    $this->getJson($base.'/'.$d332AppliedId)
        ->assertOk()
        ->assertJsonPath('data.recorder_id', null)
        ->assertJsonPath('data.recorder_name', 'Tidak diketahui')
        ->assertJsonPath('data.applied_by_id', $thirdUser->id);

    $this->getJson($base.'/'.$d332EditedDraftId)
        ->assertOk()
        ->assertJsonPath('data.recorder_id', null)
        ->assertJsonPath('data.recorder_name', 'Tidak diketahui');

    $this->getJson($base.'/'.$c6fded0TwoUserId)
        ->assertOk()
        ->assertJsonPath('data.recorder_id', null)
        ->assertJsonPath('data.recorder_name', 'Tidak diketahui')
        ->assertJsonPath('data.applied_by_id', $applier->id);

    // Catatan satu petugas & dua pengguna dengan penanda terverifikasi tetap dipertahankan setelah migrasi lanjutan
    $this->getJson($base.'/'.$sameUserCountId)
        ->assertOk()
        ->assertJsonPath('data.recorder_id', $recorder->id)
        ->assertJsonPath('data.recorder_name', 'Petugas Pencatat')
        ->assertJsonPath('data.applied_by_id', $recorder->id);

    $this->getJson($base.'/'.$id)
        ->assertOk()
        ->assertJsonPath('data.recorder_id', $recorder->id)
        ->assertJsonPath('data.recorder_name', 'Petugas Pencatat')
        ->assertJsonPath('data.applied_by_id', $applier->id);
});
