<?php

use App\Enums\ActiveFlag;
use App\Enums\GuarantorType;
use App\Enums\PolyclinicServiceType;
use App\Models\Admission\Admission;
use App\Models\Admission\Queue;
use App\Models\Admission\Visit;
use App\Models\Billing\Billing;
use App\Models\Billing\BillingDetail;
use App\Models\Billing\BillingDetailDiscount;
use App\Models\Examination\LabOrder;
use App\Models\Examination\LabOrderItem;
use App\Models\Examination\PrescriptionOrder;
use App\Models\Examination\PrescriptionOrderItem;
use App\Models\Examination\ProcedureOrder;
use App\Models\Examination\RadiologyOrder;
use App\Models\Examination\RadiologyOrderItem;
use App\Models\Logistics\Invoice;
use App\Models\Logistics\InvoiceDetail;
use App\Models\Logistics\StockLog;
use App\Models\MasterData\Doctor;
use App\Models\MasterData\Guarantor;
use App\Models\MasterData\LaboratoryCategory;
use App\Models\MasterData\LaboratoryGroup;
use App\Models\MasterData\LaboratoryItem;
use App\Models\MasterData\MasterPersonIndex;
use App\Models\MasterData\MedicalProcedure;
use App\Models\MasterData\MedicalProcedureTariffComponent;
use App\Models\MasterData\Medicine;
use App\Models\MasterData\MedicineCategory;
use App\Models\MasterData\MedicineUnit;
use App\Models\MasterData\Polyclinic;
use App\Models\MasterData\ProcedureCategory;
use App\Models\MasterData\RadiologyCategory;
use App\Models\MasterData\RadiologyGroup;
use App\Models\MasterData\RadiologyType;
use App\Models\MasterData\Specialization;
use App\Models\MasterData\Supplier;
use App\Models\MasterData\TariffComponent;
use App\Models\MasterData\TariffType;
use App\Models\MasterData\TariffTypeComponent;
use App\Models\MasterData\Warehouse;
use App\Models\Registration\Patient;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\Support\Auth;

beforeEach(function () {
    $this->cashier = User::factory()->create();

    $this->umum = Guarantor::create([
        'jenis_asuransi' => 'UMUM',
        'pemerintah' => false,
        'type' => GuarantorType::Umum,
        'id_inacbg' => '',
        'kode' => 'UMUM',
        'status' => 1,
    ]);

    $this->bpjs = Guarantor::create([
        'jenis_asuransi' => 'BPJS Kesehatan',
        'pemerintah' => true,
        'type' => GuarantorType::Bpjs,
        'id_inacbg' => '3',
        'kode' => 'BPJS',
        'status' => 1,
    ]);

    $this->polyUmum = Polyclinic::create([
        'kode' => 'POLI-UMUM',
        'nama' => 'Poliklinik Umum',
        'jenis' => PolyclinicServiceType::RawatJalan,
        'tampil' => true,
        'status' => ActiveFlag::Active,
    ]);

    $this->polyGigi = Polyclinic::create([
        'kode' => 'POLI-GIGI',
        'nama' => 'Poliklinik Gigi',
        'jenis' => PolyclinicServiceType::RawatJalan,
        'tampil' => true,
        'status' => ActiveFlag::Active,
    ]);

    $spec = Specialization::create([
        'kode' => 'PD',
        'nama_spesialisasi' => 'Penyakit Dalam',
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
        'no_str' => 'STR-BILL-01',
        'status' => ActiveFlag::Active,
    ]);

    $personOne = MasterPersonIndex::create([
        'nama' => 'Budi Santoso',
        'no_ktp' => '3174012004860001',
        'gender' => 'L',
        'tgl_lahir' => '1990-05-12',
        'no_hp' => '08190000001',
        'status' => ActiveFlag::Active,
    ]);

    $this->patientOne = Patient::create([
        'id_mpi' => $personOne->id,
        'no_rm' => '00-01-23-45',
        'id_jenis_asuransi' => $this->umum->id,
        'status' => ActiveFlag::Active,
    ]);

    $this->admissionOne = Admission::create([
        'id_pasien' => $this->patientOne->id,
        'id_jenis_asuransi' => $this->umum->id,
        'waktu_admisi' => '2026-12-10 08:30:00',
        'cara_masuk' => 'poliklinik',
        'status' => ActiveFlag::Active,
        'created_at' => '2026-12-10 08:30:00',
    ]);

    $this->visitOne = Visit::create([
        'id_admisi' => $this->admissionOne->id,
        'id_poliklinik' => $this->polyUmum->id,
        'id_dokter' => $this->doctor->id,
        'order_visum' => 'tidak',
        'rujukan_internal' => '',
        'id_poliklinik_previous' => 0,
        'id_perawat' => 0,
        'id_user_triase' => 0,
        'id_dpjp_residen' => 0,
        'status_dilayani' => 'Ya',
        'cek_farmasi' => 'Ya',
        'cek_lunas_visit' => 'belum bayar',
        'status' => 1,
        'created_at' => '2026-12-10 08:30:00',
    ]);

    Queue::create([
        'id_poliklinik' => $this->polyUmum->id,
        'no_rm' => $this->patientOne->no_rm,
        'id_dokter' => $this->doctor->id,
        'no_antrian' => 'A-001',
        'tanggal' => '2026-12-10',
        'id_admisi' => $this->admissionOne->id,
        'id_visit' => $this->visitOne->id,
        'dilayani' => '1',
        'status_panggil' => '0',
        'status' => ActiveFlag::Active,
        'created_at' => '2026-12-10 08:30:00',
    ]);

    // Kunjungan kedua di poli & penjamin berbeda untuk filter & pemisahan visit
    $personTwo = MasterPersonIndex::create([
        'nama' => 'Siti Aminah',
        'no_ktp' => '3174012004860099',
        'gender' => 'P',
        'tgl_lahir' => '1993-01-10',
        'no_hp' => '08190000002',
        'status' => ActiveFlag::Active,
    ]);

    $this->patientTwo = Patient::create([
        'id_mpi' => $personTwo->id,
        'no_rm' => '00-09-88-77',
        'id_jenis_asuransi' => $this->bpjs->id,
        'status' => ActiveFlag::Active,
    ]);

    $this->admissionTwo = Admission::create([
        'id_pasien' => $this->patientTwo->id,
        'id_jenis_asuransi' => $this->bpjs->id,
        'waktu_admisi' => '2026-12-11 09:15:00',
        'cara_masuk' => 'poliklinik',
        'status' => ActiveFlag::Active,
        'created_at' => '2026-12-11 09:15:00',
    ]);

    $this->visitTwo = Visit::create([
        'id_admisi' => $this->admissionTwo->id,
        'id_poliklinik' => $this->polyGigi->id,
        'id_dokter' => $this->doctor->id,
        'order_visum' => 'tidak',
        'rujukan_internal' => '',
        'id_poliklinik_previous' => 0,
        'id_perawat' => 0,
        'id_user_triase' => 0,
        'id_dpjp_residen' => 0,
        'status_dilayani' => 'Proses',
        'cek_farmasi' => 'Tidak',
        'cek_lunas_visit' => 'belum bayar',
        'status' => 1,
        'created_at' => '2026-12-11 09:15:00',
    ]);

    Queue::create([
        'id_poliklinik' => $this->polyGigi->id,
        'no_rm' => $this->patientTwo->no_rm,
        'id_dokter' => $this->doctor->id,
        'no_antrian' => 'B-002',
        'tanggal' => '2026-12-11',
        'id_admisi' => $this->admissionTwo->id,
        'id_visit' => $this->visitTwo->id,
        'dilayani' => '1',
        'status_panggil' => '0',
        'status' => ActiveFlag::Active,
        'created_at' => '2026-12-11 09:15:00',
    ]);
});

it('mewajibkan login dan izin modul billing tanpa memperluas akses CRUD master data', function () {
    $this->getJson('/api/v1/billings')->assertUnauthorized();

    Auth::signIn($this->cashier, [Admission::MENU_LINK]);
    $this->getJson('/api/v1/billings')->assertForbidden();
    $this->getJson("/api/v1/billings/{$this->visitOne->id}")->assertForbidden();

    Auth::signIn($this->cashier, [Billing::MENU_LINK]);
    $this->getJson('/api/v1/billings')->assertOk()
        ->assertJsonPath('meta.read_only_mode', false)
        ->assertJsonPath('meta.payment_enabled', true);
    $this->getJson("/api/v1/billings/{$this->visitOne->id}")->assertOk();

    // Lookup filter dropdown harus bisa diakses modul billing tanpa membuka CRUD Master Data
    $this->getJson('/api/v1/lookups/polyclinics')->assertOk();
    $this->getJson('/api/v1/lookups/guarantors')->assertOk();

    $this->getJson('/api/v1/master-data/polyclinics')->assertForbidden();
    $this->getJson('/api/v1/master-data/guarantors')->assertForbidden();
    $this->getJson('/api/v1/examinations')->assertForbidden();
});

it('memakai visit_id sebagai ID detail, memfilter daftar, dan mengembalikan 404 untuk ID salah atau admisi batal', function () {
    $cancelledAdmission = Admission::create([
        'id_pasien' => $this->patientOne->id,
        'id_jenis_asuransi' => $this->umum->id,
        'waktu_admisi' => '2026-12-11 10:00:00',
        'cara_masuk' => 'poliklinik',
        'status' => ActiveFlag::Inactive,
        'created_at' => '2026-12-11 10:00:00',
    ]);
    $cancelledVisit = Visit::create([
        'id_admisi' => $cancelledAdmission->id,
        'id_poliklinik' => $this->polyUmum->id,
        'id_dokter' => $this->doctor->id,
        'order_visum' => 'tidak',
        'rujukan_internal' => '',
        'id_poliklinik_previous' => 0,
        'id_perawat' => 0,
        'id_user_triase' => 0,
        'id_dpjp_residen' => 0,
        'status_dilayani' => 'Tidak',
        'status' => 1,
        'created_at' => '2026-12-11 10:00:00',
    ]);

    Billing::create([
        'id_admisi' => $this->admissionOne->id,
        'id_visit' => $this->visitOne->id,
        'no_invoice' => 'INV-20261210-001',
        'status_lunas' => 'kurang bayar',
        'status' => '1',
        'created_at' => '2026-12-10 09:00:00',
    ]);

    Auth::signIn($this->cashier, [Billing::MENU_LINK]);

    $this->getJson('/api/v1/billings/999999')->assertNotFound();
    $this->getJson("/api/v1/billings/{$cancelledVisit->id}")->assertNotFound();

    // Pencarian by RM tanpa strip & by no_invoice & filter penjamin/poliklinik
    $rmRes = $this->getJson('/api/v1/billings?q=00012345')->assertOk();
    expect($rmRes->json('data'))->toHaveCount(1)
        ->and($rmRes->json('data.0.id'))->toBe($this->visitOne->id)
        ->and($rmRes->json('data.0.visit_id'))->toBe($this->visitOne->id)
        ->and($rmRes->json('data.0.detail_key'))->toBe('visit_id');

    $invRes = $this->getJson('/api/v1/billings?q=INV-20261210-001')->assertOk();
    expect($invRes->json('data'))->toHaveCount(1)
        ->and($invRes->json('data.0.visit_id'))->toBe($this->visitOne->id);

    $bpjsRes = $this->getJson('/api/v1/billings?guarantor=BPJS+Kesehatan&polyclinic=Poliklinik+Gigi')->assertOk();
    expect($bpjsRes->json('data'))->toHaveCount(1)
        ->and($bpjsRes->json('data.0.visit_id'))->toBe($this->visitTwo->id);
});

it('merekonsiliasi tindakan, resep, lab, rad, trx_billing_detail, dan trx_billing_detail_diskon tanpa menghitung ganda', function () {
    // Master Tindakan + Komponen Jaspel
    $procCat = ProcedureCategory::create([
        'kode' => 'KGA',
        'nama' => 'Poliklinik',
        'deskripsi' => 'Tindakan Poliklinik',
        'status' => 1,
    ]);
    $tariffType = TariffType::create([
        'kode' => 'REG',
        'nama' => 'Reguler',
        'deskripsi' => 'Tarif Reguler',
        'status' => 1,
    ]);
    $jaspelComp = TariffComponent::create([
        'kode' => 'jaspel',
        'nama' => 'Jaspel',
        'deskripsi' => 'Jasa Pelayanan',
        'status' => ActiveFlag::Active,
    ]);
    $mapTypeComp = TariffTypeComponent::create([
        'id_jenis_tarif' => $tariffType->id,
        'id_komponen' => $jaspelComp->id,
        'persen' => 40,
        'status' => ActiveFlag::Active,
    ]);

    $procBilled = MedicalProcedure::create([
        'id_jenis_tarif' => $tariffType->id,
        'id_kategori' => $procCat->id,
        'kode' => 'TDK-01',
        'nama' => 'Konsultasi Dokter',
        'harga' => 50000,
        'status' => '1',
    ]);
    MedicalProcedureTariffComponent::create([
        'id_tarif_tindakan' => $procBilled->id,
        'id_map_jenis_tarif_komponen' => $mapTypeComp->id,
        'harga' => 20000,
        'status' => '1',
    ]);

    $procUnbilled = MedicalProcedure::create([
        'id_jenis_tarif' => $tariffType->id,
        'id_kategori' => $procCat->id,
        'kode' => 'TDK-02',
        'nama' => 'Nebulizer',
        'harga' => 40000,
        'status' => '1',
    ]);

    // Master Lab
    $labCat = LaboratoryCategory::create(['nama' => 'Hematologi', 'status' => '1']);
    $labGroupBilled = LaboratoryGroup::create([
        'nama' => 'Darah Rutin',
        'id_kategori_lab' => $labCat->id,
        'harga' => 75000,
        'diskon' => 0,
        'harga_jaspel' => 15000,
        'status' => '1',
    ]);
    $labGroupUnbilled = LaboratoryGroup::create([
        'nama' => 'Gula Darah Puasa',
        'id_kategori_lab' => $labCat->id,
        'harga' => 30000,
        'diskon' => 5000,
        'harga_jaspel' => 6000,
        'status' => '1',
    ]);
    $labItem1 = LaboratoryItem::create(['nama' => 'Hemoglobin', 'satuan' => 'g/dL', 'status' => '1']);
    $labItem2 = LaboratoryItem::create(['nama' => 'Leukosit', 'satuan' => '/uL', 'status' => '1']);
    $labItem3 = LaboratoryItem::create(['nama' => 'Glukosa Puasa', 'satuan' => 'mg/dL', 'status' => '1']);

    // Master Radiologi
    $radCat = RadiologyCategory::create(['nama' => 'Konvensional', 'status' => 1]);
    $radType = RadiologyType::create(['nama' => 'X-Ray', 'status' => 1]);
    $radGroupBilled = RadiologyGroup::create([
        'id_kategori_rad' => $radCat->id,
        'id_tipe_rad' => $radType->id,
        'nama' => 'Thorax PA',
        'harga' => 120000,
        'harga_interpretasi' => 35000,
        'status' => 1,
    ]);
    $radGroupUnbilled = RadiologyGroup::create([
        'id_kategori_rad' => $radCat->id,
        'id_tipe_rad' => $radType->id,
        'nama' => 'Foto Manus',
        'harga' => 85000,
        'harga_interpretasi' => 25000,
        'status' => 1,
    ]);

    // Master Obat + Stok
    $medCat = MedicineCategory::create(['nama' => 'Antibiotik', 'deskripsi' => 'Kategori Antibiotik', 'status' => '1']);
    $medUnit = MedicineUnit::create(['nama' => 'Tablet', 'deskripsi' => 'Bentuk Tablet', 'status' => '1']);
    $med = Medicine::create([
        'id_kategori_obat' => $medCat->id,
        'id_satuan_obat' => $medUnit->id,
        'kode' => 'OBT-001',
        'nama' => 'Amoxicillin 500 mg',
        'status' => '1',
    ]);
    $supplier = Supplier::create([
        'nama' => 'PT Kimia Farma',
        'telp' => '0215550101',
        'alamat' => 'Jl. Budi Utomo No. 1',
        'status' => 1,
    ]);
    $warehouse = Warehouse::create([
        'kode' => 'GDG-APT',
        'nama' => 'Apotek Rawat Jalan',
        'deskripsi' => 'Depo Rawat Jalan',
        'status' => ActiveFlag::Active,
    ]);
    $invoice = Invoice::create([
        'nomor' => 'FAK-001',
        'id_supplier' => $supplier->id,
        'tanggal' => '2026-12-01',
        'jumlah' => 100000,
        'diskon' => 0,
        'ppn' => 0,
        'total' => 100000,
        'jatuh_tempo' => '2026-12-31',
        'status' => 1,
    ]);
    $invDetail = InvoiceDetail::create([
        'id_lgs_faktur' => $invoice->id,
        'id_obat' => $med->id,
        'qty' => 100,
        'harga_beli' => 1000,
        'ed' => '2028-12-31',
        'batch' => 'BATCH-01',
        'status' => 1,
    ]);
    $stockLog = StockLog::create([
        'id_lgs_faktur_detail' => $invDetail->id,
        'id_gudang' => $warehouse->id,
        'qty' => 100,
        'tanggal_transaksi' => '2026-12-01 00:00:00',
        'harga_jual' => 3000,
        'status' => 1,
    ]);

    // Transaksi sumber di visitOne
    $trxProc1 = ProcedureOrder::create([
        'id_visit' => $this->visitOne->id,
        'id_tindakan' => $procBilled->id,
        'qty' => 1,
        'diskon' => 0,
        'group' => 'umum',
    ]);
    ProcedureOrder::create([
        'id_visit' => $this->visitOne->id,
        'id_tindakan' => $procUnbilled->id,
        'qty' => 2,
        'diskon' => 5000,
        'group' => 'umum',
    ]);

    $trxLabBilled = LabOrder::create([
        'id_visit' => $this->visitOne->id,
        'status_pemeriksaan' => 'selesai',
    ]);
    LabOrderItem::create([
        'id_trx_lab' => $trxLabBilled->id,
        'id_grup_lab' => $labGroupBilled->id,
        'id_item_lab' => $labItem1->id,
        'nama_grup_lab' => 'Darah Rutin',
    ]);
    LabOrderItem::create([
        'id_trx_lab' => $trxLabBilled->id,
        'id_grup_lab' => $labGroupBilled->id,
        'id_item_lab' => $labItem2->id,
        'nama_grup_lab' => 'Darah Rutin',
    ]);

    // Order lab kedua belum masuk billing detail -> 2 item satu grup terhitung 1 tarif grup (30000 - 5000 diskon = 25000)
    $trxLabUnbilled = LabOrder::create([
        'id_visit' => $this->visitOne->id,
        'status_pemeriksaan' => 'proses',
    ]);
    LabOrderItem::create([
        'id_trx_lab' => $trxLabUnbilled->id,
        'id_grup_lab' => $labGroupUnbilled->id,
        'id_item_lab' => $labItem3->id,
        'nama_grup_lab' => 'Gula Darah Puasa',
    ]);

    $trxRad = RadiologyOrder::create(['id_visit' => $this->visitOne->id]);
    $radDetailBilled = RadiologyOrderItem::create([
        'id_trx_rad' => $trxRad->id,
        'id_grup_rad' => $radGroupBilled->id,
        'keterangan' => 'Thorax PA',
    ]);
    RadiologyOrderItem::create([
        'id_trx_rad' => $trxRad->id,
        'id_grup_rad' => $radGroupUnbilled->id,
        'keterangan' => 'Foto Manus',
    ]);

    $rxBilled = PrescriptionOrder::create(['id_visit' => $this->visitOne->id, 'penyerahan_obat' => 'Sudah']);
    PrescriptionOrderItem::create([
        'id_resep' => $rxBilled->id,
        'id_lgs_log_stok' => $stockLog->id,
        'jml_item' => 10,
    ]);
    $rxUnbilled = PrescriptionOrder::create(['id_visit' => $this->visitOne->id, 'penyerahan_obat' => 'Belum']);
    PrescriptionOrderItem::create([
        'id_resep' => $rxUnbilled->id,
        'id_lgs_log_stok' => $stockLog->id,
        'jml_item' => 4,
    ]);

    // Header billing + detail yang sudah tercatat (meng-cover proc1, lab1, radDetailBilled, rxBilled)
    $billing = Billing::create([
        'id_admisi' => $this->admissionOne->id,
        'id_visit' => $this->visitOne->id,
        'no_invoice' => 'INV-RJ-0001',
        'tgl_transaksi' => '2026-12-10',
        'diskon' => 10000,
        'bayar' => 50000,
        'kembali' => 0,
        'total_bayar' => 50000,
        'status_lunas' => 'kurang bayar',
        'status' => '1',
    ]);

    $diskonRecord = BillingDetailDiscount::create([
        'id_billing' => $billing->id,
        'diskon_total' => 10000,
        'harga_total' => 275000,
        'total_bayar' => 50000,
        'sisa_bayar' => 215000,
        'checklist_ke' => 1,
        'cara_bayar' => 'cash',
        'no_invoice' => 'INV-RJ-0001',
    ]);

    $bdTdk = BillingDetail::create([
        'id_billing' => $billing->id,
        'id_visit' => $this->visitOne->id,
        'jenis' => 'TDK',
        'ref_id' => $procBilled->id,
        'ref_id_trx_tindakan' => $trxProc1->id,
        'id_billing_detail_diskon' => $diskonRecord->id,
        'kode' => 'TDK-01',
        'nama' => 'Konsultasi Dokter',
        'harga' => 50000,
        'jumlah_item' => 1,
        'total' => 50000,
        'diskon' => 0,
        'sub_total' => 50000,
        'status_lunas' => 'sudah bayar',
    ]);
    $bdLab = BillingDetail::create([
        'id_billing' => $billing->id,
        'id_visit' => $this->visitOne->id,
        'jenis' => 'LAB',
        'ref_id' => $labGroupBilled->id,
        'ref_id_trx_lab' => $trxLabBilled->id,
        'nama' => 'Darah Rutin',
        'harga' => 75000,
        'jumlah_item' => 1,
        'total' => 75000,
        'diskon' => 0,
        'sub_total' => 75000,
        'status_lunas' => 'belum bayar',
    ]);
    $bdRad = BillingDetail::create([
        'id_billing' => $billing->id,
        'id_visit' => $this->visitOne->id,
        'jenis' => 'RAD',
        'ref_id' => $radDetailBilled->id,
        'nama' => 'Thorax PA',
        'harga' => 120000,
        'jumlah_item' => 1,
        'total' => 120000,
        'diskon' => 0,
        'sub_total' => 120000,
        'status_lunas' => 'belum bayar',
    ]);
    BillingDetail::create([
        'id_billing' => $billing->id,
        'id_visit' => $this->visitOne->id,
        'jenis' => 'OBT',
        'ref_id' => $med->id,
        'id_trx_resep' => $rxBilled->id,
        'nama' => 'Amoxicillin 500 mg',
        'harga' => 3000,
        'jumlah_item' => 10,
        'total' => 30000,
        'diskon' => 0,
        'sub_total' => 30000,
        'status_lunas' => 'belum bayar',
    ]);
    $bdAdm = BillingDetail::create([
        'id_billing' => $billing->id,
        'id_visit' => $this->visitOne->id,
        'jenis' => 'ADM',
        'ref_id' => 1724,
        'kode' => 'ADM-01',
        'nama' => 'Administrasi Pasien Baru',
        'harga' => 10000,
        'jumlah_item' => 1,
        'total' => 10000,
        'diskon' => 0,
        'sub_total' => 10000,
        'status_lunas' => 'sudah bayar',
    ]);

    // Verifikasi trigger INSERTJASPELTDK di MySQL 5.7
    if (DB::connection()->getDriverName() === 'mysql') {
        expect($bdTdk->fresh()->harga_jaspel)->toBe(20000)
            ->and($bdLab->fresh()->harga_jaspel)->toBe(15000)
            ->and($bdRad->fresh()->harga_jaspel)->toBe(35000)
            ->and($bdAdm->fresh()->harga_jaspel)->toBe(0);
    }

    Auth::signIn($this->cashier, [Billing::MENU_LINK]);

    // Total rincian yang harus terekonsiliasi:
    // Billed details: 50.000 (TDK) + 75.000 (LAB) + 120.000 (RAD) + 30.000 (OBT) + 10.000 (ADM) = 285.000
    // Unbilled sources:
    // - Nebulizer 2 * 40.000 - 5.000 diskon = 75.000
    // - Gula Darah Puasa 30.000 - 5.000 diskon = 25.000
    // - Foto Manus = 85.000
    // - Resep unbilled 4 * 3.000 (lgs_log_stok.harga_jual) = 12.000
    // Expected verified_subtotal = 285.000 + 75.000 + 25.000 + 85.000 + 12.000 = 482.000
    // Expected item_count = 5 billed + 4 unbilled = 9 (bukan 13 karena 4 sumber sudah masuk billing_detail tidak terhitung ganda!)
    // Expected remaining_balance = 482.000 - 10.000 diskon - 50.000 bayar = 422.000
    $detailRes = $this->getJson("/api/v1/billings/{$this->visitOne->id}")->assertOk();

    $data = $detailRes->json('data');
    expect($data['visit_id'])->toBe($this->visitOne->id)
        ->and($data['billing_id'])->toBe($billing->id)
        ->and($data['verified_subtotal'])->toBe(482000)
        ->and($data['recorded_discount'])->toBe(10000)
        ->and($data['paid_amount'])->toBe(50000)
        ->and($data['remaining_balance'])->toBe(422000)
        ->and($data['item_count'])->toBe(9)
        ->and($data['unpriced_item_count'])->toBe(0)
        ->and($data['read_only_mode'])->toBeFalse()
        ->and($data['payment_enabled'])->toBeTrue()
        ->and($data['reconciliation']['billed_detail_count'])->toBe(5)
        ->and($data['reconciliation']['unbilled_source_count'])->toBe(4)
        ->and($data['reconciliation']['total_matches_details'])->toBeTrue()
        ->and($data['reconciliation']['discount_record_count'])->toBe(1)
        ->and($data['discount_records'])->toHaveCount(1);

    $itemSum = collect($data['items'])->sum('subtotal');
    expect($itemSum)->toBe($data['verified_subtotal']);

    // Visit 2 tetap kosong itemnya (tidak bocor antar kunjungan)
    $this->getJson("/api/v1/billings/{$this->visitTwo->id}")
        ->assertOk()
        ->assertJsonPath('data.verified_subtotal', 0)
        ->assertJsonPath('data.item_count', 0);
});
