<?php

use App\Actions\Pharmacy\DispensePharmacyOrder;
use App\Enums\ActiveFlag;
use App\Enums\GuarantorType;
use App\Enums\PolyclinicServiceType;
use App\Exceptions\ConcurrencyConflictException;
use App\Models\Admission\Admission;
use App\Models\Admission\Visit;
use App\Models\Examination\PrescriptionOrder;
use App\Models\Examination\PrescriptionOrderItem;
use App\Models\Logistics\Invoice;
use App\Models\Logistics\InvoiceDetail;
use App\Models\Logistics\StockLog;
use App\Models\MasterData\Doctor;
use App\Models\MasterData\Employee;
use App\Models\MasterData\Guarantor;
use App\Models\MasterData\MasterPersonIndex;
use App\Models\MasterData\Medicine;
use App\Models\MasterData\MedicineCategory;
use App\Models\MasterData\MedicineUnit;
use App\Models\MasterData\Polyclinic;
use App\Models\MasterData\Position;
use App\Models\MasterData\Specialization;
use App\Models\MasterData\Supplier;
use App\Models\MasterData\Warehouse;
use App\Models\Pharmacy\PharmacyExaminationState;
use App\Models\Registration\Patient;
use App\Models\User;
use App\Support\Editor;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

it('mengunci baris trx_resep antar koneksi MySQL terpisah sehingga hanya satu penyerahan tercatat', function () {
    if (DB::connection()->getDriverName() !== 'mysql') {
        $this->markTestSkipped('Pengujian kunci transaksi dua koneksi khusus dijalankan pada MySQL uji (big_simrs_test).');
    }

    Editor::actAs(1);
    $created = [];
    $suffix = Str::lower(Str::random(6));

    // Pastikan tidak ada transaksi luar yang menggantung agar koneksi peer dapat membaca commit nyata.
    while (DB::transactionLevel() > 0) {
        DB::rollBack();
    }

    try {
        $guarantor = Guarantor::create([
            'jenis_asuransi' => 'Umum Lock Test '.$suffix,
            'pemerintah' => false,
            'type' => GuarantorType::Umum,
            'id_inacbg' => '',
            'kode' => 'UM'.$suffix,
            'status' => 1,
        ]);
        $created['guarantor'] = $guarantor->id;

        $poly = Polyclinic::create([
            'kode' => 'PL-'.$suffix,
            'nama' => 'Poli Lock Test '.$suffix,
            'jenis' => PolyclinicServiceType::RawatJalan,
            'tampil' => true,
            'status' => ActiveFlag::Active,
        ]);
        $created['poly'] = $poly->id;

        $spec = Specialization::create([
            'kode' => 'SP-'.$suffix,
            'nama_spesialisasi' => 'Umum '.$suffix,
            'status' => ActiveFlag::Active,
        ]);
        $created['spec'] = $spec->id;

        $posApt = Position::create([
            'kode' => 'APT-'.$suffix,
            'jabatan' => 'Apoteker',
            'deskripsi' => 'Apoteker',
            'status' => ActiveFlag::Active,
        ]);
        $posAa = Position::create([
            'kode' => 'AA-'.$suffix,
            'jabatan' => 'Asisten Apoteker',
            'deskripsi' => 'AA',
            'status' => ActiveFlag::Active,
        ]);
        $created['positions'] = [$posApt->id, $posAa->id];

        $mpiDoc = MasterPersonIndex::create(['nama' => 'dr. Lock '.$suffix, 'no_hp' => '08100', 'status' => ActiveFlag::Active]);
        $mpiApt = MasterPersonIndex::create(['nama' => 'apt. Lock Satu '.$suffix, 'no_hp' => '08101', 'status' => ActiveFlag::Active]);
        $mpiAa = MasterPersonIndex::create(['nama' => 'AA Lock Dua '.$suffix, 'no_hp' => '08102', 'status' => ActiveFlag::Active]);
        $mpiPat = MasterPersonIndex::create(['nama' => 'Pasien Lock '.$suffix, 'no_hp' => '08103', 'status' => ActiveFlag::Active]);
        $created['mpis'] = [$mpiDoc->id, $mpiApt->id, $mpiAa->id, $mpiPat->id];

        $doctor = Doctor::create(['id_mpi' => $mpiDoc->id, 'id_spesialisasi' => $spec->id, 'no_str' => 'ST-'.$suffix, 'status' => ActiveFlag::Active]);
        $empApt = Employee::create(['id_mpi' => $mpiApt->id, 'nip' => 'AP-'.$suffix, 'id_jabatan' => $posApt->id, 'status' => ActiveFlag::Active]);
        $empAa = Employee::create(['id_mpi' => $mpiAa->id, 'nip' => 'AA-'.$suffix, 'id_jabatan' => $posAa->id, 'status' => ActiveFlag::Active]);
        $created['doctor'] = $doctor->id;
        $created['employees'] = [$empApt->id, $empAa->id];

        $userA = User::factory()->create(['id_pegawai' => $empApt->id]);
        $userB = User::factory()->create(['id_pegawai' => $empAa->id]);
        $created['users'] = [$userA->id, $userB->id];

        $medCat = MedicineCategory::create(['nama' => 'Tab '.$suffix, 'deskripsi' => 'Tab', 'status' => '1']);
        $medUnit = MedicineUnit::create(['nama' => 'Tab '.$suffix, 'deskripsi' => 'Tab', 'status' => '1']);
        $med = Medicine::forceCreate([
            'kode' => 'OB-'.$suffix,
            'nama' => 'Obat Lock '.$suffix,
            'id_kategori_obat' => $medCat->id,
            'id_satuan_obat' => $medUnit->id,
            'harga_jual' => 500,
            'status' => '1',
        ]);
        $sup = Supplier::create(['nama' => 'Sup '.$suffix, 'telp' => '021', 'alamat' => 'JKT', 'status' => 1]);
        $wh = Warehouse::create(['kode' => 'GD-'.$suffix, 'nama' => 'Gudang Lock', 'deskripsi' => 'GD', 'status' => ActiveFlag::Active]);
        $inv = Invoice::create([
            'nomor' => 'INV-LK-'.$suffix,
            'id_supplier' => $sup->id,
            'tanggal' => '2026-12-31',
            'jumlah' => 5000,
            'diskon' => 0,
            'ppn' => 0,
            'total' => 5000,
            'jatuh_tempo' => '2027-12-31',
            'status' => 1,
        ]);
        $invDet = InvoiceDetail::create([
            'id_lgs_faktur' => $inv->id,
            'id_obat' => $med->id,
            'qty' => 10,
            'harga_beli' => 300,
            'ed' => '2028-12-31',
            'batch' => 'B-LK',
            'status' => 1,
        ]);
        $stock = StockLog::create([
            'id_lgs_faktur_detail' => $invDet->id,
            'id_gudang' => $wh->id,
            'qty' => 10,
            'tanggal_transaksi' => '2026-12-31 08:00:00',
            'harga_jual' => 500,
            'status' => 1,
        ]);
        $created['logistics'] = [$stock->id, $invDet->id, $inv->id, $wh->id, $sup->id, $med->id, $medUnit->id, $medCat->id];

        $pat = Patient::create(['id_mpi' => $mpiPat->id, 'id_jenis_asuransi' => $guarantor->id, 'no_rm' => 'LK-'.$suffix, 'status' => ActiveFlag::Active]);
        $adm = Admission::create([
            'id_pasien' => $pat->id,
            'id_jenis_asuransi' => $guarantor->id,
            'waktu_admisi' => '2026-12-31 08:00:00',
            'status' => ActiveFlag::Active,
            'created_at' => '2026-12-31 08:00:00',
        ]);
        $visit = Visit::create([
            'id_admisi' => $adm->id,
            'id_poliklinik' => $poly->id,
            'id_dokter' => $doctor->id,
            'id_perawat' => 0,
            'id_user_triase' => 0,
            'id_poliklinik_previous' => 0,
            'id_dpjp_residen' => 0,
            'order_visum' => 'tidak',
            'rujukan_internal' => '',
            'status_dilayani' => 'ya',
            'cek_farmasi' => 'Tidak',
            'status' => 1,
            'created_at' => '2026-12-31 08:00:00',
        ]);
        $order = PrescriptionOrder::create([
            'id_visit' => $visit->id,
            'dokter_pengirim' => $doctor->id,
            'apoteker' => $empApt->id,
            'status_resep' => 'selesai',
            'penyerahan_obat' => 'Belum',
            'status' => 1,
        ]);
        $item = PrescriptionOrderItem::create([
            'id_resep' => $order->id,
            'id_lgs_log_stok' => $stock->id,
            'jml_item' => 4,
            'jml_item_farmasi' => 4,
            'cek_farmasi' => '1',
            'signa' => '3 x 1',
            'catatan' => '',
            'keterangan' => '',
            'status' => 1,
            'approve' => 1,
        ]);
        $created['clinical'] = [$item->id, $order->id, $visit->id, $adm->id, $pat->id];

        // Konfigurasikan koneksi MySQL terpisah (peer session) dengan lock_wait_timeout singkat.
        $baseMysql = Config::get('database.connections.mysql');
        Config::set('database.connections.mysql_peer', $baseMysql);
        DB::purge('mysql_peer');

        DB::connection('mysql_peer')->statement('SET SESSION innodb_lock_wait_timeout = 1');

        // 1. Koneksi utama mengunci trx_resep untuk transaksi pertama.
        DB::beginTransaction();
        DB::table('trx_resep')->where('id', $order->id)->lockForUpdate()->first();

        // 2. Koneksi kedua (peer) mencoba mengunci baris yang sama -> wajib tertahan timeout InnoDB (1205).
        DB::connection('mysql_peer')->beginTransaction();
        $lockBlocked = false;
        try {
            DB::connection('mysql_peer')->table('trx_resep')->where('id', $order->id)->lockForUpdate()->first();
        } catch (Throwable) {
            $lockBlocked = true;
        } finally {
            if (DB::connection('mysql_peer')->transactionLevel() > 0) {
                DB::connection('mysql_peer')->rollBack();
            }
        }
        expect($lockBlocked)->toBeTrue();

        // 3. Koneksi pertama menyelesaikan penyerahan untuk empApt dan commit.
        DB::rollBack();

        /** @var DispensePharmacyOrder $action */
        $action = app(DispensePharmacyOrder::class);
        $first = $action->handle($order->id, [
            'staff_id' => $empApt->id,
            'idempotency_key' => 'lock-first-'.$suffix,
            'expected_version' => 1,
        ], $userA);
        expect($first['order']->penyerahan_obat)->toBe('Sudah');

        // 4. Setelah commit, permintaan kedua untuk empAa mendapat ConcurrencyConflictException (409) dan empApt bertahan.
        $thrown = null;
        try {
            $action->handle($order->id, [
                'staff_id' => $empAa->id,
                'idempotency_key' => 'lock-second-'.$suffix,
                'expected_version' => 1,
            ], $userB);
        } catch (ConcurrencyConflictException $e) {
            $thrown = $e;
        }

        expect($thrown)->toBeInstanceOf(ConcurrencyConflictException::class)
            ->and($thrown?->data['dispensing_staff_id'] ?? null)->toBe($empApt->id);

        $persisted = PrescriptionOrder::query()->findOrFail($order->id);
        expect($persisted->penyerahan_obat)->toBe('Sudah')
            ->and($persisted->petugas_penyerahan_obat)->toBe($empApt->id);
    } finally {
        DB::purge('mysql_peer');
        if (isset($created['clinical'])) {
            [$itemId, $orderId, $visitId, $admId, $patId] = $created['clinical'];
            DB::table('examination_idempotencies')->where('id_visit', $visitId)->delete();
            PharmacyExaminationState::query()->where('id_resep', $orderId)->delete();
            DB::table('trx_resep_detail')->where('id', $itemId)->delete();
            DB::table('trx_resep')->where('id', $orderId)->delete();
            DB::table('trx_visit')->where('id', $visitId)->delete();
            DB::table('trx_admisi')->where('id', $admId)->delete();
            DB::table('ref_pasien')->where('id', $patId)->delete();
        }
        if (isset($created['logistics'])) {
            [$stockId, $invDetId, $invId, $whId, $supId, $medId, $medUnitId, $medCatId] = $created['logistics'];
            DB::table((new StockLog)->getTable())->where('id', $stockId)->delete();
            DB::table((new InvoiceDetail)->getTable())->where('id', $invDetId)->delete();
            DB::table((new Invoice)->getTable())->where('id', $invId)->delete();
            DB::table((new Warehouse)->getTable())->where('id', $whId)->delete();
            DB::table((new Supplier)->getTable())->where('id', $supId)->delete();
            DB::table((new Medicine)->getTable())->where('id', $medId)->delete();
            DB::table((new MedicineUnit)->getTable())->where('id', $medUnitId)->delete();
            DB::table((new MedicineCategory)->getTable())->where('id', $medCatId)->delete();
        }
        if (isset($created['users'])) {
            DB::table('tbl_user')->whereIn('id', $created['users'])->delete();
        }
        if (isset($created['doctor'])) {
            DB::table('ref_dokter')->where('id', $created['doctor'])->delete();
        }
        if (isset($created['employees'])) {
            DB::table('ref_pegawai')->whereIn('id', $created['employees'])->delete();
        }
        if (isset($created['positions'])) {
            DB::table('ref_jabatan')->whereIn('id', $created['positions'])->delete();
        }
        if (isset($created['mpis'])) {
            DB::table('master_person_index')->whereIn('id', $created['mpis'])->delete();
        }
        if (isset($created['spec'])) {
            DB::table('ref_spesialisasi')->where('id', $created['spec'])->delete();
        }
        if (isset($created['poly'])) {
            DB::table('ref_poliklinik')->where('id', $created['poly'])->delete();
        }
        if (isset($created['guarantor'])) {
            DB::table('ref_jenis_asuransi')->where('id', $created['guarantor'])->delete();
        }
    }
});
