<?php

use App\Actions\Pharmacy\Support\PharmacyOrderFinder;
use App\Enums\ActiveFlag;
use App\Enums\GuarantorType;
use App\Enums\PolyclinicServiceType;
use App\Models\Access\UserGroup;
use App\Models\Admission\Admission;
use App\Models\Admission\Queue;
use App\Models\Admission\Visit;
use App\Models\Billing\Billing;
use App\Models\Examination\PrescriptionOrder;
use App\Models\Examination\PrescriptionOrderItem;
use App\Models\Logistics\Invoice;
use App\Models\Logistics\InvoiceDetail;
use App\Models\Logistics\StockLog;
use App\Models\MasterData\Doctor;
use App\Models\MasterData\Employee;
use App\Models\MasterData\Guarantor;
use App\Models\MasterData\MasterPersonIndex;
use App\Models\MasterData\MedicationSigna;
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
use Illuminate\Support\Facades\DB;
use Tests\Support\Auth;

function seedPharmacyDispenseFixtures(): array
{
    $bpjs = Guarantor::create([
        'jenis_asuransi' => 'BPJS Kesehatan',
        'pemerintah' => true,
        'type' => GuarantorType::Bpjs,
        'id_inacbg' => '',
        'kode' => 'JKN',
        'status' => 1,
    ]);

    $polyclinic = Polyclinic::create([
        'kode' => 'POLI-DISP',
        'nama' => 'Poliklinik Penyakit Dalam',
        'jenis' => PolyclinicServiceType::RawatJalan,
        'tampil' => true,
        'status' => ActiveFlag::Active,
    ]);

    $spec = Specialization::create([
        'kode' => 'PD-D',
        'nama_spesialisasi' => 'Penyakit Dalam',
        'status' => ActiveFlag::Active,
    ]);

    $docPerson = MasterPersonIndex::create([
        'nama' => 'dr. Hendra Wijaya, Sp.PD',
        'no_hp' => '08111111011',
        'status' => ActiveFlag::Active,
    ]);
    $doctor = Doctor::create([
        'id_mpi' => $docPerson->id,
        'id_spesialisasi' => $spec->id,
        'no_str' => 'STR-DISP-001',
        'status' => ActiveFlag::Active,
    ]);

    $posApt = Position::create([
        'kode' => 'JBT-APT',
        'jabatan' => 'Apoteker',
        'deskripsi' => 'Apoteker Penanggung Jawab',
        'status' => ActiveFlag::Active,
    ]);
    $posAa = Position::create([
        'kode' => 'JBT-AA',
        'jabatan' => 'Asisten Apoteker',
        'deskripsi' => 'Tenaga Teknis Kefarmasian',
        'status' => ActiveFlag::Active,
    ]);
    $posNurse = Position::create([
        'kode' => 'JBT-PRW',
        'jabatan' => 'Perawat Pelaksana',
        'deskripsi' => 'Perawat',
        'status' => ActiveFlag::Active,
    ]);
    $posInactive = Position::create([
        'kode' => 'JBT-APT-OFF',
        'jabatan' => 'Apoteker Nonaktif',
        'deskripsi' => 'Nonaktif',
        'status' => ActiveFlag::Inactive,
    ]);

    $aptPerson = MasterPersonIndex::create(['nama' => 'apt. Rina Wulandari, S.Farm.', 'no_hp' => '08121', 'status' => ActiveFlag::Active]);
    $pharmacistEmp = Employee::create([
        'id_mpi' => $aptPerson->id,
        'nip' => 'APT-D01',
        'id_jabatan' => $posApt->id,
        'status' => ActiveFlag::Active,
    ]);

    $aaPerson = MasterPersonIndex::create(['nama' => 'Taufik Hidayat, A.Md.Farm.', 'no_hp' => '08122', 'status' => ActiveFlag::Active]);
    $assistantEmp = Employee::create([
        'id_mpi' => $aaPerson->id,
        'nip' => 'AA-D01',
        'id_jabatan' => $posAa->id,
        'status' => ActiveFlag::Active,
    ]);

    $nursePerson = MasterPersonIndex::create(['nama' => 'Ns. Sinta Dewi', 'no_hp' => '08123', 'status' => ActiveFlag::Active]);
    $nurseEmp = Employee::create([
        'id_mpi' => $nursePerson->id,
        'nip' => 'PRW-D01',
        'id_jabatan' => $posNurse->id,
        'status' => ActiveFlag::Active,
    ]);

    $inactiveEmpPerson = MasterPersonIndex::create(['nama' => 'apt. Pegawai Nonaktif', 'no_hp' => '08124', 'status' => ActiveFlag::Active]);
    $inactiveEmp = Employee::create([
        'id_mpi' => $inactiveEmpPerson->id,
        'nip' => 'APT-OFF1',
        'id_jabatan' => $posApt->id,
        'status' => ActiveFlag::Inactive,
    ]);

    $inactivePosPerson = MasterPersonIndex::create(['nama' => 'apt. Jabatan Nonaktif', 'no_hp' => '08125', 'status' => ActiveFlag::Active]);
    $inactivePosEmp = Employee::create([
        'id_mpi' => $inactivePosPerson->id,
        'nip' => 'APT-OFF2',
        'id_jabatan' => $posInactive->id,
        'status' => ActiveFlag::Active,
    ]);

    $medCat = MedicineCategory::create(['nama' => 'Tablet', 'deskripsi' => 'Tablet', 'status' => '1']);
    $medUnit = MedicineUnit::create(['nama' => 'Tablet', 'deskripsi' => 'Tablet', 'status' => '1']);
    $medicine = Medicine::forceCreate([
        'kode' => 'OBT-PCT-D',
        'nama' => 'Paracetamol 500 mg Tablet',
        'id_kategori_obat' => $medCat->id,
        'id_satuan_obat' => $medUnit->id,
        'harga_jual' => 500,
        'status' => '1',
    ]);

    $supplier = Supplier::create(['nama' => 'PBF Dispense', 'telp' => '021', 'alamat' => 'Jakarta', 'status' => 1]);
    $warehouse = Warehouse::create([
        'kode' => 'GD-DISP',
        'nama' => 'Gudang Utama',
        'deskripsi' => 'Gudang Utama',
        'status' => ActiveFlag::Active,
    ]);
    $invoice = Invoice::create([
        'nomor' => 'FAK-DISP-01',
        'id_supplier' => $supplier->id,
        'tanggal' => '2026-12-01',
        'jumlah' => 25000,
        'diskon' => 0,
        'ppn' => 0,
        'total' => 25000,
        'jatuh_tempo' => '2027-12-31',
        'status' => 1,
    ]);
    $invDet = InvoiceDetail::create([
        'id_lgs_faktur' => $invoice->id,
        'id_obat' => $medicine->id,
        'qty' => 50,
        'harga_beli' => 300,
        'ed' => '2028-12-31',
        'batch' => 'B-DISP-01',
        'status' => 1,
    ]);
    $stock = StockLog::create([
        'id_lgs_faktur_detail' => $invDet->id,
        'id_gudang' => $warehouse->id,
        'qty' => 20,
        'tanggal_transaksi' => '2026-12-01 08:00:00',
        'harga_jual' => 500,
        'status' => 1,
    ]);

    MedicationSigna::create(['nama' => '3 x 1 sehari', 'status' => '1']);

    $person = MasterPersonIndex::create([
        'no_ktp' => '3273010101900099',
        'nama' => 'Siti Nurhaliza',
        'gender' => 'P',
        'tempat_lahir' => 'Bandung',
        'tgl_lahir' => '1990-05-08',
        'alamat' => 'Jl. Asia Afrika No. 10',
        'no_hp' => '08123456799',
        'status' => ActiveFlag::Active,
    ]);
    $patient = Patient::create([
        'id_mpi' => $person->id,
        'id_jenis_asuransi' => $bpjs->id,
        'no_bpjs' => '0002053694499',
        'no_rm' => '00-99-01',
        'alergi' => 'tidak',
        'status' => ActiveFlag::Active,
    ]);
    $admission = Admission::create([
        'id_pasien' => $patient->id,
        'id_jenis_asuransi' => $bpjs->id,
        'no_bpjs' => '0002053694499',
        'waktu_admisi' => '2026-12-31 08:00:00',
        'status' => ActiveFlag::Active,
        'created_at' => '2026-12-31 08:00:00',
    ]);
    $visit = Visit::create([
        'id_admisi' => $admission->id,
        'id_poliklinik' => $polyclinic->id,
        'id_dokter' => $doctor->id,
        'id_perawat' => 0,
        'id_user_triase' => 0,
        'id_poliklinik_previous' => 0,
        'id_dpjp_residen' => 0,
        'order_visum' => 'tidak',
        'rujukan_internal' => '',
        'status_dilayani' => 'Proses',
        'cek_farmasi' => 'Tidak',
        'status' => 1,
        'created_at' => '2026-12-31 08:00:00',
    ]);
    Queue::create([
        'id_poliklinik' => $polyclinic->id,
        'no_rm' => $patient->no_rm,
        'id_dokter' => $doctor->id,
        'no_antrian' => '007',
        'tanggal' => '2026-12-31',
        'id_admisi' => $admission->id,
        'id_visit' => $visit->id,
        'status' => ActiveFlag::Active,
    ]);

    return compact(
        'polyclinic', 'doctor', 'posApt', 'posAa', 'posNurse',
        'pharmacistEmp', 'assistantEmp', 'nurseEmp', 'inactiveEmp', 'inactivePosEmp',
        'medicine', 'medUnit', 'warehouse', 'stock', 'person', 'patient', 'admission', 'visit',
    );
}

it('menegakkan 401, 403 izin menu & jabatan tulis, serta lookup petugas penyerahan hanya untuk pegawai aktif kefarmasian', function () {
    $fx = seedPharmacyDispenseFixtures();

    Auth::signIn(User::factory()->create(), ['pemeriksaan/']);
    $created = $this->postJson("/api/v1/examinations/{$fx['visit']->id}/prescriptions", [
        'doctor_id' => $fx['doctor']->id,
        'items' => [
            ['type' => 'satuan', 'stock_log_id' => $fx['stock']->id, 'medicine_id' => $fx['medicine']->id, 'qty' => 5, 'signa' => '3 x 1 sehari'],
        ],
    ])->assertCreated()->json('data');
    $orderId = (int) $created['id'];
    PrescriptionOrder::query()->whereKey($orderId)->update(['status_resep' => 'selesai']);

    // 1. Tanpa login -> 401
    app('auth')->forgetGuards();
    $this->getJson("/api/v1/pharmacies/{$orderId}/dispensing")->assertUnauthorized();
    $this->postJson("/api/v1/pharmacies/{$orderId}/dispense", ['staff_id' => $fx['pharmacistEmp']->id])->assertUnauthorized();
    $this->getJson('/api/v1/pharmacies/lookups/dispensing-staff')->assertUnauthorized();

    // 2. Tanpa menu farmasi/ -> 403
    Auth::signIn(User::factory()->create(['id_pegawai' => $fx['pharmacistEmp']->id]), ['pemeriksaan/']);
    $this->getJson("/api/v1/pharmacies/{$orderId}/dispensing")->assertForbidden();
    $this->postJson("/api/v1/pharmacies/{$orderId}/dispense", ['staff_id' => $fx['pharmacistEmp']->id])->assertForbidden();
    $this->getJson('/api/v1/pharmacies/lookups/dispensing-staff')->assertForbidden();

    // 3. Grup Read Only punya farmasi/ -> boleh GET, ditolak 403 saat POST /dispense
    $readOnlyGroup = UserGroup::factory()->create(['nama' => 'Read Only Viewer', 'status' => 1]);
    $viewerUser = User::factory()->create(['id_pegawai' => $fx['pharmacistEmp']->id]);
    Auth::signIn($viewerUser, [PrescriptionOrder::MENU_LINK], $readOnlyGroup);

    $this->getJson("/api/v1/pharmacies/{$orderId}/dispensing")
        ->assertOk()
        ->assertJsonPath('data.can_write', false)
        ->assertJsonPath('data.can_dispense', false);
    $this->postJson("/api/v1/pharmacies/{$orderId}/dispense", ['staff_id' => $fx['pharmacistEmp']->id])
        ->assertForbidden();

    // 4. Perawat punya menu farmasi/ -> ditolak 403 saat POST /dispense
    $nurseUser = User::factory()->create(['id_pegawai' => $fx['nurseEmp']->id]);
    Auth::signIn($nurseUser, [PrescriptionOrder::MENU_LINK]);
    $this->postJson("/api/v1/pharmacies/{$orderId}/dispense", ['staff_id' => $fx['pharmacistEmp']->id])
        ->assertForbidden();

    // 5. Akun tanpa id_pegawai dan bukan grup farmasi/admin -> fail-closed 403
    $noEmpUser = User::factory()->create(['id_pegawai' => null]);
    Auth::signIn($noEmpUser, [PrescriptionOrder::MENU_LINK]);
    $this->postJson("/api/v1/pharmacies/{$orderId}/dispense", ['staff_id' => $fx['pharmacistEmp']->id])
        ->assertForbidden();

    // 6. Lookup dispensing-staff hanya menampilkan Apoteker & Asisten Apoteker aktif
    $aptUser = User::factory()->create(['id_pegawai' => $fx['pharmacistEmp']->id]);
    Auth::signIn($aptUser, [PrescriptionOrder::MENU_LINK]);

    $lookupIds = collect($this->getJson('/api/v1/pharmacies/lookups/dispensing-staff')->assertOk()->json('data'))
        ->pluck('id')
        ->all();

    expect($lookupIds)
        ->toContain($fx['pharmacistEmp']->id)
        ->toContain($fx['assistantEmp']->id)
        ->not->toContain($fx['nurseEmp']->id)
        ->not->toContain($fx['inactiveEmp']->id)
        ->not->toContain($fx['inactivePosEmp']->id);
});

it('memvalidasi petugas wajib, nonaktif saat modal terbuka, dan penolakan order non-selesai atau kosong tanpa mutasi', function () {
    $fx = seedPharmacyDispenseFixtures();

    Auth::signIn(User::factory()->create(), ['pemeriksaan/']);
    $created = $this->postJson("/api/v1/examinations/{$fx['visit']->id}/prescriptions", [
        'doctor_id' => $fx['doctor']->id,
        'items' => [
            ['type' => 'satuan', 'stock_log_id' => $fx['stock']->id, 'medicine_id' => $fx['medicine']->id, 'qty' => 5, 'signa' => '3 x 1 sehari'],
        ],
    ])->assertCreated()->json('data');
    $orderId = (int) $created['id'];

    $aptUser = User::factory()->create(['id_pegawai' => $fx['pharmacistEmp']->id]);
    Auth::signIn($aptUser, [PrescriptionOrder::MENU_LINK]);

    // Status order / proses / menunggu_bayar / tidak dikenal -> GET aman & can_dispense false, POST 422
    foreach (['order', 'proses', 'menunggu_bayar', null] as $blockedStatus) {
        DB::table('trx_resep')->where('id', $orderId)->update(['status_resep' => $blockedStatus]);
        $getRes = $this->getJson("/api/v1/pharmacies/{$orderId}/dispensing")->assertOk()->json('data');
        expect($getRes['can_dispense'])->toBeFalse()
            ->and($getRes['blocked_reason'])->not->toBeNull();

        $this->postJson("/api/v1/pharmacies/{$orderId}/dispense", [
            'staff_id' => $fx['assistantEmp']->id,
        ])->assertUnprocessable();
    }

    // Legacy penyerahan_obat NULL / tak dikenal & status_resep tak dikenal ditangani eksplisit (tidak diizinkan)
    DB::table('trx_resep')->where('id', $orderId)->update(['status_resep' => 'selesai']);
    $finder = app(PharmacyOrderFinder::class);
    $orderModel = PrescriptionOrder::query()->with('details')->findOrFail($orderId);
    foreach (['', null, 'pending_legacy'] as $unknownDispensing) {
        $orderModel->penyerahan_obat = $unknownDispensing;
        $eval = $finder->evaluateDispensingAccess($orderModel, $aptUser);
        expect($eval['can_dispense'])->toBeFalse()
            ->and($eval['blocked_reason'])->not->toBeNull();
    }
    $orderModel->penyerahan_obat = 'Belum';
    $orderModel->status_resep = 'legacy_unknown';
    expect($finder->evaluateDispensingAccess($orderModel, $aptUser)['can_dispense'])->toBeFalse();

    PrescriptionOrder::query()->whereKey($orderId)->update(['penyerahan_obat' => 'Belum', 'status_resep' => 'selesai']);

    $this->postJson("/api/v1/pharmacies/{$orderId}/dispense", [])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['staff_id']);

    $this->postJson("/api/v1/pharmacies/{$orderId}/dispense", ['staff_id' => 999999])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['staff_id']);

    $this->postJson("/api/v1/pharmacies/{$orderId}/dispense", ['staff_id' => $fx['nurseEmp']->id])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['staff_id']);

    $this->postJson("/api/v1/pharmacies/{$orderId}/dispense", ['staff_id' => $fx['inactiveEmp']->id])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['staff_id']);

    $this->postJson("/api/v1/pharmacies/{$orderId}/dispense", ['staff_id' => $fx['inactivePosEmp']->id])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['staff_id']);

    // Modal sudah dibuka via GET saat asisten masih aktif, lalu asisten dinonaktifkan sebelum Simpan
    $this->getJson("/api/v1/pharmacies/{$orderId}/dispensing")
        ->assertOk()
        ->assertJsonPath('data.can_dispense', true);

    Employee::query()->whereKey($fx['assistantEmp']->id)->update(['status' => ActiveFlag::Inactive->value]);

    $this->postJson("/api/v1/pharmacies/{$orderId}/dispense", ['staff_id' => $fx['assistantEmp']->id])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['staff_id']);

    // Rollback penuh: status penyerahan & stok tetap utuh
    $orderAfterFail = PrescriptionOrder::query()->findOrFail($orderId);
    expect($orderAfterFail->penyerahan_obat)->toBe('Belum')
        ->and($orderAfterFail->petugas_penyerahan_obat)->toBeNull()
        ->and(StockLog::query()->findOrFail($fx['stock']->id)->qty)->toBe(20);

    // Resep tanpa item aktif tidak layak diserahkan & order tidak ditemukan -> 404
    PrescriptionOrderItem::query()->where('id_resep', $orderId)->update(['status' => 0]);
    $this->postJson("/api/v1/pharmacies/{$orderId}/dispense", ['staff_id' => $fx['pharmacistEmp']->id])
        ->assertUnprocessable();

    $this->getJson('/api/v1/pharmacies/999999/dispensing')->assertNotFound();
    $this->postJson('/api/v1/pharmacies/999999/dispense', ['staff_id' => $fx['pharmacistEmp']->id])->assertNotFound();

    // Resep dibatalkan (status = 0) -> 404
    PrescriptionOrder::query()->whereKey($orderId)->update(['status' => 0]);
    $this->getJson("/api/v1/pharmacies/{$orderId}/dispensing")->assertNotFound();
    $this->postJson("/api/v1/pharmacies/{$orderId}/dispense", ['staff_id' => $fx['pharmacistEmp']->id])->assertNotFound();
});

it('menjalankan alur penuh Pemeriksaan -> Selesai -> Penyerahan Obat, memisahkan apoteker/pelaksana/petugas, menjaga isi & stok, serta menyinkronkan label Billing multi-order', function () {
    $fx = seedPharmacyDispenseFixtures();

    // Dokter membuat dua order untuk kunjungan/pasien yang sama + satu order dibatalkan
    Auth::signIn(User::factory()->create(), ['pemeriksaan/']);
    $orderAData = $this->postJson("/api/v1/examinations/{$fx['visit']->id}/prescriptions", [
        'doctor_id' => $fx['doctor']->id,
        'items' => [
            ['type' => 'satuan', 'stock_log_id' => $fx['stock']->id, 'medicine_id' => $fx['medicine']->id, 'qty' => 6, 'signa' => '3 x 1 sehari'],
        ],
    ])->assertCreated()->json('data');
    $orderBData = $this->postJson("/api/v1/examinations/{$fx['visit']->id}/prescriptions", [
        'doctor_id' => $fx['doctor']->id,
        'items' => [
            ['type' => 'satuan', 'stock_log_id' => $fx['stock']->id, 'medicine_id' => $fx['medicine']->id, 'qty' => 4, 'signa' => '2 x 1 sehari'],
        ],
    ])->assertCreated()->json('data');
    $cancelledOrderData = $this->postJson("/api/v1/examinations/{$fx['visit']->id}/prescriptions", [
        'doctor_id' => $fx['doctor']->id,
        'items' => [
            ['type' => 'satuan', 'stock_log_id' => $fx['stock']->id, 'medicine_id' => $fx['medicine']->id, 'qty' => 2, 'signa' => '1 x 1 sehari'],
        ],
    ])->assertCreated()->json('data');

    $orderAId = (int) $orderAData['id'];
    $orderBId = (int) $orderBData['id'];
    PrescriptionOrder::query()->whereKey($cancelledOrderData['id'])->update(['status' => 0]);

    // Petugas Farmasi login (operator) menyelesaikan pemeriksaan kedua order menggunakan Apoteker Rina
    $operatorUser = User::factory()->create(['id_pegawai' => $fx['pharmacistEmp']->id]);
    Auth::signIn($operatorUser, [PrescriptionOrder::MENU_LINK]);

    $this->postJson("/api/v1/pharmacies/{$orderAId}/complete", [
        'expected_version' => 1,
        'pharmacist_id' => $fx['pharmacistEmp']->id,
        'items' => [
            ['id' => $orderAData['items'][0]['id'], 'stock_log_id' => $fx['stock']->id, 'qty' => 6, 'signa' => '3 x 1 sehari'],
        ],
        'compounds' => [],
    ])->assertOk()->assertJsonPath('data.status_code', 'selesai');

    $this->postJson("/api/v1/pharmacies/{$orderBId}/complete", [
        'expected_version' => 1,
        'pharmacist_id' => $fx['pharmacistEmp']->id,
        'items' => [
            ['id' => $orderBData['items'][0]['id'], 'stock_log_id' => $fx['stock']->id, 'qty' => 4, 'signa' => '2 x 1 sehari'],
        ],
        'compounds' => [],
    ])->assertOk()->assertJsonPath('data.status_code', 'selesai');

    // Baca GET /dispensing tidak memutasi apapun
    $beforeDispenseGet = $this->getJson("/api/v1/pharmacies/{$orderAId}/dispensing")->assertOk()->json('data');
    expect($beforeDispenseGet['can_dispense'])->toBeTrue()
        ->and($beforeDispenseGet['dispensing_status_code'])->toBe('Belum')
        ->and($beforeDispenseGet['version'])->toBe(2);

    // Billing awal: Menunggu Obat
    Auth::signIn(User::factory()->create(), [Billing::MENU_LINK]);
    $this->getJson("/api/v1/billings/{$fx['visit']->id}")
        ->assertOk()
        ->assertJsonPath('data.pharmacy_status', 'Menunggu Obat');

    // Simpan Penyerahan Order A dengan memilih Asisten Apoteker Taufik (berbeda dengan apoteker pemeriksa Rina)
    Auth::signIn($operatorUser, [PrescriptionOrder::MENU_LINK]);
    $dispenseResA = $this->postJson("/api/v1/pharmacies/{$orderAId}/dispense", [
        'staff_id' => $fx['assistantEmp']->id,
        'idempotency_key' => 'idem-disp-a-1',
        'expected_version' => 2,
    ])->assertOk()->json('data');

    expect($dispenseResA['dispensing_status_code'])->toBe('Sudah')
        ->and($dispenseResA['dispensing_status'])->toBe('Sudah diserahkan')
        ->and($dispenseResA['dispensing_staff_id'])->toBe($fx['assistantEmp']->id)
        ->and($dispenseResA['dispensing_staff_name'])->toBe('Taufik Hidayat, A.Md.Farm.')
        ->and($dispenseResA['dispensed_at'])->not->toBeNull()
        ->and($dispenseResA['can_dispense'])->toBeFalse()
        ->and($dispenseResA['version'])->toBe(3);

    // Pastikan kolom DB & pemeriksaan utuh: apoteker pemeriksa tidak tertimpa, orderB tetap Belum, cek_farmasi tetap Tidak, stok tetap 20
    $freshOrderA = PrescriptionOrder::query()->findOrFail($orderAId);
    $freshOrderB = PrescriptionOrder::query()->findOrFail($orderBId);
    $stateA = PharmacyExaminationState::query()->where('id_resep', $orderAId)->firstOrFail();

    expect($freshOrderA->status_resep)->toBe('selesai')
        ->and($freshOrderA->apoteker)->toBe($fx['pharmacistEmp']->id)
        ->and($freshOrderA->petugas_penyerahan_obat)->toBe($fx['assistantEmp']->id)
        ->and($freshOrderA->id_user)->toBe($operatorUser->id)
        ->and($stateA->dispensed_by)->toBe($operatorUser->id)
        ->and($stateA->dispensed_at)->not->toBeNull()
        ->and($freshOrderB->penyerahan_obat)->toBe('Belum')
        ->and($freshOrderB->petugas_penyerahan_obat)->toBeNull()
        ->and(Visit::query()->findOrFail($fx['visit']->id)->cek_farmasi)->toBe('Tidak')
        ->and(StockLog::query()->findOrFail($fx['stock']->id)->qty)->toBe(20);

    // Halaman pemeriksaan sebelumnya yang masih memegang version 2 ditolak saat mencoba menimpa orderA
    $this->putJson("/api/v1/pharmacies/{$orderAId}/examination", [
        'expected_version' => 2,
        'pharmacist_id' => $fx['pharmacistEmp']->id,
        'items' => [
            ['id' => $orderAData['items'][0]['id'], 'stock_log_id' => $fx['stock']->id, 'qty' => 6, 'signa' => '3 x 1 sehari'],
        ],
        'compounds' => [],
    ])->assertStatus(409);

    // Daftar /api/v1/pharmacies langsung memantulkan Sudah diserahkan setelah refresh
    $listRows = collect($this->getJson('/api/v1/pharmacies?date_from=2026-12-31&date_to=2026-12-31')->assertOk()->json('data'))->keyBy('id');
    expect($listRows[(string) $orderAId]['dispensing_status_code'])->toBe('Sudah')
        ->and($listRows[(string) $orderBId]['dispensing_status_code'])->toBe('Belum');

    // Baru 1 dari 2 order diserahkan -> Billing tetap 'Menunggu Obat'
    Auth::signIn(User::factory()->create(), [Billing::MENU_LINK]);
    $this->getJson("/api/v1/billings/{$fx['visit']->id}")
        ->assertOk()
        ->assertJsonPath('data.pharmacy_status', 'Menunggu Obat');

    // Serahkan Order B -> kedua order aktif Sudah -> Billing menjadi 'Sudah Diterima' (walau order dibatalkan tetap Belum)
    Auth::signIn($operatorUser, [PrescriptionOrder::MENU_LINK]);
    $this->postJson("/api/v1/pharmacies/{$orderBId}/dispense", [
        'staff_id' => $fx['pharmacistEmp']->id,
        'expected_version' => 2,
    ])->assertOk();

    Auth::signIn(User::factory()->create(), [Billing::MENU_LINK]);
    $this->getJson("/api/v1/billings/{$fx['visit']->id}")
        ->assertOk()
        ->assertJsonPath('data.pharmacy_status', 'Sudah Diterima');

    expect(Visit::query()->findOrFail($fx['visit']->id)->cek_farmasi)->toBe('Tidak');
});

it('menangani idempotensi, penolakan payload berbeda dengan kunci sama, konflik 409 dua petugas, serta data historis tanpa petugas atau waktu', function () {
    $fx = seedPharmacyDispenseFixtures();

    Auth::signIn(User::factory()->create(), ['pemeriksaan/']);
    $orderData = $this->postJson("/api/v1/examinations/{$fx['visit']->id}/prescriptions", [
        'doctor_id' => $fx['doctor']->id,
        'items' => [
            ['type' => 'satuan', 'stock_log_id' => $fx['stock']->id, 'medicine_id' => $fx['medicine']->id, 'qty' => 5, 'signa' => '3 x 1 sehari'],
        ],
    ])->assertCreated()->json('data');
    $orderId = (int) $orderData['id'];
    PrescriptionOrder::query()->whereKey($orderId)->update(['status_resep' => 'selesai']);

    $userA = User::factory()->create(['id_pegawai' => $fx['pharmacistEmp']->id]);
    Auth::signIn($userA, [PrescriptionOrder::MENU_LINK]);

    // 1. Simpan pertama berhasil
    $first = $this->postJson("/api/v1/pharmacies/{$orderId}/dispense", [
        'staff_id' => $fx['pharmacistEmp']->id,
        'idempotency_key' => 'idem-disp-unique-1',
    ])->assertOk()->json('data');
    expect($first['idempotent_replay'])->toBeFalse()
        ->and($first['version'])->toBe(2);

    // 2. Retry identik dengan kunci yang sama -> 200 idempotent_replay tanpa menggandakan versi
    $replay = $this->postJson("/api/v1/pharmacies/{$orderId}/dispense", [
        'staff_id' => $fx['pharmacistEmp']->id,
        'idempotency_key' => 'idem-disp-unique-1',
    ])->assertOk()->json('data');
    expect($replay['idempotent_replay'])->toBeTrue()
        ->and($replay['version'])->toBe(2)
        ->and($replay['dispensing_staff_id'])->toBe($fx['pharmacistEmp']->id);

    // 3. Kunci sama dipakai ulang dengan petugas berbeda -> 409 Conflict
    $this->postJson("/api/v1/pharmacies/{$orderId}/dispense", [
        'staff_id' => $fx['assistantEmp']->id,
        'idempotency_key' => 'idem-disp-unique-1',
    ])->assertStatus(409);

    // 4. Petugas kedua mengirim dengan kunci berbeda setelah Sudah -> 409 Conflict membawa data petugas tercatat
    $userB = User::factory()->create(['id_pegawai' => $fx['assistantEmp']->id]);
    Auth::signIn($userB, [PrescriptionOrder::MENU_LINK]);

    $conflict = $this->postJson("/api/v1/pharmacies/{$orderId}/dispense", [
        'staff_id' => $fx['assistantEmp']->id,
        'idempotency_key' => 'idem-disp-other-2',
    ])->assertStatus(409)->json();

    expect($conflict['data']['dispensing_status_code'])->toBe('Sudah')
        ->and($conflict['data']['dispensing_staff_id'])->toBe($fx['pharmacistEmp']->id)
        ->and($conflict['data']['dispensing_staff_name'])->toBe('apt. Rina Wulandari, S.Farm.');

    // 5. Data historis Sudah diserahkan tanpa pharmacy_examination_states & petugas nonaktif/kosong -> baca aman
    $legacyWithInactiveStaff = PrescriptionOrder::create([
        'id_visit' => $fx['visit']->id,
        'status_resep' => 'selesai',
        'penyerahan_obat' => 'Sudah',
        'petugas_penyerahan_obat' => $fx['inactiveEmp']->id,
        'status' => 1,
    ]);
    $legacyNoStaff = PrescriptionOrder::create([
        'id_visit' => $fx['visit']->id,
        'status_resep' => 'selesai',
        'penyerahan_obat' => 'Sudah',
        'petugas_penyerahan_obat' => null,
        'status' => 1,
    ]);

    Auth::signIn($userA, [PrescriptionOrder::MENU_LINK]);
    $resLegacyInactive = $this->getJson("/api/v1/pharmacies/{$legacyWithInactiveStaff->id}/dispensing")
        ->assertOk()
        ->json('data');
    expect($resLegacyInactive['dispensing_status'])->toBe('Sudah diserahkan')
        ->and($resLegacyInactive['dispensing_staff_id'])->toBe($fx['inactiveEmp']->id)
        ->and($resLegacyInactive['dispensing_staff_name'])->toBe('apt. Pegawai Nonaktif')
        ->and($resLegacyInactive['dispensed_at'])->toBeNull()
        ->and($resLegacyInactive['can_dispense'])->toBeFalse();

    $resLegacyEmpty = $this->getJson("/api/v1/pharmacies/{$legacyNoStaff->id}/dispensing")
        ->assertOk()
        ->json('data');
    expect($resLegacyEmpty['dispensing_status'])->toBe('Sudah diserahkan')
        ->and($resLegacyEmpty['dispensing_staff_id'])->toBeNull()
        ->and($resLegacyEmpty['dispensing_staff_name'])->toBeNull()
        ->and($resLegacyEmpty['dispensed_at'])->toBeNull();
});
