<?php

use App\Enums\ActiveFlag;
use App\Enums\GuarantorType;
use App\Enums\PolyclinicServiceType;
use App\Models\Admission\Admission;
use App\Models\Admission\Visit;
use App\Models\Billing\BillingDetail;
use App\Models\Examination\ClinicalExamination;
use App\Models\Examination\LabOrder;
use App\Models\Examination\PrescriptionCompound;
use App\Models\Examination\PrescriptionOrder;
use App\Models\Examination\PrescriptionOrderItem;
use App\Models\Examination\RadiologyOrder;
use App\Models\Logistics\Invoice;
use App\Models\Logistics\InvoiceDetail;
use App\Models\Logistics\StockLog;
use App\Models\MasterData\Doctor;
use App\Models\MasterData\Employee;
use App\Models\MasterData\Guarantor;
use App\Models\MasterData\LaboratoryCategory;
use App\Models\MasterData\LaboratoryGroup;
use App\Models\MasterData\LaboratoryGroupItem;
use App\Models\MasterData\LaboratoryItem;
use App\Models\MasterData\MasterPersonIndex;
use App\Models\MasterData\MedicationSigna;
use App\Models\MasterData\Medicine;
use App\Models\MasterData\MedicineCategory;
use App\Models\MasterData\MedicinePackage;
use App\Models\MasterData\MedicinePackageItem;
use App\Models\MasterData\MedicineUnit;
use App\Models\MasterData\Polyclinic;
use App\Models\MasterData\Position;
use App\Models\MasterData\RadiologyCategory;
use App\Models\MasterData\RadiologyGroup;
use App\Models\MasterData\RadiologyType;
use App\Models\MasterData\Specialization;
use App\Models\MasterData\Supplier;
use App\Models\MasterData\Warehouse;
use App\Models\Registration\Patient;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\Support\Auth;

beforeEach(function () {
    $this->clinician = User::factory()->create();

    $umum = Guarantor::create([
        'jenis_asuransi' => 'UMUM',
        'pemerintah' => false,
        'type' => GuarantorType::Umum,
        'id_inacbg' => '',
        'kode' => 'UMUM',
        'status' => 1,
    ]);

    $this->polyUmum = Polyclinic::create([
        'kode' => 'POLI-UMUM',
        'nama' => 'Poliklinik Umum',
        'jenis' => PolyclinicServiceType::RawatJalan,
        'tampil' => true,
        'status' => ActiveFlag::Active,
    ]);

    $spec = Specialization::create([
        'kode' => 'PD',
        'nama_spesialisasi' => 'Penyakit Dalam',
        'status' => ActiveFlag::Active,
    ]);
    $docPos = Position::create([
        'kode' => 'DOK',
        'jabatan' => 'Dokter Spesialis',
        'deskripsi' => 'Dokter',
        'status' => ActiveFlag::Active,
    ]);
    $labPos = Position::create([
        'kode' => 'LAB',
        'jabatan' => 'Analis Laboratorium',
        'deskripsi' => 'Laboran',
        'status' => ActiveFlag::Active,
    ]);

    $docPerson = MasterPersonIndex::create([
        'nama' => 'dr. Ahmad Pratama, Sp.PD',
        'no_hp' => '08111111111',
        'status' => ActiveFlag::Active,
    ]);
    $this->doctor = Doctor::create([
        'id_mpi' => $docPerson->id,
        'id_spesialisasi' => $spec->id,
        'no_str' => 'STR-ORD-01',
        'status' => ActiveFlag::Active,
    ]);

    $laboranPerson = MasterPersonIndex::create([
        'nama' => 'Rina Analis, A.Md.AK',
        'no_hp' => '08122223333',
        'status' => ActiveFlag::Active,
    ]);
    $this->laboran = Employee::create([
        'id_mpi' => $laboranPerson->id,
        'nip' => '199001012015012001',
        'id_jabatan' => $labPos->id,
        'status' => ActiveFlag::Active,
    ]);

    $patientPerson = MasterPersonIndex::create([
        'no_ktp' => '3404011205950099',
        'nama' => 'Dewi Sartika',
        'gender' => 'P',
        'no_hp' => '08177779999',
        'status' => ActiveFlag::Active,
    ]);
    $patient = Patient::create([
        'id_mpi' => $patientPerson->id,
        'id_jenis_asuransi' => $umum->id,
        'no_bpjs' => '',
        'no_rm' => '000601',
        'alergi' => 'tidak',
        'ket_alergi' => '',
        'status' => ActiveFlag::Active,
    ]);

    $adm1 = Admission::create([
        'id_pasien' => $patient->id,
        'id_jenis_asuransi' => $umum->id,
        'waktu_admisi' => '2026-12-11 08:00:00',
        'cara_masuk' => 'poliklinik',
        'status' => ActiveFlag::Active,
        'created_at' => '2026-12-11 08:00:00',
    ]);
    $this->visitOne = Visit::create([
        'id_admisi' => $adm1->id,
        'id_poliklinik' => $this->polyUmum->id,
        'id_dokter' => $this->doctor->id,
        'order_visum' => 'tidak',
        'rujukan_internal' => '',
        'id_poliklinik_previous' => 0,
        'id_perawat' => 0,
        'id_user_triase' => 0,
        'id_dpjp_residen' => 0,
        'status_dilayani' => 'Proses',
        'status' => 1,
        'created_at' => '2026-12-11 08:00:00',
    ]);

    $adm2 = Admission::create([
        'id_pasien' => $patient->id,
        'id_jenis_asuransi' => $umum->id,
        'waktu_admisi' => '2026-12-11 09:00:00',
        'cara_masuk' => 'poliklinik',
        'status' => ActiveFlag::Active,
        'created_at' => '2026-12-11 09:00:00',
    ]);
    $this->visitTwo = Visit::create([
        'id_admisi' => $adm2->id,
        'id_poliklinik' => $this->polyUmum->id,
        'id_dokter' => $this->doctor->id,
        'order_visum' => 'tidak',
        'rujukan_internal' => '',
        'id_poliklinik_previous' => 0,
        'id_perawat' => 0,
        'id_user_triase' => 0,
        'id_dpjp_residen' => 0,
        'status_dilayani' => 'Proses',
        'status' => 1,
        'created_at' => '2026-12-11 09:00:00',
    ]);

    // Pharmacy Master & Warehouse Stock
    $medCat = MedicineCategory::create(['nama' => 'Analgesik', 'deskripsi' => 'Nyeri', 'status' => '1']);
    $medUnit = MedicineUnit::create(['nama' => 'Tablet', 'deskripsi' => 'Tablet', 'status' => '1']);
    $this->medA = Medicine::create([
        'id_kategori_obat' => $medCat->id,
        'id_satuan_obat' => $medUnit->id,
        'kode' => 'OBT-PCT',
        'nama' => 'Paracetamol 500 mg',
        'status' => '1',
    ]);
    $this->medB = Medicine::create([
        'id_kategori_obat' => $medCat->id,
        'id_satuan_obat' => $medUnit->id,
        'kode' => 'OBT-CTM',
        'nama' => 'CTM 4 mg',
        'status' => '1',
    ]);
    $supplier = Supplier::create([
        'nama' => 'PT Kimia Farma',
        'telp' => '0215550101',
        'alamat' => 'Jakarta',
        'status' => 1,
    ]);
    $this->warehouse = Warehouse::create([
        'kode' => 'GDG-APT',
        'nama' => 'Depo Farmasi RJ',
        'deskripsi' => 'Depo RJ',
        'status' => ActiveFlag::Active,
    ]);
    $invoice = Invoice::create([
        'nomor' => 'FAK-ORD-01',
        'id_supplier' => $supplier->id,
        'tanggal' => '2026-12-01',
        'jumlah' => 50000,
        'diskon' => 0,
        'ppn' => 0,
        'total' => 50000,
        'jatuh_tempo' => '2026-12-31',
        'status' => 1,
    ]);
    $invDetA = InvoiceDetail::create([
        'id_lgs_faktur' => $invoice->id,
        'id_obat' => $this->medA->id,
        'qty' => 10,
        'harga_beli' => 1500,
        'ed' => '2028-12-31',
        'batch' => 'BATCH-PCT',
        'status' => 1,
    ]);
    $invDetB = InvoiceDetail::create([
        'id_lgs_faktur' => $invoice->id,
        'id_obat' => $this->medB->id,
        'qty' => 8,
        'harga_beli' => 500,
        'ed' => '2028-06-30',
        'batch' => 'BATCH-CTM',
        'status' => 1,
    ]);
    $this->stockA = StockLog::create([
        'id_lgs_faktur_detail' => $invDetA->id,
        'id_gudang' => $this->warehouse->id,
        'qty' => 10,
        'tanggal_transaksi' => '2026-12-01 00:00:00',
        'harga_jual' => 3000,
        'status' => 1,
    ]);
    $this->stockB = StockLog::create([
        'id_lgs_faktur_detail' => $invDetB->id,
        'id_gudang' => $this->warehouse->id,
        'qty' => 8,
        'tanggal_transaksi' => '2026-12-01 00:00:00',
        'harga_jual' => 1200,
        'status' => 1,
    ]);
    MedicationSigna::create([
        'nama' => '3 x 1',
        'status' => 1,
    ]);
    $this->medPackage = MedicinePackage::create([
        'nama' => 'Paket Demam Dewasa',
        'harga' => 15000,
        'jumlah' => 2,
        'status' => ActiveFlag::Active,
    ]);
    MedicinePackageItem::create([
        'id_ref_paket_obat' => $this->medPackage->id,
        'id_ref_obat' => $this->medA->id,
        'jumlah' => 3,
        'sub_total' => 9000,
        'status' => ActiveFlag::Active,
    ]);
    MedicinePackageItem::create([
        'id_ref_paket_obat' => $this->medPackage->id,
        'id_ref_obat' => $this->medB->id,
        'jumlah' => 2,
        'sub_total' => 2400,
        'status' => ActiveFlag::Active,
    ]);

    // Lab Master
    $labCat = LaboratoryCategory::create(['nama' => 'Hematologi', 'status' => '1']);
    $this->labGroup = LaboratoryGroup::create([
        'nama' => 'Darah Lengkap',
        'id_kategori_lab' => $labCat->id,
        'harga' => 85000,
        'diskon' => 5000,
        'harga_jaspel' => 15000,
        'status' => '1',
    ]);
    $this->labItemHb = LaboratoryItem::create(['nama' => 'Hemoglobin', 'satuan' => 'g/dL', 'status' => '1']);
    $this->labItemLeu = LaboratoryItem::create(['nama' => 'Leukosit', 'satuan' => '/uL', 'status' => '1']);
    LaboratoryGroupItem::create([
        'id_grup' => $this->labGroup->id,
        'id_item' => $this->labItemHb->id,
        'status' => ActiveFlag::Active,
    ]);
    LaboratoryGroupItem::create([
        'id_grup' => $this->labGroup->id,
        'id_item' => $this->labItemLeu->id,
        'status' => ActiveFlag::Active,
    ]);

    // Rad Master
    $radCat = RadiologyCategory::create(['nama' => 'Konvensional', 'status' => 1]);
    $radTypeUmum = RadiologyType::create(['nama' => 'Umum/Residen', 'status' => 1]);
    $this->radGroup = RadiologyGroup::create([
        'id_kategori_rad' => $radCat->id,
        'id_tipe_rad' => $radTypeUmum->id,
        'nama' => 'Foto Thorax PA',
        'harga' => 120000,
        'harga_interpretasi' => 30000,
        'status' => 1,
    ]);
});

it('mengizinkan pemeriksaan membaca lookup order dan stok farmasi tanpa membuka CRUD master atau logistik', function () {
    Auth::signIn($this->clinician, [ClinicalExamination::MENU_LINK]);

    $this->getJson('/api/v1/lookups/medicines')->assertOk();
    $this->getJson('/api/v1/lookups/warehouses')->assertOk();
    $this->getJson('/api/v1/lookups/medication-signas')->assertOk();
    $this->getJson('/api/v1/lookups/medicine-packages')->assertOk()
        ->assertJsonPath('data.0.items.0.medicine_id', $this->medA->id);
    $this->getJson('/api/v1/lookups/laboratory-items')->assertOk();
    $this->getJson('/api/v1/lookups/laboratory-groups')->assertOk()
        ->assertJsonPath('data.0.price', 80000)
        ->assertJsonCount(2, 'data.0.items');
    $this->getJson('/api/v1/lookups/radiology-items')->assertOk();
    $this->getJson('/api/v1/lookups/radiology-groups')->assertOk()
        ->assertJsonPath('data.0.price', 120000)
        ->assertJsonPath('data.0.interpretation_price', 30000);
    $this->getJson("/api/v1/logistics/warehouse-stocks?warehouse_id={$this->warehouse->id}")->assertOk()
        ->assertJsonPath('data.0.medicine_id', $this->medB->id)
        ->assertJsonPath('data.1.medicine_id', $this->medA->id);

    // CRUD master/logistik tetap terlarang bagi menu pemeriksaan
    $this->getJson('/api/v1/master-data/medicines')->assertForbidden();
    $this->getJson('/api/v1/master-data/laboratory-groups')->assertForbidden();
    $this->getJson('/api/v1/master-data/radiology-groups')->assertForbidden();
    $this->getJson('/api/v1/logistics/mutations')->assertForbidden();

    // Tanpa menu pemeriksaan/, endpoint order harus ditolak 403
    Auth::signIn($this->clinician, [Admission::MENU_LINK]);
    $this->getJson("/api/v1/examinations/{$this->visitOne->id}/prescriptions")->assertForbidden();
    $this->postJson("/api/v1/examinations/{$this->visitOne->id}/labs", [])->assertForbidden();
});

it('menyimpan resep satuan, paket, dan racikan secara atomik, memvalidasi stok agregat tanpa memotong lgs_log_stok, dan mengunci setelah diproses farmasi', function () {
    Auth::signIn($this->clinician, [ClinicalExamination::MENU_LINK]);

    // 1. Uji penolakan stok agregat (satuan 6 + paket 3 + racikan 3 = 12 > stok 10)
    $this->postJson("/api/v1/examinations/{$this->visitOne->id}/prescriptions", [
        'warehouse_id' => $this->warehouse->id,
        'items' => [
            ['type' => 'satuan', 'stock_log_id' => $this->stockA->id, 'qty' => 6],
            ['type' => 'paket', 'package_id' => $this->medPackage->id, 'qty' => 1], // butuh 3 medA
            [
                'type' => 'racikan',
                'name' => 'Puyer Batuk',
                'qty' => 1,
                'ingredients' => [
                    ['stock_log_id' => $this->stockA->id, 'qty' => 3], // total medA = 12 > 10
                ],
            ],
        ],
    ])->assertStatus(422);

    // Pastikan rollback bersih
    expect(PrescriptionOrder::count())->toBe(0)
        ->and(PrescriptionOrderItem::count())->toBe(0)
        ->and(PrescriptionCompound::count())->toBe(0);

    // 2. Simpan sukses (satuan 4 + paket 1 [3 medA + 2 medB] + racikan [2 medA + 2 medB] => total medA=9 <= 10, medB=4 <= 8)
    $idempKey = 'rx-save-001';
    $payload = [
        'doctor_id' => $this->doctor->id,
        'warehouse_id' => $this->warehouse->id,
        'notes' => 'Bila demam',
        'idempotency_key' => $idempKey,
        'items' => [
            [
                'type' => 'satuan',
                'stock_log_id' => $this->stockA->id,
                'qty' => 4,
                'signa' => '3 x 1',
                'usage_rule' => 'Sesudah makan',
            ],
            [
                'type' => 'paket',
                'package_id' => $this->medPackage->id,
                'qty' => 1,
                'signa' => '2 x 1',
            ],
            [
                'type' => 'racikan',
                'name' => 'Puyer Anak',
                'qty' => 1,
                'signa' => '3 x 1',
                'ingredients' => [
                    ['stock_log_id' => $this->stockA->id, 'qty' => 2],
                    ['stock_log_id' => $this->stockB->id, 'qty' => 2],
                ],
            ],
        ],
    ];

    $created = $this->postJson("/api/v1/examinations/{$this->visitOne->id}/prescriptions", $payload)
        ->assertCreated()
        ->assertJsonPath('data.visit_id', $this->visitOne->id)
        ->assertJsonPath('data.can_edit', true)
        ->assertJsonPath('data.estimated_total', (9 * 3000) + (4 * 1200));

    $rxId = (int) $created->json('data.id');

    // Replay idempotency
    $this->postJson("/api/v1/examinations/{$this->visitOne->id}/prescriptions", $payload)
        ->assertOk()
        ->assertJsonPath('data.id', $rxId);
    expect(PrescriptionOrder::count())->toBe(1);

    // Order resep tidak memotong qty gudang secara prematur
    expect((int) $this->stockA->fresh()->qty)->toBe(10);

    // Cross-visit 404
    $this->putJson("/api/v1/examinations/{$this->visitTwo->id}/prescriptions/{$rxId}", $payload)->assertNotFound();
    $this->deleteJson("/api/v1/examinations/{$this->visitTwo->id}/prescriptions/{$rxId}")->assertNotFound();

    // Update saat masih order
    $this->putJson("/api/v1/examinations/{$this->visitOne->id}/prescriptions/{$rxId}", [
        'warehouse_id' => $this->warehouse->id,
        'items' => [
            ['type' => 'satuan', 'stock_log_id' => $this->stockB->id, 'qty' => 2, 'signa' => '1 x 1'],
        ],
    ])->assertOk()
        ->assertJsonPath('data.estimated_total', 2 * 1200);

    // Kunci ketika farmasi sudah cek
    PrescriptionOrderItem::query()->where('id_resep', $rxId)->where('status', 1)->update(['cek_farmasi' => '1']);
    $this->putJson("/api/v1/examinations/{$this->visitOne->id}/prescriptions/{$rxId}", [
        'items' => [['type' => 'satuan', 'stock_log_id' => $this->stockB->id, 'qty' => 1]],
    ])->assertStatus(422);
    $this->deleteJson("/api/v1/examinations/{$this->visitOne->id}/prescriptions/{$rxId}")->assertStatus(422);

    // Uji batal resep baru yang masih terbuka
    $openRx = $this->postJson("/api/v1/examinations/{$this->visitOne->id}/prescriptions", [
        'warehouse_id' => $this->warehouse->id,
        'items' => [['type' => 'satuan', 'stock_log_id' => $this->stockB->id, 'qty' => 1]],
    ])->assertCreated();
    $openRxId = (int) $openRx->json('data.id');
    $this->deleteJson("/api/v1/examinations/{$this->visitOne->id}/prescriptions/{$openRxId}")->assertOk();
    expect(PrescriptionOrder::find($openRxId))->toBeNull();
});

it('mengelola order laboratorium beserta ekspansi item, pemeriksaan hasil/billing, dan isolasi visit', function () {
    Auth::signIn($this->clinician, [ClinicalExamination::MENU_LINK]);

    $labPayload = [
        'doctor_id' => $this->doctor->id,
        'lab_doctor_id' => $this->doctor->id,
        'laboran_id' => $this->laboran->id,
        'notes' => 'Cito',
        'idempotency_key' => 'lab-001',
        'items' => [
            ['group_id' => $this->labGroup->id],
        ],
    ];

    $created = $this->postJson("/api/v1/examinations/{$this->visitOne->id}/labs", $labPayload)
        ->assertCreated()
        ->assertJsonPath('data.estimated_total', 80000)
        ->assertJsonPath('data.can_edit', true)
        ->assertJsonCount(2, 'data.items');

    $labId = (int) $created->json('data.id');

    // Replay
    $this->postJson("/api/v1/examinations/{$this->visitOne->id}/labs", $labPayload)
        ->assertOk()
        ->assertJsonPath('data.id', $labId);

    // Cross-visit 404
    $this->deleteJson("/api/v1/examinations/{$this->visitTwo->id}/labs/{$labId}")->assertNotFound();

    // Update ke item tunggal
    $this->putJson("/api/v1/examinations/{$this->visitOne->id}/labs/{$labId}", [
        'doctor_id' => $this->doctor->id,
        'items' => [['item_id' => $this->labItemHb->id, 'note' => 'Cek Hb']],
    ])->assertOk()
        ->assertJsonCount(1, 'data.items')
        ->assertJsonPath('data.items.0.item_name', 'Hemoglobin');

    // Masuk detail pemeriksaan & hasil tercatat -> terkunci
    DB::table('trx_lab_detail_pemeriksaan')
        ->where('id_trx_lab', $labId)
        ->where('status', 1)
        ->update(['hasil' => '13.5']);

    $this->putJson("/api/v1/examinations/{$this->visitOne->id}/labs/{$labId}", $labPayload)->assertStatus(422);
    $this->deleteJson("/api/v1/examinations/{$this->visitOne->id}/labs/{$labId}")->assertStatus(422);

    // Cancel order baru yang masih proses
    $openLab = $this->postJson("/api/v1/examinations/{$this->visitOne->id}/labs", [
        'doctor_id' => $this->doctor->id,
        'items' => [['group_id' => $this->labGroup->id]],
    ])->assertCreated();
    $openLabId = (int) $openLab->json('data.id');
    $this->deleteJson("/api/v1/examinations/{$this->visitOne->id}/labs/{$openLabId}")->assertOk();
    expect(LabOrder::find($openLabId))->toBeNull();
});

it('mengelola order radiologi beserta tarif server, kunci interpretasi/billing, dan isolasi visit', function () {
    Auth::signIn($this->clinician, [ClinicalExamination::MENU_LINK]);

    $radPayload = [
        'doctor_id' => $this->doctor->id,
        'notes' => 'Umum/Residen',
        'idempotency_key' => 'rad-001',
        'items' => [
            ['group_id' => $this->radGroup->id, 'note' => 'PA berdiri'],
        ],
    ];

    $created = $this->postJson("/api/v1/examinations/{$this->visitOne->id}/radiologies", $radPayload)
        ->assertCreated()
        ->assertJsonPath('data.estimated_total', 150000)
        ->assertJsonPath('data.can_edit', true)
        ->assertJsonCount(1, 'data.items');

    $radId = (int) $created->json('data.id');

    // Detail visit juga mengembalikan ketiganya + persistensi reload
    $detail = $this->getJson("/api/v1/examinations/{$this->visitOne->id}")->assertOk();
    expect($detail->json('data.radiology_orders.0.id'))->toBe($radId);

    // Cross-visit 404
    $this->putJson("/api/v1/examinations/{$this->visitTwo->id}/radiologies/{$radId}", $radPayload)->assertNotFound();

    // Kunci ketika interpretasi = 1
    DB::table('trx_rad_detail')
        ->where('id_trx_rad', $radId)
        ->where('status', '1')
        ->update(['interpretasi' => 1]);
    $this->deleteJson("/api/v1/examinations/{$this->visitOne->id}/radiologies/{$radId}")->assertStatus(422);

    // Kunci oleh billing LAB/RAD
    $openRad = $this->postJson("/api/v1/examinations/{$this->visitOne->id}/radiologies", [
        'doctor_id' => $this->doctor->id,
        'items' => [['group_id' => $this->radGroup->id]],
    ])->assertCreated();
    $openRadId = (int) $openRad->json('data.id');

    BillingDetail::create([
        'id_visit' => $this->visitOne->id,
        'jenis' => 'RAD',
        'ref_id' => $this->radGroup->id,
        'jumlah_item' => 1,
        'harga' => 150000,
        'total' => 150000,
        'sub_total' => 150000,
        'status' => 1,
    ]);
    $this->deleteJson("/api/v1/examinations/{$this->visitOne->id}/radiologies/{$openRadId}")->assertStatus(422);

    BillingDetail::query()->where('id_visit', $this->visitOne->id)->delete();
    $this->deleteJson("/api/v1/examinations/{$this->visitOne->id}/radiologies/{$openRadId}")->assertOk();
    expect(RadiologyOrder::find($openRadId))->toBeNull();
});
