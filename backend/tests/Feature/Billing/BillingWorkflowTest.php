<?php

use App\Enums\ActiveFlag;
use App\Enums\GuarantorType;
use App\Enums\PolyclinicServiceType;
use App\Models\Access\UserGroup;
use App\Models\Admission\Admission;
use App\Models\Admission\Queue;
use App\Models\Admission\Visit;
use App\Models\Billing\Billing;
use App\Models\Billing\BillingAuditLog;
use App\Models\Billing\BillingDetail;
use App\Models\Billing\BillingDetailDiscount;
use App\Models\Billing\BillingItemLink;
use App\Models\Billing\BillingPayment;
use App\Models\Billing\BillingVisitState;
use App\Models\Examination\ClinicalExamination;
use App\Models\Examination\LabOrder;
use App\Models\Examination\LabOrderItem;
use App\Models\Examination\PatientDiagnosis;
use App\Models\Examination\PrescriptionOrder;
use App\Models\Examination\PrescriptionOrderItem;
use App\Models\Examination\ProcedureOrder;
use App\Models\Logistics\Invoice;
use App\Models\Logistics\InvoiceDetail;
use App\Models\Logistics\StockLog;
use App\Models\MasterData\Doctor;
use App\Models\MasterData\Employee;
use App\Models\MasterData\FollowUpHandling;
use App\Models\MasterData\Guarantor;
use App\Models\MasterData\Icd10Code;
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
use App\Models\MasterData\Position;
use App\Models\MasterData\ProcedureCategory;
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
    $cashierPos = Position::create([
        'kode' => 'KSR',
        'jabatan' => 'Kasir Utama',
        'deskripsi' => 'Kasir Keuangan',
        'status' => ActiveFlag::Active,
    ]);
    $cashierEmp = Employee::create([
        'id_mpi' => MasterPersonIndex::create([
            'nama' => 'Kasir Utama',
            'no_hp' => '0811000001',
            'status' => ActiveFlag::Active,
        ])->id,
        'nip' => 'KSR-001',
        'id_jabatan' => $cashierPos->id,
        'status' => ActiveFlag::Active,
    ]);
    $this->cashier = User::factory()->create([
        'id_pegawai' => $cashierEmp->id,
        'nama' => 'Kasir Utama',
    ]);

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

    $this->polyRanap = Polyclinic::create([
        'kode' => 'POLI-RANAP',
        'nama' => 'Bangsal Rawat Inap',
        'jenis' => PolyclinicServiceType::RawatInap,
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
        'no_str' => 'STR-WF-01',
        'status' => ActiveFlag::Active,
    ]);

    $p1 = MasterPersonIndex::create([
        'nama' => 'Ani Kusuma',
        'no_ktp' => '3174012004860111',
        'gender' => 'P',
        'tgl_lahir' => '1991-02-14',
        'no_hp' => '08190000111',
        'status' => ActiveFlag::Active,
    ]);
    $this->patientOne = Patient::create([
        'id_mpi' => $p1->id,
        'no_rm' => '00-11-22-33',
        'id_jenis_asuransi' => $this->umum->id,
        'status' => ActiveFlag::Active,
    ]);
    $this->admissionOne = Admission::create([
        'id_pasien' => $this->patientOne->id,
        'id_jenis_asuransi' => $this->umum->id,
        'waktu_admisi' => '2026-12-11 08:00:00',
        'cara_masuk' => 'poliklinik',
        'status' => ActiveFlag::Active,
        'created_at' => '2026-12-11 08:00:00',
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
        'created_at' => '2026-12-11 08:00:00',
    ]);
    Queue::create([
        'id_poliklinik' => $this->polyUmum->id,
        'no_rm' => $this->patientOne->no_rm,
        'id_dokter' => $this->doctor->id,
        'no_antrian' => 'A-010',
        'tanggal' => '2026-12-11',
        'id_admisi' => $this->admissionOne->id,
        'id_visit' => $this->visitOne->id,
        'dilayani' => '1',
        'status_panggil' => '0',
        'status' => ActiveFlag::Active,
        'created_at' => '2026-12-11 08:00:00',
    ]);

    $p2 = MasterPersonIndex::create([
        'nama' => 'Bambang Wijaya',
        'no_ktp' => '3174012004860222',
        'gender' => 'L',
        'tgl_lahir' => '1988-08-19',
        'no_hp' => '08190000222',
        'status' => ActiveFlag::Active,
    ]);
    $this->patientTwo = Patient::create([
        'id_mpi' => $p2->id,
        'no_rm' => '00-44-55-66',
        'id_jenis_asuransi' => $this->bpjs->id,
        'status' => ActiveFlag::Active,
    ]);
    $this->admissionTwo = Admission::create([
        'id_pasien' => $this->patientTwo->id,
        'id_jenis_asuransi' => $this->bpjs->id,
        'waktu_admisi' => '2026-12-11 09:00:00',
        'cara_masuk' => 'poliklinik',
        'status' => ActiveFlag::Active,
        'created_at' => '2026-12-11 09:00:00',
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
        'created_at' => '2026-12-11 09:00:00',
    ]);
    Queue::create([
        'id_poliklinik' => $this->polyGigi->id,
        'no_rm' => $this->patientTwo->no_rm,
        'id_dokter' => $this->doctor->id,
        'no_antrian' => 'B-020',
        'tanggal' => '2026-12-11',
        'id_admisi' => $this->admissionTwo->id,
        'id_visit' => $this->visitTwo->id,
        'dilayani' => '1',
        'status_panggil' => '0',
        'status' => ActiveFlag::Active,
        'created_at' => '2026-12-11 09:00:00',
    ]);

    // Kunjungan Non-Rawat-Jalan (Rawat Inap) harus keluar dari cakupan Billing Rawat Jalan
    $ranapAdm = Admission::create([
        'id_pasien' => $this->patientTwo->id,
        'id_jenis_asuransi' => $this->umum->id,
        'waktu_admisi' => '2026-12-11 10:00:00',
        'cara_masuk' => 'poliklinik',
        'status' => ActiveFlag::Active,
        'created_at' => '2026-12-11 10:00:00',
    ]);
    $this->ranapVisit = Visit::create([
        'id_admisi' => $ranapAdm->id,
        'id_poliklinik' => $this->polyRanap->id,
        'id_dokter' => $this->doctor->id,
        'order_visum' => 'tidak',
        'rujukan_internal' => '',
        'id_poliklinik_previous' => 0,
        'id_perawat' => 0,
        'id_user_triase' => 0,
        'id_dpjp_residen' => 0,
        'status_dilayani' => 'Proses',
        'status' => 1,
        'created_at' => '2026-12-11 10:00:00',
    ]);
});

it('memperbaiki sort kolom join MySQL 3065, cakupan Rawat Jalan, pengelompokan BPJS, dan paritas filter status', function () {
    // Tambahkan antrean kedua di visitOne untuk menguji tidak ada baris ganda tanpa DISTINCT
    Queue::create([
        'id_poliklinik' => $this->polyUmum->id,
        'no_rm' => $this->patientOne->no_rm,
        'id_dokter' => $this->doctor->id,
        'no_antrian' => 'A-011',
        'tanggal' => '2026-12-11',
        'id_admisi' => $this->admissionOne->id,
        'id_visit' => $this->visitOne->id,
        'dilayani' => '1',
        'status_panggil' => '0',
        'status' => ActiveFlag::Active,
        'created_at' => '2026-12-11 08:15:00',
    ]);

    Auth::signIn($this->cashier, [Billing::MENU_LINK]);

    foreach (['antrian', 'waktu', 'nama', 'klinik', 'exam_status', 'pharmacy_status', 'payment_status', 'id'] as $sortKey) {
        foreach (['asc', 'desc'] as $dir) {
            $res = $this->getJson("/api/v1/billings?sort={$sortKey}&direction={$dir}&per_page=10")->assertOk();
            $visitIds = collect($res->json('data'))->pluck('visit_id')->all();
            expect($visitIds)->toContain($this->visitOne->id, $this->visitTwo->id)
                ->and($visitIds)->not->toContain($this->ranapVisit->id)
                ->and(count($visitIds))->toBe(2);
        }
    }

    // Visit non-rawat-jalan wajib 404 pada modul Billing Rawat Jalan
    $this->getJson("/api/v1/billings/{$this->ranapVisit->id}")->assertNotFound();

    // Filter BPJS + Poliklinik tidak boleh bocor ke visitOne walaupun BPJS menggunakan OR type/name
    $bpjsFiltered = $this->getJson('/api/v1/billings?guarantor=BPJS&polyclinic=Poliklinik+Umum')->assertOk();
    expect($bpjsFiltered->json('data'))->toHaveCount(0);

    $bpjsMatch = $this->getJson('/api/v1/billings?guarantor=BPJS&polyclinic=Poliklinik+Gigi')->assertOk();
    expect($bpjsMatch->json('data'))->toHaveCount(1)
        ->and($bpjsMatch->json('data.0.visit_id'))->toBe($this->visitTwo->id);

    // Visit dengan dua header lama & baru: filter status harus sama persis dengan status terbaru yg ditampilkan
    Billing::create([
        'id_admisi' => $this->admissionOne->id,
        'id_visit' => $this->visitOne->id,
        'no_invoice' => 'INV-OLD-PAID',
        'status_lunas' => 'sudah bayar',
        'status' => '1',
        'created_at' => '2026-12-11 08:01:00',
    ]);
    Billing::create([
        'id_admisi' => $this->admissionOne->id,
        'id_visit' => $this->visitOne->id,
        'no_invoice' => 'INV-NEW-PARTIAL',
        'status_lunas' => 'kurang bayar',
        'status' => '1',
        'created_at' => '2026-12-11 08:05:00',
    ]);

    expect($this->getJson('/api/v1/billings?status=Lunas')->json('data'))->toHaveCount(0);
    $partialList = $this->getJson('/api/v1/billings?status=Dibayar+Sebagian')->assertOk();
    expect($partialList->json('data'))->toHaveCount(1)
        ->and($partialList->json('data.0.visit_id'))->toBe($this->visitOne->id)
        ->and($partialList->json('data.0.status'))->toBe('Dibayar Sebagian');
});

it('menangani header lama tanpa id_visit secara konsisten dan memaksa rekonsiliasi saat admisi multikunjungan', function () {
    $visitOneB = Visit::create([
        'id_admisi' => $this->admissionOne->id,
        'id_poliklinik' => $this->polyGigi->id,
        'id_dokter' => $this->doctor->id,
        'order_visum' => 'tidak',
        'rujukan_internal' => '',
        'id_poliklinik_previous' => 0,
        'id_perawat' => 0,
        'id_user_triase' => 0,
        'id_dpjp_residen' => 0,
        'status_dilayani' => 'Proses',
        'status' => 1,
        'created_at' => '2026-12-11 11:00:00',
    ]);

    $legacyHeader = Billing::create([
        'id_admisi' => $this->admissionOne->id,
        'id_visit' => null,
        'no_invoice' => 'INV-LEGACY-AMBIGU',
        'bayar' => 50000,
        'status_lunas' => 'sudah bayar',
        'status' => '1',
        'created_at' => '2026-12-11 11:05:00',
    ]);

    Auth::signIn($this->cashier, [Billing::MENU_LINK]);

    // Kedua visit tampil sebagai Perlu Rekonsiliasi (tidak salah klaim Lunas), dapat dicari by no_invoice, dan diblokir tulis 422
    $searchRes = $this->getJson('/api/v1/billings?q=INV-LEGACY-AMBIGU')->assertOk();
    expect(collect($searchRes->json('data'))->pluck('visit_id')->all())->toContain($this->visitOne->id, $visitOneB->id);

    $reconList = $this->getJson('/api/v1/billings?status=Perlu+Rekonsiliasi')->assertOk();
    expect($reconList->json('data'))->toHaveCount(2);
    expect($this->getJson('/api/v1/billings?status=Lunas')->json('data'))->toHaveCount(0);

    $this->getJson("/api/v1/billings/{$visitOneB->id}")->assertOk()
        ->assertJsonPath('data.needs_reconciliation', true)
        ->assertJsonPath('data.status', 'Perlu Rekonsiliasi')
        ->assertJsonPath('data.paid_amount', 0)
        ->assertJsonCount(1, 'data.ambiguous_billings');

    $this->postJson("/api/v1/billings/{$this->visitOne->id}/generate")->assertUnprocessable();

    // Tautkan header lama secara eksplisit ke visitOne -> ambiguity hilang di kedua visit
    $this->postJson("/api/v1/billings/{$this->visitOne->id}/reconcile-legacy", [
        'billing_id' => $legacyHeader->id,
        'reason' => 'Tautkan header lama milik Poli Umum',
    ])->assertOk()
        ->assertJsonPath('data.needs_reconciliation', false)
        ->assertJsonPath('data.billing_id', $legacyHeader->id)
        ->assertJsonPath('data.paid_amount', 50000);

    $this->getJson("/api/v1/billings/{$visitOneB->id}")->assertOk()
        ->assertJsonPath('data.needs_reconciliation', false)
        ->assertJsonPath('data.billing_id', null)
        ->assertJsonPath('data.paid_amount', 0);
});

it('mendeduplikasi item resep dan lab parsial, mengunci snapshot tarif, memisahkan diskon, serta menyalurkan alur konfirmasi hingga cetak kuitansi & pembalikan', function () {
    // Master & order klinis visitOne
    $tariffType = TariffType::create(['kode' => 'REG', 'nama' => 'Reguler', 'deskripsi' => 'Reguler', 'status' => 1]);
    $procCat = ProcedureCategory::create(['kode' => 'POL', 'nama' => 'Poliklinik', 'deskripsi' => 'Poliklinik', 'status' => 1]);
    $jaspelComp = TariffComponent::create(['kode' => 'jaspel', 'nama' => 'Jaspel', 'deskripsi' => 'Jaspel', 'status' => ActiveFlag::Active]);
    $mapTypeComp = TariffTypeComponent::create(['id_jenis_tarif' => $tariffType->id, 'id_komponen' => $jaspelComp->id, 'persen' => 40, 'status' => ActiveFlag::Active]);

    $proc = MedicalProcedure::create([
        'id_jenis_tarif' => $tariffType->id,
        'id_kategori' => $procCat->id,
        'kode' => 'TDK-KSL',
        'nama' => 'Konsultasi Dokter Umum',
        'harga' => 80000,
        'status' => '1',
    ]);
    MedicalProcedureTariffComponent::create([
        'id_tarif_tindakan' => $proc->id,
        'id_map_jenis_tarif_komponen' => $mapTypeComp->id,
        'harga' => 30000,
        'status' => '1',
    ]);

    $extraProc = MedicalProcedure::create([
        'id_jenis_tarif' => $tariffType->id,
        'id_kategori' => $procCat->id,
        'kode' => 'TDK-NEB',
        'nama' => 'Nebulizer',
        'harga' => 40000,
        'status' => '1',
    ]);

    // Lab dengan 2 grup dalam 1 order trx_lab (1 grup sudah tertagih, 1 grup belum tertagih)
    $labCat = LaboratoryCategory::create(['nama' => 'Kimia', 'status' => '1']);
    $labGrpA = LaboratoryGroup::create(['nama' => 'Darah Rutin', 'id_kategori_lab' => $labCat->id, 'harga' => 60000, 'diskon' => 0, 'harga_jaspel' => 12000, 'status' => '1']);
    $labGrpB = LaboratoryGroup::create(['nama' => 'GDP', 'id_kategori_lab' => $labCat->id, 'harga' => 30000, 'diskon' => 0, 'harga_jaspel' => 6000, 'status' => '1']);
    $labItemA = LaboratoryItem::create(['nama' => 'Hb', 'satuan' => 'g/dL', 'status' => '1']);
    $labItemB = LaboratoryItem::create(['nama' => 'Glukosa', 'satuan' => 'mg/dL', 'status' => '1']);

    $trxLab = LabOrder::create(['id_visit' => $this->visitOne->id, 'status_pemeriksaan' => 'selesai']);
    LabOrderItem::create(['id_trx_lab' => $trxLab->id, 'id_grup_lab' => $labGrpA->id, 'id_item_lab' => $labItemA->id, 'nama_grup_lab' => 'Darah Rutin']);
    LabOrderItem::create(['id_trx_lab' => $trxLab->id, 'id_grup_lab' => $labGrpB->id, 'id_item_lab' => $labItemB->id, 'nama_grup_lab' => 'GDP']);

    // Resep dengan 2 obat dalam 1 order trx_resep (1 obat sudah tertagih, 1 obat belum tertagih)
    $medCat = MedicineCategory::create(['nama' => 'Analgesik', 'deskripsi' => 'Analgesik', 'status' => '1']);
    $medUnit = MedicineUnit::create(['nama' => 'Tablet', 'deskripsi' => 'Tablet', 'status' => '1']);
    $medA = Medicine::create(['id_kategori_obat' => $medCat->id, 'id_satuan_obat' => $medUnit->id, 'kode' => 'OBT-A', 'nama' => 'Paracetamol 500', 'status' => '1']);
    $medB = Medicine::create(['id_kategori_obat' => $medCat->id, 'id_satuan_obat' => $medUnit->id, 'kode' => 'OBT-B', 'nama' => 'Vitamin C', 'status' => '1']);
    $sup = Supplier::create(['nama' => 'PBF A', 'telp' => '021111', 'alamat' => 'Jakarta', 'status' => 1]);
    $wh = Warehouse::create(['kode' => 'GDG-A', 'nama' => 'Apotek', 'deskripsi' => 'Apotek', 'status' => ActiveFlag::Active]);
    $inv = Invoice::create(['nomor' => 'FAK-WF-1', 'id_supplier' => $sup->id, 'tanggal' => '2026-12-01', 'jumlah' => 10000, 'diskon' => 0, 'ppn' => 0, 'total' => 10000, 'jatuh_tempo' => '2026-12-31', 'status' => 1]);
    $invDetA = InvoiceDetail::create(['id_lgs_faktur' => $inv->id, 'id_obat' => $medA->id, 'qty' => 50, 'harga_beli' => 1000, 'ed' => '2028-12-31', 'batch' => 'BA', 'status' => 1]);
    $invDetB = InvoiceDetail::create(['id_lgs_faktur' => $inv->id, 'id_obat' => $medB->id, 'qty' => 50, 'harga_beli' => 500, 'ed' => '2028-12-31', 'batch' => 'BB', 'status' => 1]);
    $stockA = StockLog::create(['id_lgs_faktur_detail' => $invDetA->id, 'id_gudang' => $wh->id, 'qty' => 50, 'tanggal_transaksi' => '2026-12-01 00:00:00', 'harga_jual' => 2000, 'status' => 1]);
    $stockB = StockLog::create(['id_lgs_faktur_detail' => $invDetB->id, 'id_gudang' => $wh->id, 'qty' => 50, 'tanggal_transaksi' => '2026-12-01 00:00:00', 'harga_jual' => 1500, 'status' => 1]);

    $trxProc = ProcedureOrder::create(['id_visit' => $this->visitOne->id, 'id_tindakan' => $proc->id, 'qty' => 1, 'diskon' => 0, 'group' => 'umum']);
    $trxRx = PrescriptionOrder::create(['id_visit' => $this->visitOne->id, 'penyerahan_obat' => 'Sudah']);
    PrescriptionOrderItem::create(['id_resep' => $trxRx->id, 'id_lgs_log_stok' => $stockA->id, 'jml_item' => 10]); // 20.000
    PrescriptionOrderItem::create(['id_resep' => $trxRx->id, 'id_lgs_log_stok' => $stockB->id, 'jml_item' => 4]); // 6.000

    // Header pre-existing yang baru memasukkan sebagian lab & sebagian resep
    $preBilling = Billing::create([
        'id_admisi' => $this->admissionOne->id,
        'id_visit' => $this->visitOne->id,
        'no_invoice' => 'INV-PARTIAL-SRC',
        'status_lunas' => 'belum bayar',
        'status' => '1',
        'created_at' => '2026-12-11 08:10:00',
    ]);
    BillingDetail::create([
        'id_billing' => $preBilling->id,
        'id_visit' => $this->visitOne->id,
        'jenis' => 'LAB',
        'ref_id' => $labGrpA->id,
        'ref_id_trx_lab' => $trxLab->id,
        'nama' => 'Darah Rutin',
        'harga' => 60000,
        'jumlah_item' => 1,
        'total' => 60000,
        'diskon' => 0,
        'sub_total' => 60000,
        'status_lunas' => 'belum bayar',
    ]);
    BillingDetail::create([
        'id_billing' => $preBilling->id,
        'id_visit' => $this->visitOne->id,
        'jenis' => 'OBT',
        'ref_id' => $medA->id,
        'id_trx_resep' => $trxRx->id,
        'nama' => 'Paracetamol 500',
        'harga' => 2000,
        'jumlah_item' => 10,
        'total' => 20000,
        'diskon' => 0,
        'sub_total' => 20000,
        'status_lunas' => 'belum bayar',
    ]);

    Auth::signIn($this->cashier, [Billing::MENU_LINK]);

    // Sebelum generate penuh: 2 billed + 3 unbilled (TDK 80k, LAB GDP 30k, OBT Vit C 6k) = 196.000
    $beforeGen = $this->getJson("/api/v1/billings/{$this->visitOne->id}")->assertOk()->json('data');
    expect($beforeGen['verified_subtotal'])->toBe(196000)
        ->and($beforeGen['reconciliation']['billed_detail_count'])->toBe(2)
        ->and($beforeGen['reconciliation']['unbilled_source_count'])->toBe(3)
        ->and($beforeGen['can_pay'])->toBeFalse();

    // Pembayaran wajib ditolak sebelum konfirmasi (BR-24)
    $this->postJson("/api/v1/billings/{$this->visitOne->id}/payments", [
        'payment_method' => 'Tunai',
        'amount' => 50000,
    ])->assertUnprocessable();

    // Generate / sinkronkan dengan idempotency
    $genRes = $this->postJson("/api/v1/billings/{$this->visitOne->id}/generate", [
        'idempotency_key' => 'gen-visit-1',
    ])->assertOk();
    expect($genRes->json('meta.inserted_count'))->toBe(3)
        ->and($genRes->json('data.verified_subtotal'))->toBe(196000)
        ->and($genRes->json('data.reconciliation.billed_detail_count'))->toBe(5)
        ->and($genRes->json('data.reconciliation.unbilled_source_count'))->toBe(0);

    // Replay idempotency generate tidak boleh menggandakan item
    $genReplay = $this->postJson("/api/v1/billings/{$this->visitOne->id}/generate", [
        'idempotency_key' => 'gen-visit-1',
    ])->assertOk();
    expect($genReplay->json('meta.idempotent_replay'))->toBeTrue()
        ->and($genReplay->json('data.reconciliation.billed_detail_count'))->toBe(5);

    // Ubah master tarif setelah terbentuk tagihan -> snapshot harga tagihan TIDAK berubah (AC-BIL-03)
    $proc->update(['harga' => 150000]);
    $labGrpB->update(['harga' => 99000]);
    $afterMasterChange = $this->getJson("/api/v1/billings/{$this->visitOne->id}")->assertOk()->json('data');
    expect($afterMasterChange['verified_subtotal'])->toBe(196000);

    // Verifikasi trigger INSERTJASPELTDK di MySQL 5.7 tetap mengisi harga_jaspel
    if (DB::connection()->getDriverName() === 'mysql') {
        $tdkRow = BillingDetail::query()->where('id_visit', $this->visitOne->id)->where('jenis', 'TDK')->first();
        $gdpRow = BillingDetail::query()->where('id_visit', $this->visitOne->id)->where('jenis', 'LAB')->where('ref_id', $labGrpB->id)->first();
        expect((int) $tdkRow?->harga_jaspel)->toBe(30000)
            ->and((int) $gdpRow?->harga_jaspel)->toBe(6000);
    }

    // Tambah biaya ADM 10.000 & TDK Nebulizer (katalog 40.000) -> total menjadi 246.000
    $this->postJson("/api/v1/billings/{$this->visitOne->id}/items", [
        'jenis' => 'ADM',
        'name' => 'Biaya Administrasi Loket',
        'price' => 10000,
        'qty' => 1,
        'reason' => 'Biaya administrasi kunjungan rawat jalan',
    ])->assertCreated()
        ->assertJsonPath('data.verified_subtotal', 206000);

    $addTdk = $this->postJson("/api/v1/billings/{$this->visitOne->id}/items", [
        'jenis' => 'TDK',
        'procedure_id' => $extraProc->id,
        'qty' => 1,
        'reason' => 'Tambahan tindakan inhalasi susulan',
    ])->assertCreated();
    expect($addTdk->json('data.verified_subtotal'))->toBe(246000);

    // Cari detail_id Vitamin C (6.000) & Nebulizer (40.000)
    $items = collect($addTdk->json('data.items'));
    $vitItem = $items->firstWhere('name', 'Vitamin C');
    $nebItem = $items->firstWhere('name', 'Nebulizer');
    $tdkDetailId = (int) $nebItem['billing_detail_id'];
    $vitDetailId = (int) $vitItem['billing_detail_id'];

    // Koreksi item Nebulizer: beri diskon item Rp 10.000 (wajib alasan) -> item subtotal 30.000 -> total 236.000
    $this->patchJson("/api/v1/billings/{$this->visitOne->id}/items/{$tdkDetailId}", [
        'discount' => 10000,
        'reason' => 'Keringanan diskon tindakan khusus',
    ])->assertOk()
        ->assertJsonPath('data.detail_discount_total', 10000)
        ->assertJsonPath('data.verified_subtotal', 236000)
        ->assertJsonPath('data.bill_discount', 0)
        ->assertJsonPath('data.net_total', 236000);

    // Cross-visit item edit wajib 404!
    $this->patchJson("/api/v1/billings/{$this->visitTwo->id}/items/{$tdkDetailId}", [
        'discount' => 5000,
        'reason' => 'Percobaan lintas visit',
    ])->assertNotFound();

    // Batalkan item Vitamin C (6.000) -> wajib alasan -> total jadi 230.000 dan tidak muncul lagi sebagai unbilled!
    $this->deleteJson("/api/v1/billings/{$this->visitOne->id}/items/{$vitDetailId}", [
        'reason' => 'Obat dibatalkan atas permintaan pasien',
    ])->assertOk()
        ->assertJsonPath('data.verified_subtotal', 230000)
        ->assertJsonPath('data.reconciliation.unbilled_source_count', 0);

    // Beri diskon tagihan (header) Rp 30.000 -> diskon item (10k) + diskon tagihan (30k) tidak double-counted -> net_total = 200.000
    $this->putJson("/api/v1/billings/{$this->visitOne->id}/discount", [
        'discount' => 30000,
        'reason' => 'Potongan tagihan kebijakan kasir',
    ])->assertOk()
        ->assertJsonPath('data.verified_subtotal', 230000)
        ->assertJsonPath('data.bill_discount', 30000)
        ->assertJsonPath('data.total_discount', 40000)
        ->assertJsonPath('data.net_total', 200000)
        ->assertJsonPath('data.remaining_balance', 200000);

    // Konfirmasi komponen terpisah dari verifikasi klaim penjamin
    $this->postJson("/api/v1/billings/{$this->visitOne->id}/confirm", [
        'notes' => 'Rincian lengkap dan telah diperiksa pasien',
        'idempotency_key' => 'confirm-v1',
    ])->assertOk()
        ->assertJsonPath('data.bill_status', 'confirmed')
        ->assertJsonPath('data.can_pay', true);

    // Uji buka ulang konfirmasi (reopen) sebelum ada pembayaran:
    expect($this->postJson("/api/v1/billings/{$this->visitOne->id}/reopen", [
        'reason' => 'Koreksi rincian tindakan sebelum pembayaran',
    ])->assertOk()->json('data.bill_status'))->toBe('open');

    // Reopen ulang tanpa pembayaran bisa di-edit kembali lalu dikonfirmasi lagi
    $this->postJson("/api/v1/billings/{$this->visitOne->id}/confirm", [
        'notes' => 'Konfirmasi ulang pasca reopen',
        'idempotency_key' => 'confirm-v1-reopened',
    ])->assertOk()
        ->assertJsonPath('data.bill_status', 'confirmed')
        ->assertJsonPath('data.can_reopen', true);

    // Edit/hapus item atau diskon setelah konfirmasi ditolak 422
    $this->patchJson("/api/v1/billings/{$this->visitOne->id}/items/{$tdkDetailId}", [
        'discount' => 0,
        'reason' => 'Ubah setelah konfirmasi',
    ])->assertUnprocessable();

    // Pembayaran melebihi sisa (250k > 200k) ditolak 422 (AC-BIL-07)
    $this->postJson("/api/v1/billings/{$this->visitOne->id}/payments", [
        'payment_method' => 'Tunai',
        'amount' => 250000,
    ])->assertUnprocessable();

    // Pembayaran parsial Rp 80.000 dengan idempotency key
    $pay1 = $this->postJson("/api/v1/billings/{$this->visitOne->id}/payments", [
        'payment_method' => 'QRIS',
        'amount' => 80000,
        'reference_number' => 'QR-88991',
        'notes' => 'Cicilan pertama via QRIS',
        'idempotency_key' => 'pay-part-1',
    ])->assertCreated();
    expect($pay1->json('data.status'))->toBe('Dibayar Sebagian')
        ->and($pay1->json('data.paid_amount'))->toBe(80000)
        ->and($pay1->json('data.remaining_balance'))->toBe(120000);

    // Replay idempotency key yang sama tidak menggandakan pembayaran
    $pay1Replay = $this->postJson("/api/v1/billings/{$this->visitOne->id}/payments", [
        'payment_method' => 'QRIS',
        'amount' => 80000,
        'reference_number' => 'QR-88991',
        'notes' => 'Cicilan pertama via QRIS',
        'idempotency_key' => 'pay-part-1',
    ])->assertOk();
    expect($pay1Replay->json('meta.idempotent_replay'))->toBeTrue()
        ->and($pay1Replay->json('data.paid_amount'))->toBe(80000);

    $payment1Id = (int) $pay1->json('meta.payment_id');

    // Pelunasan sisa Rp 120.000 tunai dengan uang Rp 150.000 -> kembali Rp 30.000
    $pay2 = $this->postJson("/api/v1/billings/{$this->visitOne->id}/payments", [
        'payment_method' => 'Tunai',
        'amount' => 120000,
        'tendered_amount' => 150000,
        'idempotency_key' => 'pay-part-2',
    ])->assertCreated();
    expect($pay2->json('data.status'))->toBe('Lunas')
        ->and($pay2->json('data.paid_amount'))->toBe(200000)
        ->and($pay2->json('data.tendered_amount'))->toBe(230000)
        ->and($pay2->json('data.change_amount'))->toBe(30000)
        ->and($pay2->json('data.remaining_balance'))->toBe(0);

    $payment2Id = (int) $pay2->json('meta.payment_id');
    expect($this->visitOne->fresh()->cek_lunas_visit)->toBe('sudah bayar');

    // Cetak ulang kuitansi 1 konsisten (nomor, nominal, dan timestamp identik), dan cross-visit 404
    $receiptA = $this->getJson("/api/v1/billings/{$this->visitOne->id}/payments/{$payment1Id}/receipt")->assertOk()->json('data');
    $receiptB = $this->getJson("/api/v1/billings/{$this->visitOne->id}/payments/{$payment1Id}/receipt")->assertOk()->json('data');
    expect($receiptA['receipt_number'])->toBe($receiptB['receipt_number'])
        ->and($receiptA['amount'])->toBe(80000)
        ->and($receiptA['payment_date'])->toBe($receiptB['payment_date']);
    $this->getJson("/api/v1/billings/{$this->visitTwo->id}/payments/{$payment1Id}/receipt")->assertNotFound();

    // Invoice resmi tersedia & sesuai data tersimpan
    $this->getJson("/api/v1/billings/{$this->visitOne->id}/invoice")->assertOk()
        ->assertJsonPath('data.invoice_number', 'INV-PARTIAL-SRC')
        ->assertJsonPath('data.net_total', 200000)
        ->assertJsonPath('data.paid_amount', 200000);

    // Pembatalan tagihan ditolak 422 selama masih ada pembayaran aktif (BR-27)
    $this->postJson("/api/v1/billings/{$this->visitOne->id}/cancel", [
        'reason' => 'Ingin batal langsung',
    ])->assertUnprocessable();

    // SoD: kasir yang menerima pembayaran tidak dapat membalikkan transaksinya sendiri (403)
    $this->postJson("/api/v1/billings/{$this->visitOne->id}/payments/{$payment2Id}/reverse", [
        'reason' => 'Percobaan kasir membalik pembayarannya sendiri',
    ])->assertForbidden();

    // Supervisor/kasir lain yang berwenang dapat membalikkan pembayaran & tetap menjaga riwayat
    $supPos = Position::create([
        'kode' => 'KSR',
        'jabatan' => 'Supervisor Keuangan',
        'deskripsi' => 'Supervisor',
        'status' => ActiveFlag::Active,
    ]);
    $supEmp = Employee::create([
        'id_mpi' => MasterPersonIndex::create(['nama' => 'Supervisor Kasir', 'no_hp' => '0811999', 'status' => ActiveFlag::Active])->id,
        'nip' => 'SPV-001',
        'id_jabatan' => $supPos->id,
        'status' => ActiveFlag::Active,
    ]);
    $supervisor = User::factory()->create(['id_pegawai' => $supEmp->id, 'nama' => 'Supervisor Kasir']);
    Auth::signIn($supervisor, [Billing::MENU_LINK]);

    $this->postJson("/api/v1/billings/{$this->visitOne->id}/payments/{$payment2Id}/reverse", [
        'reason' => 'Kesalahan input nominal pelunasan tunai',
    ])->assertOk()
        ->assertJsonPath('data.status', 'Dibayar Sebagian')
        ->assertJsonPath('data.paid_amount', 80000)
        ->assertJsonPath('data.remaining_balance', 120000);

    // Kuitansi pembayaran yg sudah dibalikkan ditolak 422
    $this->getJson("/api/v1/billings/{$this->visitOne->id}/payments/{$payment2Id}/receipt")->assertUnprocessable();

    $this->postJson("/api/v1/billings/{$this->visitOne->id}/payments/{$payment1Id}/reverse", [
        'reason' => 'Pembatalan pembayaran QRIS oleh supervisor',
    ])->assertOk()
        ->assertJsonPath('data.status', 'Belum Bayar')
        ->assertJsonPath('data.paid_amount', 0)
        ->assertJsonPath('data.remaining_balance', 200000);

    Auth::signIn($this->cashier, [Billing::MENU_LINK]);

    // Riwayat kasir tetap mencatat kedua pembayaran dalam status reversed
    $history = $this->getJson("/api/v1/billings/history?visit_id={$this->visitOne->id}")->assertOk();
    expect($history->json('data'))->toHaveCount(2);

    // Setelah semua pembayaran dibalik, pembatalan tagihan berhasil dan riwayat tetap terjaga
    $this->postJson("/api/v1/billings/{$this->visitOne->id}/cancel", [
        'reason' => 'Kunjungan dibatalkan setelah konfirmasi kasir',
    ])->assertOk()
        ->assertJsonPath('data.status', 'Dibatalkan')
        ->assertJsonPath('data.bill_status', 'cancelled')
        ->assertJsonCount(2, 'data.payments');

    expect($this->getJson('/api/v1/billings?status=Dibatalkan')->json('data.0.visit_id'))->toBe($this->visitOne->id);

    // Export CSV sebelum regenerasi (saat Dibatalkan) berhasil tanpa crash stream
    $csvRes = $this->get('/api/v1/billings/export');
    $csvRes->assertOk();
    expect(strtolower((string) $csvRes->headers->get('content-type')))->toContain('text/csv');
    $csvContent = $csvRes->streamedContent();
    expect($csvContent)->toContain('Dibatalkan')
        ->and($csvContent)->toContain($this->patientOne->no_rm);

    // Tagihan yang dibatalkan dapat dibentuk ulang kembali menjadi open (P0-04)
    $regenerated = $this->postJson("/api/v1/billings/{$this->visitOne->id}/generate")
        ->assertOk()
        ->assertJsonPath('data.bill_status', 'open');
    expect($regenerated->json('data.net_total'))->toBeGreaterThan(0);

    // Export CSV pasca regenerasi memastikan nomor invoice baru & net_total aktual ikut terekspor (P0-01)
    $csvAfterRegen = $this->get('/api/v1/billings/export')->streamedContent();
    expect($csvAfterRegen)->toContain((string) $regenerated->json('data.invoice_number'))
        ->and($csvAfterRegen)->toContain((string) $regenerated->json('data.net_total'));
});

it('memisahkan konfirmasi komponen dan verifikasi penjamin serta menegakkan izin peran dan 401/403', function () {
    // Visit Two: BPJS
    ProcedureOrder::create([
        'id_visit' => $this->visitTwo->id,
        'id_tindakan' => MedicalProcedure::create([
            'id_jenis_tarif' => TariffType::create(['kode' => 'R2', 'nama' => 'Reg', 'deskripsi' => 'Reg', 'status' => 1])->id,
            'id_kategori' => ProcedureCategory::create(['kode' => 'K2', 'nama' => 'Poli', 'deskripsi' => 'Poli', 'status' => 1])->id,
            'kode' => 'TDK-BPJS',
            'nama' => 'Tindakan Gigi',
            'harga' => 100000,
            'status' => '1',
        ])->id,
        'qty' => 1,
        'diskon' => 0,
        'group' => 'gigi',
    ]);

    // 401 Unauthenticated
    $this->postJson("/api/v1/billings/{$this->visitTwo->id}/generate")->assertUnauthorized();

    // 403 Akun hanya punya menu pemeriksaan/ mencoba endpoint tulis billing
    Auth::signIn($this->cashier, [ClinicalExamination::MENU_LINK]);
    $this->postJson("/api/v1/billings/{$this->visitTwo->id}/generate")->assertForbidden();
    // Examination summary tetap baca-saja untuk pemeriksaan/
    $this->getJson("/api/v1/examinations/{$this->visitTwo->id}/billing")
        ->assertOk()
        ->assertJsonPath('data.read_only_mode', true);

    // 403 Perawat dengan menu billing/ tidak boleh memproses transaksi kasir
    $nursePos = Position::create(['kode' => 'PRW', 'jabatan' => 'Perawat Pelaksana', 'deskripsi' => 'Keperawatan', 'status' => ActiveFlag::Active]);
    $nurseEmp = Employee::create([
        'id_mpi' => MasterPersonIndex::create(['nama' => 'Ns. Budi', 'no_hp' => '0812', 'status' => ActiveFlag::Active])->id,
        'nip' => '999001',
        'id_jabatan' => $nursePos->id,
        'status' => ActiveFlag::Active,
    ]);
    $nurseUser = User::factory()->create(['id_pegawai' => $nurseEmp->id, 'nama' => 'Ns. Budi']);
    Auth::signIn($nurseUser, [Billing::MENU_LINK]);
    $this->postJson("/api/v1/billings/{$this->visitTwo->id}/generate")->assertForbidden();

    // 403 Grup Read-Only tidak boleh mengubah tagihan
    $viewerGroup = UserGroup::factory()->create(['nama' => 'Viewer Billing']);
    Auth::signIn($this->cashier, [Billing::MENU_LINK], $viewerGroup);
    $this->postJson("/api/v1/billings/{$this->visitTwo->id}/generate")->assertForbidden();

    // 403 Petugas Loket boleh generate, tidak boleh reverse/cancel/reopen bill
    $loketPos = Position::create(['kode' => 'LKT', 'jabatan' => 'Petugas Loket Pendaftaran', 'deskripsi' => 'Loket', 'status' => ActiveFlag::Active]);
    $loketEmp = Employee::create([
        'id_mpi' => MasterPersonIndex::create(['nama' => 'Staf Loket', 'no_hp' => '0813', 'status' => ActiveFlag::Active])->id,
        'nip' => '999002',
        'id_jabatan' => $loketPos->id,
        'status' => ActiveFlag::Active,
    ]);
    $loketUser = User::factory()->create(['id_pegawai' => $loketEmp->id, 'nama' => 'Staf Loket']);
    Auth::signIn($loketUser, [Billing::MENU_LINK]);
    $this->postJson("/api/v1/billings/{$this->visitTwo->id}/generate")->assertOk();
    $this->postJson("/api/v1/billings/{$this->visitTwo->id}/cancel", ['reason' => 'Percobaan loket membatalkan tagihan'])->assertForbidden();

    // 403 Staf Administrasi, Kepala Perawat, jabatan nonaktif, dan akun tanpa pegawai/grup non-keuangan (P0-06)
    foreach ([
        ['ADM-U', 'Staf Administrasi', ActiveFlag::Active],
        ['KPR', 'Kepala Perawat', ActiveFlag::Active],
        ['KSR-OFF', 'Kasir Nonaktif', ActiveFlag::Inactive],
    ] as $idx => [$code, $title, $posStatus]) {
        $p = Position::create(['kode' => $code, 'jabatan' => $title, 'deskripsi' => $title, 'status' => $posStatus]);
        $e = Employee::create([
            'id_mpi' => MasterPersonIndex::create(['nama' => "Staff {$idx}", 'no_hp' => '0814'.$idx, 'status' => ActiveFlag::Active])->id,
            'nip' => '99910'.$idx,
            'id_jabatan' => $p->id,
            'status' => ActiveFlag::Active,
        ]);
        $u = User::factory()->create(['id_pegawai' => $e->id, 'nama' => $title]);
        Auth::signIn($u, [Billing::MENU_LINK]);
        $this->postJson("/api/v1/billings/{$this->visitTwo->id}/cancel", ['reason' => 'Percobaan eskalasi hak akses'])->assertForbidden();
        $this->postJson("/api/v1/billings/{$this->visitTwo->id}/reopen", ['reason' => 'Percobaan reopen tidak sah'])->assertForbidden();
    }

    // Akun tanpa id_pegawai dan grup non-keuangan harus fail-closed (403)
    $noEmpUser = User::factory()->create(['id_pegawai' => null, 'nama' => 'Tanpa Pegawai']);
    $genericGroup = UserGroup::factory()->create(['nama' => 'Grup Umum Biasa']);
    Auth::signIn($noEmpUser, [Billing::MENU_LINK], $genericGroup);
    $this->postJson("/api/v1/billings/{$this->visitTwo->id}/generate")->assertForbidden();
    $this->postJson("/api/v1/billings/{$this->visitTwo->id}/cancel", ['reason' => 'Tanpa pegawai fail-closed'])->assertForbidden();

    // Akun tanpa id_pegawai namun berada di grup eksplisit Administrator Sistem tetap diizinkan
    $sysAdminGroup = UserGroup::factory()->create(['nama' => 'Administrator Sistem']);
    Auth::signIn($noEmpUser, [Billing::MENU_LINK], $sysAdminGroup);
    $this->postJson("/api/v1/billings/{$this->visitTwo->id}/generate")->assertOk();

    // Verifikasi klaim penjamin pending membuat status Menunggu Verifikasi & konsisten pada filter status
    Auth::signIn($this->cashier, [Billing::MENU_LINK]);
    $this->postJson("/api/v1/billings/{$this->visitTwo->id}/verify-claim", [
        'claim_status' => 'pending',
        'notes' => 'Menunggu kelengkapan SEP BPJS',
    ])->assertOk()
        ->assertJsonPath('data.guarantor_claim_status', 'pending')
        ->assertJsonPath('data.status', 'Menunggu Verifikasi');

    expect($this->getJson('/api/v1/billings?status=Menunggu+Verifikasi')->json('data.0.visit_id'))->toBe($this->visitTwo->id);

    $this->postJson("/api/v1/billings/{$this->visitTwo->id}/verify-claim", [
        'claim_status' => 'verified',
        'notes' => 'SEP terverifikasi lokal',
    ])->assertOk()
        ->assertJsonPath('data.guarantor_claim_status', 'verified')
        ->assertJsonPath('data.status', 'Belum Bayar');

    // Lookups prosedur tetap bisa diakses kasir tanpa CRUD Master Data
    $this->getJson('/api/v1/lookups/procedures')->assertOk();
    $this->getJson('/api/v1/master-data/procedures')->assertForbidden();
});

it('tidak mengunci pemeriksaan berjalan saat tagihan dibuat dan mempertahankan saldo pembayaran historis header saat verifikasi penjamin', function () {
    $proc = MedicalProcedure::create([
        'id_jenis_tarif' => TariffType::create(['kode' => 'R3', 'nama' => 'Reg', 'deskripsi' => 'Reg', 'status' => 1])->id,
        'id_kategori' => ProcedureCategory::create(['kode' => 'K3', 'nama' => 'Poli', 'deskripsi' => 'Poli', 'status' => 1])->id,
        'kode' => 'TDK-LEGACY',
        'nama' => 'Tindakan Pemeriksaan',
        'harga' => 100000,
        'status' => '1',
    ]);
    ProcedureOrder::create([
        'id_visit' => $this->visitTwo->id,
        'id_tindakan' => $proc->id,
        'qty' => 1,
        'diskon' => 0,
        'group' => 'gigi',
    ]);

    // 1. Pembentukan tagihan pada kunjungan 'Proses' tidak mengunci pemeriksaan maupun SaveResume
    Auth::signIn($this->cashier, [Billing::MENU_LINK]);
    $this->postJson("/api/v1/billings/{$this->visitTwo->id}/generate")
        ->assertOk();

    expect($this->visitTwo->fresh()->cek_billing)->toBe('Tidak')
        ->and($this->visitTwo->fresh()->isServiceLocked())->toBeFalse();

    // Konfirmasi tagihan ditolak sebelum pemeriksaan selesai
    $this->postJson("/api/v1/billings/{$this->visitTwo->id}/confirm")
        ->assertUnprocessable()
        ->assertJsonPath('message', 'Tagihan hanya dapat dikonfirmasi setelah pemeriksaan kunjungan berstatus Selesai.');

    // Pemeriksa masih dapat menyimpan dan memfinalisasi resume setelah tagihan dibuat
    $followUp = FollowUpHandling::create(['nama' => 'Kontrol Poli', 'status' => ActiveFlag::Active]);
    $icd10 = Icd10Code::create(['code' => 'J00', 'nama' => 'Nasofaringitis Akut', 'status' => ActiveFlag::Active]);
    PatientDiagnosis::create([
        'id_visit' => $this->visitTwo->id,
        'id_diagnosa' => $icd10->id,
        'kategori' => 'Primer',
        'kasus' => 'Kasus Baru',
        'catatan' => '',
        'status' => 1,
    ]);

    Auth::signIn($this->cashier, [ClinicalExamination::MENU_LINK]);
    $this->putJson("/api/v1/examinations/{$this->visitTwo->id}/resume", [
        'follow_up_handling_id' => $followUp->id,
        'doctor_id' => $this->doctor->id,
        'final_condition' => 'Membaik',
        'discharge_instruction' => 'Minum obat sesuai anjuran dokter',
        'finalize' => true,
    ])->assertOk()
        ->assertJsonPath('data.status', 'Selesai');

    // Setelah Selesai, konfirmasi tagihan sah dan mengunci cek_billing = 'Ya'
    Auth::signIn($this->cashier, [Billing::MENU_LINK]);
    $this->postJson("/api/v1/billings/{$this->visitTwo->id}/confirm")
        ->assertOk()
        ->assertJsonPath('data.bill_status', 'confirmed');
    expect($this->visitTwo->fresh()->cek_billing)->toBe('Ya');

    // 2. Pembayaran historis header dengan bayar kosong, uang diterima Rp50.000, kembalian Rp10.000 -> bersih Rp40.000
    $billingHeader = Billing::query()->where('id_visit', $this->visitTwo->id)->firstOrFail();
    $legacyTotal = (int) ($billingHeader->total ?? 100000);
    Billing::whereKey($billingHeader->id)->update([
        'bayar' => null,
        'total_bayar' => 50000,
        'kembali' => 10000,
    ]);

    // Tagihan dengan pembayaran historis header Rp40.000 dilarang dibuka ulang atau dibatalkan
    $this->postJson("/api/v1/billings/{$this->visitTwo->id}/reopen", [
        'reason' => 'Percobaan buka ulang dengan pembayaran historis',
    ])->assertUnprocessable();
    $this->postJson("/api/v1/billings/{$this->visitTwo->id}/cancel", [
        'reason' => 'Percobaan batal tagihan dengan pembayaran historis',
    ])->assertUnprocessable();

    $verified = $this->postJson("/api/v1/billings/{$this->visitTwo->id}/verify-claim", [
        'claim_status' => 'verified',
        'notes' => 'Verifikasi klaim menghitung pembayaran bersih historis',
    ])->assertOk()
        ->assertJsonPath('data.guarantor_claim_status', 'verified')
        ->assertJsonPath('data.paid_amount', 40000)
        ->assertJsonPath('data.tendered_amount', 50000)
        ->assertJsonPath('data.change_amount', 10000)
        ->assertJsonPath('data.remaining_balance', $legacyTotal - 40000)
        ->assertJsonPath('data.guarantor_amount', $legacyTotal - 40000)
        ->assertJsonPath('data.patient_responsibility', 0)
        ->assertJsonPath('data.can_pay', false)
        ->assertJsonPath('data.status', 'Dibayar Sebagian');

    expect((int) $billingHeader->fresh()->bayar)->toBe(40000)
        ->and((int) $billingHeader->fresh()->total_bayar)->toBe(50000)
        ->and((int) $billingHeader->fresh()->kembali)->toBe(10000)
        ->and($verified->json('data.paid_amount'))->toBe(40000);

    // Klaim penjamin terverifikasi dengan kewajiban pasien Rp 0 tidak boleh ditagih tunai ke pasien
    $this->postJson("/api/v1/billings/{$this->visitTwo->id}/payments", [
        'payment_method' => 'Tunai',
        'amount' => 10000,
        'tendered_amount' => 10000,
        'idempotency_key' => 'pay-blocked-verified-guarantor',
    ])->assertUnprocessable();

    // Ubah klaim ke rejected agar kewajiban pasien Rp 60.000 terbuka dan uji pembayaran lanjutan + catatan saldo awal historis
    $this->postJson("/api/v1/billings/{$this->visitTwo->id}/verify-claim", [
        'claim_status' => 'rejected',
        'notes' => 'Klaim dialihkan menjadi tanggungan pasien',
    ])->assertOk()
        ->assertJsonPath('data.patient_responsibility', $legacyTotal - 40000)
        ->assertJsonPath('data.can_pay', true);

    // Pembayaran lanjutan Rp10.000 pada tagihan Rp100.000: saldo awal historis tidak boleh menjadi kuitansi resmi/Lunas
    $followUpPay = $this->postJson("/api/v1/billings/{$this->visitTwo->id}/payments", [
        'payment_method' => 'Tunai',
        'amount' => 10000,
        'tendered_amount' => 10000,
        'idempotency_key' => 'pay-after-legacy-01',
    ])->assertCreated()
        ->assertJsonPath('data.paid_amount', 50000)
        ->assertJsonPath('data.remaining_balance', 50000)
        ->assertJsonPath('data.status', 'Dibayar Sebagian');

    $openingRecord = BillingPayment::query()
        ->where('id_billing', $billingHeader->id)
        ->where('payment_number', 'like', 'PAY-LGC-%')
        ->firstOrFail();

    expect($openingRecord->bill_total_snapshot)->toBe($legacyTotal)
        ->and($openingRecord->remaining_before)->toBe($legacyTotal)
        ->and($openingRecord->remaining_after)->toBe($legacyTotal - 40000)
        ->and($openingRecord->isOpeningBalance())->toBeTrue();

    // Detail billing menandai saldo awal historis bukan kuitansi resmi, dan endpoint receipt menolak 422
    $payments = collect($followUpPay->json('data.payments'));
    $openingDto = $payments->firstWhere('id', $openingRecord->id);
    expect($openingDto['is_opening_balance'] ?? null)->toBeTrue()
        ->and($openingDto['can_print_receipt'] ?? null)->toBeFalse();

    $this->getJson("/api/v1/billings/{$this->visitTwo->id}/payments/{$openingRecord->id}/receipt")
        ->assertUnprocessable()
        ->assertJsonPath('message', 'Catatan saldo awal historis bukan merupakan kuitansi pembayaran resmi.');

    // Pembalikan saldo awal historis juga harus ditolak 422 dan tidak mengubah sisa tagihan
    $this->postJson("/api/v1/billings/{$this->visitTwo->id}/payments/{$openingRecord->id}/reverse", [
        'reason' => 'Uji tolak pembalikan saldo historis',
    ])->assertUnprocessable()
        ->assertJsonPath('message', 'Catatan saldo awal historis tidak dapat dibalikkan.');

    expect($openingRecord->fresh()->status)->toBe(BillingPayment::STATUS_POSTED)
        ->and((int) $this->getJson("/api/v1/billings/{$this->visitTwo->id}")->assertOk()->json('data.remaining_balance'))->toBe(50000);

    // Kuitansi pembayaran lanjutan resmi tetap sah dan menunjukkan sisa Rp50.000 (Dibayar Sebagian)
    $officialPaymentId = (int) $followUpPay->json('meta.payment_id');
    $this->getJson("/api/v1/billings/{$this->visitTwo->id}/payments/{$officialPaymentId}/receipt")
        ->assertOk()
        ->assertJsonPath('data.amount', 10000)
        ->assertJsonPath('data.remaining_after', 50000)
        ->assertJsonPath('data.status', 'Dibayar Sebagian');
});

it('mengizinkan penetapan tarif pada item belum bertarif sebelum konfirmasi tagihan (P0-05)', function () {
    // Skenario deadlock lama: item lab tunggal tanpa id_grup_lab sehingga harga null (unpriced)
    $labItem = LaboratoryItem::create([
        'nama' => 'Item Lab Khusus',
        'satuan' => 'u/L',
        'status' => '1',
    ]);
    $labOrder = LabOrder::create([
        'id_visit' => $this->visitOne->id,
        'status_pemeriksaan' => 'proses',
        'status' => 1,
        'created_at' => '2026-12-11 08:20:00',
    ]);
    LabOrderItem::create([
        'id_trx_lab' => $labOrder->id,
        'id_grup_lab' => null,
        'id_item_lab' => $labItem->id,
        'nama_grup_lab' => null,
        'status_pemeriksaan' => 'proses',
        'status' => 1,
        'created_at' => '2026-12-11 08:20:00',
    ]);

    Auth::signIn($this->cashier, [Billing::MENU_LINK]);

    // Generate mengimpor item unpriced sebagai detail dengan harga null
    $generated = $this->postJson("/api/v1/billings/{$this->visitOne->id}/generate")
        ->assertOk()
        ->assertJsonPath('data.unpriced_item_count', 1);

    $unpricedRow = collect($generated->json('data.items'))->firstWhere('pricing_status', 'unpriced');
    expect($unpricedRow)->not->toBeNull();
    $detailId = (int) $unpricedRow['billing_detail_id'];

    // Konfirmasi masih ditolak selama tarif item belum ditetapkan
    $this->postJson("/api/v1/billings/{$this->visitOne->id}/confirm")->assertUnprocessable();

    // Petugas menetapkan tarif item melalui Koreksi Item (PATCH /items/{detail}) -> bisa dikonfirmasi
    $this->patchJson("/api/v1/billings/{$this->visitOne->id}/items/{$detailId}", [
        'price' => 55000,
        'reason' => 'Penetapan tarif pemeriksaan lab khusus oleh kasir',
    ])->assertOk()
        ->assertJsonPath('data.unpriced_item_count', 0)
        ->assertJsonPath('data.verified_subtotal', 55000);

    $this->postJson("/api/v1/billings/{$this->visitOne->id}/confirm")
        ->assertOk()
        ->assertJsonPath('data.bill_status', 'confirmed');
});

it('melindungi item & multi-header berbayar historis serta mendukung bentuk ulang dan biaya pengganti pada tagihan manual yang dibatalkan', function () {
    $supPos = Position::create(['kode' => 'SPV-K', 'jabatan' => 'Supervisor Keuangan', 'deskripsi' => 'Keuangan', 'status' => ActiveFlag::Active]);
    $supEmp = Employee::create([
        'id_mpi' => MasterPersonIndex::create(['nama' => 'Supervisor Keuangan Uji', 'no_hp' => '081900001', 'status' => ActiveFlag::Active])->id,
        'nip' => '9988001',
        'id_jabatan' => $supPos->id,
        'status' => ActiveFlag::Active,
    ]);
    $supervisor = User::factory()->create(['id_pegawai' => $supEmp->id, 'nama' => 'Supervisor Keuangan Uji']);

    Auth::signIn($this->cashier, [Billing::MENU_LINK]);

    // 1. Pembayaran historis header Rp40.000 (bayar null, total_bayar 50.000, kembali 10.000) juga harus menolak pembatalan item
    $billOne = Billing::create([
        'id_admisi' => $this->admissionOne->id,
        'id_visit' => $this->visitOne->id,
        'no_invoice' => 'INV-HIST-ITEM-01',
        'status_lunas' => 'kurang bayar',
        'status' => '1',
        'bayar' => null,
        'total_bayar' => 50000,
        'kembali' => 10000,
        'created_at' => '2026-12-11 08:25:00',
    ]);
    $detailOne = BillingDetail::create([
        'id_billing' => $billOne->id,
        'id_visit' => $this->visitOne->id,
        'jenis' => 'ADM',
        'kode' => 'ADM-01',
        'nama' => 'Administrasi Poli',
        'harga' => 100000,
        'jumlah_item' => 1,
        'total' => 100000,
        'diskon' => 0,
        'sub_total' => 100000,
        'status_lunas' => 'belum bayar',
        'status' => 1,
        'created_at' => '2026-12-11 08:25:00',
    ]);

    $this->deleteJson("/api/v1/billings/{$this->visitOne->id}/items/{$detailOne->id}", [
        'reason' => 'Percobaan membatalkan satu-satunya item pada tagihan berbayar historis',
    ])->assertUnprocessable();

    $detailShow = $this->getJson("/api/v1/billings/{$this->visitOne->id}")->assertOk();
    expect((int) $detailShow->json('data.net_total'))->toBe(100000)
        ->and((int) $detailShow->json('data.paid_amount'))->toBe(40000)
        ->and($detailShow->json('data.items.0.cancellable'))->toBeFalse();

    // 2. Kunjungan dengan 2 header aktif: header lama sudah terbayar Rp40.000 dan header baru belum dibayar -> reopen & cancel tetap ditolak
    $billTwoUnpaid = Billing::create([
        'id_admisi' => $this->admissionOne->id,
        'id_visit' => $this->visitOne->id,
        'no_invoice' => 'INV-HIST-ITEM-02',
        'status_lunas' => 'belum bayar',
        'status' => '1',
        'bayar' => 0,
        'total_bayar' => 0,
        'kembali' => 0,
        'created_at' => '2026-12-11 08:30:00',
    ]);
    BillingVisitState::create([
        'id_visit' => $this->visitOne->id,
        'id_billing' => $billTwoUnpaid->id,
        'bill_status' => BillingVisitState::STATUS_CONFIRMED,
        'guarantor_claim_status' => BillingVisitState::CLAIM_NOT_REQUIRED,
        'version' => 1,
        'created_at' => '2026-12-11 08:30:00',
        'updated_at' => '2026-12-11 08:30:00',
    ]);

    Auth::signIn($supervisor, [Billing::MENU_LINK]);
    $this->postJson("/api/v1/billings/{$this->visitOne->id}/reopen", [
        'reason' => 'Percobaan buka ulang saat header lama masih punya pembayaran',
    ])->assertUnprocessable();
    $this->postJson("/api/v1/billings/{$this->visitOne->id}/cancel", [
        'reason' => 'Percobaan batalkan tagihan saat header lama masih punya pembayaran',
    ])->assertUnprocessable();

    // Jika pembayaran di header lama dibersihkan (0) lalu dibatalkan, seluruh header aktif harus nonaktif & status menjadi cancelled
    Billing::whereKey($billOne->id)->update(['bayar' => 0, 'total_bayar' => 0, 'kembali' => 0, 'status_lunas' => 'belum bayar']);
    $this->postJson("/api/v1/billings/{$this->visitOne->id}/cancel", [
        'reason' => 'Pembatalan seluruh header aktif yang belum dibayar',
    ])->assertOk()
        ->assertJsonPath('data.bill_status', 'cancelled')
        ->assertJsonPath('data.status', 'Dibatalkan')
        ->assertJsonPath('data.billing_id', null);

    expect((string) $billOne->fresh()->status)->toBe('0')
        ->and((string) $billTwoUnpaid->fresh()->status)->toBe('0');

    // 3. Tagihan yang hanya berisi biaya manual pada visitTwo -> dibatalkan -> bisa dibentuk ulang & ditambah biaya manual pengganti
    Auth::signIn($this->cashier, [Billing::MENU_LINK]);
    $this->postJson("/api/v1/billings/{$this->visitTwo->id}/items", [
        'jenis' => 'ADM',
        'name' => 'Biaya Administrasi Awal',
        'price' => 25000,
        'qty' => 1,
        'discount' => 0,
        'reason' => 'Input biaya manual awal tanpa order klinis',
    ])->assertCreated()
        ->assertJsonPath('data.bill_status', 'open')
        ->assertJsonPath('data.net_total', 25000);

    Auth::signIn($supervisor, [Billing::MENU_LINK]);
    $this->postJson("/api/v1/billings/{$this->visitTwo->id}/cancel", [
        'reason' => 'Salah input biaya manual awal',
    ])->assertOk()
        ->assertJsonPath('data.bill_status', 'cancelled')
        ->assertJsonPath('data.status', 'Dibatalkan');

    // Path A: Bentuk Ulang Tagihan (tanpa order klinis) berhasil membuka tagihan menjadi open sehingga Tambah Biaya dapat dijalankan
    Auth::signIn($this->cashier, [Billing::MENU_LINK]);
    $rebuilt = $this->postJson("/api/v1/billings/{$this->visitTwo->id}/generate")
        ->assertOk()
        ->assertJsonPath('data.bill_status', 'open')
        ->assertJsonPath('data.status', 'Belum Bayar');
    expect($rebuilt->json('data.billing_id'))->not->toBeNull();

    $this->postJson("/api/v1/billings/{$this->visitTwo->id}/items", [
        'jenis' => 'ADM',
        'name' => 'Biaya Administrasi Pengganti A',
        'price' => 30000,
        'qty' => 1,
        'discount' => 0,
        'reason' => 'Biaya pengganti setelah bentuk ulang',
    ])->assertCreated()
        ->assertJsonPath('data.bill_status', 'open')
        ->assertJsonPath('data.net_total', 30000);

    // Path B: Penambahan biaya manual pengganti langsung saat tagihan berstatus cancelled juga diterima & membuka kembali tagihan
    Auth::signIn($supervisor, [Billing::MENU_LINK]);
    $this->postJson("/api/v1/billings/{$this->visitTwo->id}/cancel", [
        'reason' => 'Batal ulang untuk uji tambah biaya langsung dari cancelled',
    ])->assertOk()
        ->assertJsonPath('data.bill_status', 'cancelled');

    Auth::signIn($this->cashier, [Billing::MENU_LINK]);
    $this->postJson("/api/v1/billings/{$this->visitTwo->id}/items", [
        'jenis' => 'AMB',
        'name' => 'Biaya Ambulance Pengganti B',
        'price' => 75000,
        'qty' => 1,
        'discount' => 0,
        'reason' => 'Penambahan biaya manual pengganti langsung saat tagihan batal',
    ])->assertCreated()
        ->assertJsonPath('data.bill_status', 'open')
        ->assertJsonPath('data.status', 'Belum Bayar')
        ->assertJsonPath('data.net_total', 75000)
        ->assertJsonPath('data.items.0.name', 'Biaya Ambulance Pengganti B');
});

it('menghitung pembayaran lintas beberapa header aktif dan memulihkan seluruh order lintas header saat dibentuk ulang', function () {
    $tariffType = TariffType::create(['kode' => 'MH1', 'nama' => 'Tarif MH', 'deskripsi' => 'MH', 'status' => 1]);
    $category = ProcedureCategory::create(['kode' => 'KMH', 'nama' => 'Kategori MH', 'deskripsi' => 'MH', 'status' => 1]);

    $procA = MedicalProcedure::create([
        'id_jenis_tarif' => $tariffType->id,
        'id_kategori' => $category->id,
        'kode' => 'TDK-MH-A',
        'nama' => 'Tindakan Header Lama',
        'harga' => 100000,
        'status' => '1',
    ]);
    $procB = MedicalProcedure::create([
        'id_jenis_tarif' => $tariffType->id,
        'id_kategori' => $category->id,
        'kode' => 'TDK-MH-B',
        'nama' => 'Tindakan Header Baru',
        'harga' => 50000,
        'status' => '1',
    ]);

    $orderA = ProcedureOrder::create([
        'id_visit' => $this->visitOne->id,
        'id_tindakan' => $procA->id,
        'qty' => 1,
        'diskon' => 0,
        'group' => 'umum',
    ]);
    $orderB = ProcedureOrder::create([
        'id_visit' => $this->visitOne->id,
        'id_tindakan' => $procB->id,
        'qty' => 1,
        'diskon' => 0,
        'group' => 'umum',
    ]);

    // 1. Pembentukan ulang lintas dua header harus memulihkan kedua tindakan senilai Rp150.000
    $oldHeader = Billing::create([
        'id_admisi' => $this->admissionOne->id,
        'id_visit' => $this->visitOne->id,
        'no_invoice' => 'INV-MH-001',
        'status_lunas' => 'belum bayar',
        'status' => '1',
        'created_at' => '2026-12-11 08:25:00',
    ]);
    $oldDetail = BillingDetail::create([
        'id_billing' => $oldHeader->id,
        'id_visit' => $this->visitOne->id,
        'jenis' => 'TDK',
        'ref_id' => $procA->id,
        'ref_id_trx_tindakan' => $orderA->id,
        'kode' => $procA->kode,
        'nama' => $procA->nama,
        'harga' => 100000,
        'jumlah_item' => 1,
        'total' => 100000,
        'diskon' => 0,
        'sub_total' => 100000,
        'status_lunas' => 'belum bayar',
        'status' => 1,
        'created_at' => '2026-12-11 08:25:00',
    ]);
    BillingItemLink::create([
        'id_visit' => $this->visitOne->id,
        'id_billing' => $oldHeader->id,
        'id_billing_detail' => $oldDetail->id,
        'source_table' => 'trx_tindakan',
        'source_id' => $orderA->id,
        'source_group_id' => null,
        'excluded_from_bill' => false,
        'created_by' => $this->cashier->id,
        'created_at' => '2026-12-11 08:25:00',
        'updated_at' => '2026-12-11 08:25:00',
    ]);

    $newHeader = Billing::create([
        'id_admisi' => $this->admissionOne->id,
        'id_visit' => $this->visitOne->id,
        'no_invoice' => 'INV-MH-002',
        'status_lunas' => 'belum bayar',
        'status' => '1',
        'created_at' => '2026-12-11 08:30:00',
    ]);
    $newDetail = BillingDetail::create([
        'id_billing' => $newHeader->id,
        'id_visit' => $this->visitOne->id,
        'jenis' => 'TDK',
        'ref_id' => $procB->id,
        'ref_id_trx_tindakan' => $orderB->id,
        'kode' => $procB->kode,
        'nama' => $procB->nama,
        'harga' => 50000,
        'jumlah_item' => 1,
        'total' => 50000,
        'diskon' => 0,
        'sub_total' => 50000,
        'status_lunas' => 'belum bayar',
        'status' => 1,
        'created_at' => '2026-12-11 08:30:00',
    ]);
    BillingItemLink::create([
        'id_visit' => $this->visitOne->id,
        'id_billing' => $newHeader->id,
        'id_billing_detail' => $newDetail->id,
        'source_table' => 'trx_tindakan',
        'source_id' => $orderB->id,
        'source_group_id' => null,
        'excluded_from_bill' => false,
        'created_by' => $this->cashier->id,
        'created_at' => '2026-12-11 08:30:00',
        'updated_at' => '2026-12-11 08:30:00',
    ]);

    Auth::signIn($this->cashier, [Billing::MENU_LINK]);
    $this->postJson("/api/v1/billings/{$this->visitOne->id}/cancel", [
        'reason' => 'Batal dua header untuk uji bentuk ulang penuh',
    ])->assertOk()
        ->assertJsonPath('data.bill_status', 'cancelled');

    $this->postJson("/api/v1/billings/{$this->visitOne->id}/generate")
        ->assertOk()
        ->assertJsonPath('data.bill_status', 'open')
        ->assertJsonPath('data.net_total', 150000)
        ->assertJsonCount(2, 'data.items');

    // 2. Pembayaran lintas beberapa header aktif (Rp60.000 + Rp50.000 = Rp110.000): parsial Rp50.000 harus Dibayar Sebagian dan sisa Rp60.000 bisa dilunasi
    $this->visitTwo->update(['status_dilayani' => 'Ya']);
    $hdrOld = Billing::create([
        'id_admisi' => $this->admissionTwo->id,
        'id_visit' => $this->visitTwo->id,
        'no_invoice' => 'INV-PAY-MH-01',
        'status_lunas' => 'belum bayar',
        'status' => '1',
        'created_at' => '2026-12-11 09:05:00',
    ]);
    BillingDetail::create([
        'id_billing' => $hdrOld->id,
        'id_visit' => $this->visitTwo->id,
        'jenis' => 'TDK',
        'kode' => 'TDK-60',
        'nama' => 'Tindakan Header 1',
        'harga' => 60000,
        'jumlah_item' => 1,
        'total' => 60000,
        'diskon' => 0,
        'sub_total' => 60000,
        'status_lunas' => 'belum bayar',
        'status' => 1,
        'created_at' => '2026-12-11 09:05:00',
    ]);
    $hdrNew = Billing::create([
        'id_admisi' => $this->admissionTwo->id,
        'id_visit' => $this->visitTwo->id,
        'no_invoice' => 'INV-PAY-MH-02',
        'status_lunas' => 'belum bayar',
        'status' => '1',
        'created_at' => '2026-12-11 09:10:00',
    ]);
    BillingDetail::create([
        'id_billing' => $hdrNew->id,
        'id_visit' => $this->visitTwo->id,
        'jenis' => 'TDK',
        'kode' => 'TDK-50',
        'nama' => 'Tindakan Header 2',
        'harga' => 50000,
        'jumlah_item' => 1,
        'total' => 50000,
        'diskon' => 0,
        'sub_total' => 50000,
        'status_lunas' => 'belum bayar',
        'status' => 1,
        'created_at' => '2026-12-11 09:10:00',
    ]);

    $this->postJson("/api/v1/billings/{$this->visitTwo->id}/confirm")
        ->assertOk()
        ->assertJsonPath('data.net_total', 110000)
        ->assertJsonPath('data.remaining_balance', 110000);

    $payPartial = $this->postJson("/api/v1/billings/{$this->visitTwo->id}/payments", [
        'payment_method' => 'Tunai',
        'amount' => 50000,
        'tendered_amount' => 50000,
        'idempotency_key' => 'mh-pay-partial-50k',
    ])->assertCreated()
        ->assertJsonPath('data.net_total', 110000)
        ->assertJsonPath('data.paid_amount', 50000)
        ->assertJsonPath('data.remaining_balance', 60000)
        ->assertJsonPath('data.status', 'Dibayar Sebagian');

    $partialPaymentId = (int) $payPartial->json('meta.payment_id');
    $this->getJson("/api/v1/billings/{$this->visitTwo->id}/payments/{$partialPaymentId}/receipt")
        ->assertOk()
        ->assertJsonPath('data.bill_total_snapshot', 110000)
        ->assertJsonPath('data.remaining_after', 60000)
        ->assertJsonPath('data.status', 'Dibayar Sebagian');

    $payRemain = $this->postJson("/api/v1/billings/{$this->visitTwo->id}/payments", [
        'payment_method' => 'Tunai',
        'amount' => 60000,
        'tendered_amount' => 60000,
        'idempotency_key' => 'mh-pay-remain-60k',
    ])->assertCreated()
        ->assertJsonPath('data.net_total', 110000)
        ->assertJsonPath('data.paid_amount', 110000)
        ->assertJsonPath('data.remaining_balance', 0)
        ->assertJsonPath('data.status', 'Lunas');

    $finalPaymentId = (int) $payRemain->json('meta.payment_id');
    $this->getJson("/api/v1/billings/{$this->visitTwo->id}/payments/{$finalPaymentId}/receipt")
        ->assertOk()
        ->assertJsonPath('data.remaining_after', 0)
        ->assertJsonPath('data.status', 'Lunas');

    expect((string) $hdrOld->fresh()->status_lunas)->toBe('sudah bayar')
        ->and((string) $hdrNew->fresh()->status_lunas)->toBe('sudah bayar');
});

it('mencegah penglipatan diskon historis saat cicilan, mempertahankan item yang dikeluarkan dengan alasan sama, dan melunaskan diskon historis 100%', function () {
    // 1. Tagihan Rp100.000 dengan diskon historis Rp20.000 pada trx_billing_detail_diskon (diskon header = 0)
    $hdrInstallment = Billing::create([
        'id_admisi' => $this->admissionOne->id,
        'id_visit' => $this->visitOne->id,
        'no_invoice' => 'INV-DISC-HIST-01',
        'status_lunas' => 'belum bayar',
        'diskon' => 0,
        'status' => '1',
        'created_at' => '2026-12-11 08:25:00',
    ]);
    BillingDetail::create([
        'id_billing' => $hdrInstallment->id,
        'id_visit' => $this->visitOne->id,
        'jenis' => 'TDK',
        'kode' => 'TDK-D20',
        'nama' => 'Tindakan Diskon Historis 20k',
        'harga' => 100000,
        'jumlah_item' => 1,
        'total' => 100000,
        'diskon' => 0,
        'sub_total' => 100000,
        'status_lunas' => 'belum bayar',
        'status' => 1,
        'created_at' => '2026-12-11 08:25:00',
    ]);
    BillingDetailDiscount::create([
        'id_billing' => $hdrInstallment->id,
        'diskon_total' => 20000,
        'harga_total' => 100000,
        'total_bayar' => 0,
        'sisa_bayar' => 80000,
        'status' => '1',
        'checklist_ke' => 1,
        'no_invoice' => 'INV-DISC-HIST-01',
        'created_at' => '2026-12-11 08:25:00',
    ]);

    Auth::signIn($this->cashier, [Billing::MENU_LINK]);
    $this->postJson("/api/v1/billings/{$this->visitOne->id}/confirm")
        ->assertOk()
        ->assertJsonPath('data.net_total', 80000)
        ->assertJsonPath('data.bill_discount', 20000)
        ->assertJsonPath('data.remaining_balance', 80000);

    // Cicilan ke-1 Rp30.000 -> diskon tidak berlipat, sisa harus tetap Rp50.000
    $pay1 = $this->postJson("/api/v1/billings/{$this->visitOne->id}/payments", [
        'payment_method' => 'Tunai',
        'amount' => 30000,
        'tendered_amount' => 30000,
        'idempotency_key' => 'hist-disc-cicil-1',
    ])->assertCreated()
        ->assertJsonPath('data.net_total', 80000)
        ->assertJsonPath('data.bill_discount', 20000)
        ->assertJsonPath('data.paid_amount', 30000)
        ->assertJsonPath('data.remaining_balance', 50000)
        ->assertJsonPath('data.status', 'Dibayar Sebagian');

    $this->getJson("/api/v1/billings/{$this->visitOne->id}/payments/{$pay1->json('meta.payment_id')}/receipt")
        ->assertOk()
        ->assertJsonPath('data.remaining_after', 50000);

    // Cicilan ke-2 Rp30.000 -> total bayar Rp60.000, sisa Rp20.000 (masih Dibayar Sebagian, bukan Lunas)
    $this->postJson("/api/v1/billings/{$this->visitOne->id}/payments", [
        'payment_method' => 'Tunai',
        'amount' => 30000,
        'tendered_amount' => 30000,
        'idempotency_key' => 'hist-disc-cicil-2',
    ])->assertCreated()
        ->assertJsonPath('data.net_total', 80000)
        ->assertJsonPath('data.bill_discount', 20000)
        ->assertJsonPath('data.paid_amount', 60000)
        ->assertJsonPath('data.remaining_balance', 20000)
        ->assertJsonPath('data.status', 'Dibayar Sebagian');

    // Pelunasan akhir Rp20.000 -> Lunas
    $this->postJson("/api/v1/billings/{$this->visitOne->id}/payments", [
        'payment_method' => 'Tunai',
        'amount' => 20000,
        'tendered_amount' => 20000,
        'idempotency_key' => 'hist-disc-cicil-3',
    ])->assertCreated()
        ->assertJsonPath('data.paid_amount', 80000)
        ->assertJsonPath('data.remaining_balance', 0)
        ->assertJsonPath('data.status', 'Lunas');

    // 2. Diskon historis 100% pada trx_billing_detail_diskon saat konfirmasi langsung menandai Lunas
    $this->visitTwo->update(['status_dilayani' => 'Ya']);
    $hdrFullDisc = Billing::create([
        'id_admisi' => $this->admissionTwo->id,
        'id_visit' => $this->visitTwo->id,
        'no_invoice' => 'INV-DISC-FULL-100',
        'status_lunas' => 'belum bayar',
        'diskon' => 0,
        'status' => '1',
        'created_at' => '2026-12-11 09:05:00',
    ]);
    BillingDetail::create([
        'id_billing' => $hdrFullDisc->id,
        'id_visit' => $this->visitTwo->id,
        'jenis' => 'TDK',
        'kode' => 'TDK-F100',
        'nama' => 'Tindakan Diskon 100%',
        'harga' => 100000,
        'jumlah_item' => 1,
        'total' => 100000,
        'diskon' => 0,
        'sub_total' => 100000,
        'status_lunas' => 'belum bayar',
        'status' => 1,
        'created_at' => '2026-12-11 09:05:00',
    ]);
    BillingDetailDiscount::create([
        'id_billing' => $hdrFullDisc->id,
        'diskon_total' => 100000,
        'harga_total' => 100000,
        'total_bayar' => 0,
        'sisa_bayar' => 0,
        'status' => '1',
        'checklist_ke' => 1,
        'no_invoice' => 'INV-DISC-FULL-100',
        'created_at' => '2026-12-11 09:05:00',
    ]);

    $this->postJson("/api/v1/billings/{$this->visitTwo->id}/confirm")
        ->assertOk()
        ->assertJsonPath('data.bill_status', 'confirmed')
        ->assertJsonPath('data.net_total', 0)
        ->assertJsonPath('data.remaining_balance', 0)
        ->assertJsonPath('data.raw_billing_status_lunas', 'sudah bayar')
        ->assertJsonPath('data.can_cancel_bill', true)
        ->assertJsonPath('data.status', 'Lunas');

    // Tagihan Rp0 terkonfirmasi yang belum menerima pembayaran wajib bisa langsung dibatalkan tanpa buka ulang konfirmasi
    $this->postJson("/api/v1/billings/{$this->visitTwo->id}/cancel", [
        'reason' => 'Pembatalan langsung tagihan Rp0 terkonfirmasi tanpa pembayaran',
    ])->assertOk()
        ->assertJsonPath('data.bill_status', 'cancelled')
        ->assertJsonPath('data.status', 'Dibatalkan');

    // 3. Item yang dikeluarkan dengan alasan 'Salah input' tetap dikeluarkan meski tagihan dibatalkan & dibentuk ulang dengan alasan yang sama
    $admThird = Admission::create([
        'id_pasien' => $this->patientTwo->id,
        'id_jenis_asuransi' => $this->umum->id,
        'waktu_admisi' => '2026-12-12 08:00:00',
        'cara_masuk' => 'poliklinik',
        'status' => ActiveFlag::Active,
        'created_at' => '2026-12-12 08:00:00',
    ]);
    $visitThird = Visit::create([
        'id_admisi' => $admThird->id,
        'id_poliklinik' => $this->polyUmum->id,
        'id_dokter' => $this->doctor->id,
        'order_visum' => 'tidak',
        'rujukan_internal' => '',
        'id_poliklinik_previous' => 0,
        'id_perawat' => 0,
        'id_user_triase' => 0,
        'id_dpjp_residen' => 0,
        'status_dilayani' => 'Ya',
        'cek_farmasi' => 'Tidak',
        'cek_lunas_visit' => 'belum bayar',
        'status' => 1,
        'created_at' => '2026-12-12 08:00:00',
    ]);

    $tariffType = TariffType::create(['kode' => 'EX1', 'nama' => 'Tarif EX', 'deskripsi' => 'EX', 'status' => 1]);
    $category = ProcedureCategory::create(['kode' => 'KEX', 'nama' => 'Kategori EX', 'deskripsi' => 'EX', 'status' => 1]);
    $procEx1 = MedicalProcedure::create([
        'id_jenis_tarif' => $tariffType->id,
        'id_kategori' => $category->id,
        'kode' => 'TDK-EX-100',
        'nama' => 'Tindakan Dikeluarkan',
        'harga' => 100000,
        'status' => '1',
    ]);
    $procEx2 = MedicalProcedure::create([
        'id_jenis_tarif' => $tariffType->id,
        'id_kategori' => $category->id,
        'kode' => 'TDK-EX-50',
        'nama' => 'Tindakan Tetap',
        'harga' => 50000,
        'status' => '1',
    ]);

    ProcedureOrder::create(['id_visit' => $visitThird->id, 'id_tindakan' => $procEx1->id, 'qty' => 1, 'diskon' => 0, 'group' => 'umum']);
    ProcedureOrder::create(['id_visit' => $visitThird->id, 'id_tindakan' => $procEx2->id, 'qty' => 1, 'diskon' => 0, 'group' => 'umum']);

    $generatedThird = $this->postJson("/api/v1/billings/{$visitThird->id}/generate")
        ->assertOk()
        ->assertJsonPath('data.net_total', 150000);

    $item100k = collect($generatedThird->json('data.items'))->firstWhere('code', 'TDK-EX-100');
    expect($item100k)->not->toBeNull();

    $this->deleteJson("/api/v1/billings/{$visitThird->id}/items/{$item100k['billing_detail_id']}", [
        'reason' => 'Salah input',
    ])->assertOk()
        ->assertJsonPath('data.net_total', 50000);

    // Simulasi catatan pra-migrasi (exclusion_scope = null) tanpa jejak audit cancel_item serta timestamp detik yang sama
    BillingItemLink::query()
        ->where('id_visit', $visitThird->id)
        ->where('id_billing_detail', (int) $item100k['billing_detail_id'])
        ->update(['exclusion_scope' => null]);
    BillingAuditLog::query()
        ->where('id_visit', $visitThird->id)
        ->where('action', 'cancel_item')
        ->delete();

    $this->postJson("/api/v1/billings/{$visitThird->id}/cancel", [
        'reason' => 'Salah input',
    ])->assertOk()
        ->assertJsonPath('data.bill_status', 'cancelled');

    // Simulasi audit cancel_bill lama yang belum menyimpan daftar cancelled_bill_link_ids
    BillingAuditLog::query()
        ->where('id_visit', $visitThird->id)
        ->where('action', 'cancel_bill')
        ->update(['after_values' => json_encode(['bill_status' => 'cancelled', 'status' => '0'])]);

    $rebuiltThird = $this->postJson("/api/v1/billings/{$visitThird->id}/generate")
        ->assertOk()
        ->assertJsonPath('data.bill_status', 'open')
        ->assertJsonPath('data.net_total', 50000)
        ->assertJsonCount(1, 'data.items');

    expect($rebuiltThird->json('data.items.0.code'))->toBe('TDK-EX-50');

    // 4. Multi-header dengan diskon historis pada header lama (Rp20.000) + diskon header baru (Rp10.000) = Rp30.000 dari bruto Rp150.000
    $admFourth = Admission::create([
        'id_pasien' => $this->patientTwo->id,
        'id_jenis_asuransi' => $this->umum->id,
        'waktu_admisi' => '2026-12-12 10:00:00',
        'cara_masuk' => 'poliklinik',
        'status' => ActiveFlag::Active,
        'created_at' => '2026-12-12 10:00:00',
    ]);
    $visitFourth = Visit::create([
        'id_admisi' => $admFourth->id,
        'id_poliklinik' => $this->polyUmum->id,
        'id_dokter' => $this->doctor->id,
        'order_visum' => 'tidak',
        'rujukan_internal' => '',
        'id_poliklinik_previous' => 0,
        'id_perawat' => 0,
        'id_user_triase' => 0,
        'id_dpjp_residen' => 0,
        'status_dilayani' => 'Ya',
        'cek_farmasi' => 'Tidak',
        'cek_lunas_visit' => 'belum bayar',
        'status' => 1,
        'created_at' => '2026-12-12 10:00:00',
    ]);
    $hdrMhDiscOld = Billing::create([
        'id_admisi' => $admFourth->id,
        'id_visit' => $visitFourth->id,
        'no_invoice' => 'INV-MH-DISC-1',
        'status_lunas' => 'belum bayar',
        'diskon' => 0,
        'status' => '1',
        'created_at' => '2026-12-12 10:05:00',
    ]);
    BillingDetail::create([
        'id_billing' => $hdrMhDiscOld->id,
        'id_visit' => $visitFourth->id,
        'jenis' => 'TDK',
        'kode' => 'TDK-MHD-1',
        'nama' => 'Tindakan Header 1',
        'harga' => 100000,
        'jumlah_item' => 1,
        'total' => 100000,
        'diskon' => 0,
        'sub_total' => 100000,
        'status_lunas' => 'belum bayar',
        'status' => 1,
        'created_at' => '2026-12-12 10:05:00',
    ]);
    BillingDetailDiscount::create([
        'id_billing' => $hdrMhDiscOld->id,
        'diskon_total' => 20000,
        'harga_total' => 100000,
        'total_bayar' => 0,
        'sisa_bayar' => 80000,
        'status' => '1',
        'checklist_ke' => 1,
        'no_invoice' => 'INV-MH-DISC-1',
        'created_at' => '2026-12-12 10:05:00',
    ]);
    $hdrMhDiscNew = Billing::create([
        'id_admisi' => $admFourth->id,
        'id_visit' => $visitFourth->id,
        'no_invoice' => 'INV-MH-DISC-2',
        'status_lunas' => 'belum bayar',
        'diskon' => 10000,
        'status' => '1',
        'created_at' => '2026-12-12 10:10:00',
    ]);
    BillingDetail::create([
        'id_billing' => $hdrMhDiscNew->id,
        'id_visit' => $visitFourth->id,
        'jenis' => 'TDK',
        'kode' => 'TDK-MHD-2',
        'nama' => 'Tindakan Header 2',
        'harga' => 50000,
        'jumlah_item' => 1,
        'total' => 50000,
        'diskon' => 0,
        'sub_total' => 50000,
        'status_lunas' => 'belum bayar',
        'status' => 1,
        'created_at' => '2026-12-12 10:10:00',
    ]);

    // Simpan ulang nominal diskon gabungan Rp30.000 tidak boleh naik menjadi Rp50.000, dan diskon Rp160.000 (> Rp150.000) wajib ditolak
    $this->putJson("/api/v1/billings/{$visitFourth->id}/discount", [
        'discount' => 30000,
        'reason' => 'Simpan ulang nominal diskon gabungan yang tampil di modal',
    ])->assertOk()
        ->assertJsonPath('data.bill_discount', 30000)
        ->assertJsonPath('data.net_total', 120000);

    $this->putJson("/api/v1/billings/{$visitFourth->id}/discount", [
        'discount' => 160000,
        'reason' => 'Percobaan melebihi subtotal layanan',
    ])->assertUnprocessable();

    $this->postJson("/api/v1/billings/{$visitFourth->id}/confirm")
        ->assertOk()
        ->assertJsonPath('data.gross_subtotal', 150000)
        ->assertJsonPath('data.bill_discount', 30000)
        ->assertJsonPath('data.net_total', 120000)
        ->assertJsonPath('data.remaining_balance', 120000);

    // Pembayaran Rp140.000 ditolak karena kewajiban bersih adalah Rp120.000
    $this->postJson("/api/v1/billings/{$visitFourth->id}/payments", [
        'payment_method' => 'Tunai',
        'amount' => 140000,
        'tendered_amount' => 140000,
        'idempotency_key' => 'mh-hist-disc-overpay',
    ])->assertUnprocessable();

    $this->postJson("/api/v1/billings/{$visitFourth->id}/payments", [
        'payment_method' => 'Tunai',
        'amount' => 120000,
        'tendered_amount' => 120000,
        'idempotency_key' => 'mh-hist-disc-exact',
    ])->assertCreated()
        ->assertJsonPath('data.bill_discount', 30000)
        ->assertJsonPath('data.net_total', 120000)
        ->assertJsonPath('data.remaining_balance', 0)
        ->assertJsonPath('data.status', 'Lunas');

    // 5. Data historis Lunas dengan harga null dan nominal Rp100.000 di kolom total wajib ditolak saat dibatalkan
    $admFifth = Admission::create([
        'id_pasien' => $this->patientTwo->id,
        'id_jenis_asuransi' => $this->umum->id,
        'waktu_admisi' => '2026-12-12 11:00:00',
        'cara_masuk' => 'poliklinik',
        'status' => ActiveFlag::Active,
        'created_at' => '2026-12-12 11:00:00',
    ]);
    $visitFifth = Visit::create([
        'id_admisi' => $admFifth->id,
        'id_poliklinik' => $this->polyUmum->id,
        'id_dokter' => $this->doctor->id,
        'order_visum' => 'tidak',
        'rujukan_internal' => '',
        'id_poliklinik_previous' => 0,
        'id_perawat' => 0,
        'id_user_triase' => 0,
        'id_dpjp_residen' => 0,
        'status_dilayani' => 'Ya',
        'cek_farmasi' => 'Tidak',
        'cek_lunas_visit' => 'sudah bayar',
        'status' => 1,
        'created_at' => '2026-12-12 11:00:00',
    ]);
    $hdrLegacyTotalSettled = Billing::create([
        'id_admisi' => $admFifth->id,
        'id_visit' => $visitFifth->id,
        'no_invoice' => 'INV-LGC-TOTAL-100K',
        'status_lunas' => 'sudah bayar',
        'bayar' => null,
        'total_bayar' => null,
        'kembali' => null,
        'diskon' => 0,
        'status' => '1',
        'created_at' => '2026-12-12 11:05:00',
    ]);
    $detailLegacyTotalSettled = BillingDetail::create([
        'id_billing' => $hdrLegacyTotalSettled->id,
        'id_visit' => $visitFifth->id,
        'jenis' => 'TDK',
        'kode' => 'TDK-LGC-TOT',
        'nama' => 'Tindakan Legacy Kolom Total',
        'harga' => null,
        'jumlah_item' => 0,
        'total' => 100000,
        'diskon' => 0,
        'sub_total' => 0,
        'status_lunas' => 'sudah bayar',
        'status' => 1,
        'created_at' => '2026-12-12 11:05:00',
    ]);

    $this->getJson("/api/v1/billings/{$visitFifth->id}")
        ->assertOk()
        ->assertJsonPath('data.net_total', 100000)
        ->assertJsonPath('data.status', 'Lunas')
        ->assertJsonPath('data.can_cancel_bill', false);

    $this->postJson("/api/v1/billings/{$visitFifth->id}/cancel", [
        'reason' => 'Percobaan batalkan tagihan historis Lunas kolom total',
    ])->assertUnprocessable();

    expect((string) $hdrLegacyTotalSettled->fresh()->status)->toBe('1')
        ->and((int) $detailLegacyTotalSettled->fresh()->status)->toBe(1);

    // 6. Pembalikan cicilan pertama (Rp30.000) saat cicilan kedua (Rp20.000) masih aktif wajib mengarahkan detail ke catatan cicilan aktif
    $admSixth = Admission::create([
        'id_pasien' => $this->patientTwo->id,
        'id_jenis_asuransi' => $this->umum->id,
        'waktu_admisi' => '2026-12-12 12:00:00',
        'cara_masuk' => 'poliklinik',
        'status' => ActiveFlag::Active,
        'created_at' => '2026-12-12 12:00:00',
    ]);
    $visitSixth = Visit::create([
        'id_admisi' => $admSixth->id,
        'id_poliklinik' => $this->polyUmum->id,
        'id_dokter' => $this->doctor->id,
        'order_visum' => 'tidak',
        'rujukan_internal' => '',
        'id_poliklinik_previous' => 0,
        'id_perawat' => 0,
        'id_user_triase' => 0,
        'id_dpjp_residen' => 0,
        'status_dilayani' => 'Ya',
        'cek_farmasi' => 'Tidak',
        'cek_lunas_visit' => 'belum bayar',
        'status' => 1,
        'created_at' => '2026-12-12 12:00:00',
    ]);
    $hdrInstallRev = Billing::create([
        'id_admisi' => $admSixth->id,
        'id_visit' => $visitSixth->id,
        'no_invoice' => 'INV-REV-INST-01',
        'status_lunas' => 'belum bayar',
        'diskon' => 0,
        'status' => '1',
        'created_at' => '2026-12-12 12:05:00',
    ]);
    $detailInstallRev = BillingDetail::create([
        'id_billing' => $hdrInstallRev->id,
        'id_visit' => $visitSixth->id,
        'jenis' => 'TDK',
        'kode' => 'TDK-REV-100',
        'nama' => 'Tindakan Uji Reversal Cicilan',
        'harga' => 100000,
        'jumlah_item' => 1,
        'total' => 100000,
        'diskon' => 0,
        'sub_total' => 100000,
        'status_lunas' => 'belum bayar',
        'status' => 1,
        'created_at' => '2026-12-12 12:05:00',
    ]);

    $this->postJson("/api/v1/billings/{$visitSixth->id}/confirm")->assertOk();

    $inst1 = $this->postJson("/api/v1/billings/{$visitSixth->id}/payments", [
        'payment_method' => 'Tunai',
        'amount' => 30000,
        'tendered_amount' => 30000,
        'idempotency_key' => 'rev-inst-1',
    ])->assertCreated();
    $inst2 = $this->postJson("/api/v1/billings/{$visitSixth->id}/payments", [
        'payment_method' => 'Tunai',
        'amount' => 20000,
        'tendered_amount' => 20000,
        'idempotency_key' => 'rev-inst-2',
    ])->assertCreated();

    $payment1 = BillingPayment::query()->findOrFail((int) $inst1->json('meta.payment_id'));
    $payment2 = BillingPayment::query()->findOrFail((int) $inst2->json('meta.payment_id'));
    expect((int) $detailInstallRev->fresh()->id_billing_detail_diskon)->toBe((int) $payment1->id_discount_record);

    $supPosRev = Position::create(['kode' => 'SPV-REV', 'jabatan' => 'Supervisor Keuangan', 'deskripsi' => 'Keuangan', 'status' => ActiveFlag::Active]);
    $supEmpRev = Employee::create([
        'id_mpi' => MasterPersonIndex::create(['nama' => 'Supervisor Uji Reversal', 'no_hp' => '081900002', 'status' => ActiveFlag::Active])->id,
        'nip' => '9988002',
        'id_jabatan' => $supPosRev->id,
        'status' => ActiveFlag::Active,
    ]);
    $supRev = User::factory()->create(['id_pegawai' => $supEmpRev->id, 'nama' => 'Supervisor Uji Reversal']);
    Auth::signIn($supRev, [Billing::MENU_LINK]);

    $this->postJson("/api/v1/billings/{$visitSixth->id}/payments/{$payment1->id}/reverse", [
        'reason' => 'Pembalikan cicilan pertama untuk menguji pointer detail diskon',
    ])->assertOk()
        ->assertJsonPath('data.paid_amount', 20000)
        ->assertJsonPath('data.remaining_balance', 80000)
        ->assertJsonPath('data.status', 'Dibayar Sebagian');

    expect((int) $detailInstallRev->fresh()->id_billing_detail_diskon)->toBe((int) $payment2->id_discount_record);

    // 7. Fail-closed pra-migrasi penuh (kedua tautan exclusion_scope=null tanpa audit cancel_item maupun cancelled_bill_link_ids): item terkecuali tidak pernah ikut tertagih kembali
    $admSeventh = Admission::create([
        'id_pasien' => $this->patientTwo->id,
        'id_jenis_asuransi' => $this->umum->id,
        'waktu_admisi' => '2026-12-12 13:00:00',
        'cara_masuk' => 'poliklinik',
        'status' => ActiveFlag::Active,
        'created_at' => '2026-12-12 13:00:00',
    ]);
    $visitSeventh = Visit::create([
        'id_admisi' => $admSeventh->id,
        'id_poliklinik' => $this->polyUmum->id,
        'id_dokter' => $this->doctor->id,
        'order_visum' => 'tidak',
        'rujukan_internal' => '',
        'id_poliklinik_previous' => 0,
        'id_perawat' => 0,
        'id_user_triase' => 0,
        'id_dpjp_residen' => 0,
        'status_dilayani' => 'Ya',
        'cek_farmasi' => 'Tidak',
        'cek_lunas_visit' => 'belum bayar',
        'status' => 1,
        'created_at' => '2026-12-12 13:00:00',
    ]);
    ProcedureOrder::create(['id_visit' => $visitSeventh->id, 'id_tindakan' => $procEx1->id, 'qty' => 1, 'diskon' => 0, 'group' => 'umum']);
    ProcedureOrder::create(['id_visit' => $visitSeventh->id, 'id_tindakan' => $procEx2->id, 'qty' => 1, 'diskon' => 0, 'group' => 'umum']);

    Auth::signIn($this->cashier, [Billing::MENU_LINK]);
    $gen7 = $this->postJson("/api/v1/billings/{$visitSeventh->id}/generate")->assertOk();
    $item7_100k = collect($gen7->json('data.items'))->firstWhere('code', 'TDK-EX-100');
    $this->deleteJson("/api/v1/billings/{$visitSeventh->id}/items/{$item7_100k['billing_detail_id']}", ['reason' => 'Salah input'])->assertOk();
    $this->postJson("/api/v1/billings/{$visitSeventh->id}/cancel", ['reason' => 'Salah input'])->assertOk();
    BillingItemLink::query()->where('id_visit', $visitSeventh->id)->update(['exclusion_scope' => null]);
    BillingAuditLog::query()->where('id_visit', $visitSeventh->id)->where('action', 'cancel_item')->delete();
    BillingAuditLog::query()->where('id_visit', $visitSeventh->id)->where('action', 'cancel_bill')->update([
        'after_values' => json_encode(['bill_status' => 'cancelled', 'status' => '0']),
    ]);

    $detail7 = $this->getJson("/api/v1/billings/{$visitSeventh->id}")
        ->assertOk()
        ->assertJsonPath('data.needs_reconciliation', true)
        ->assertJsonPath('data.status', 'Perlu Rekonsiliasi')
        ->assertJsonCount(2, 'data.ambiguous_cancellation_items');
    expect($detail7->json('data.reconciliation_reason'))->not->toBeEmpty();

    $this->postJson("/api/v1/billings/{$visitSeventh->id}/generate")
        ->assertUnprocessable();

    $this->postJson("/api/v1/billings/{$visitSeventh->id}/items", [
        'jenis' => 'ADM',
        'name' => 'Biaya Manual Bypass Rekonsiliasi',
        'price' => 20000,
        'qty' => 1,
        'idempotency_key' => 'blocked-manual-during-reconcile',
    ])->assertUnprocessable();

    $cand7_50k = collect($detail7->json('data.ambiguous_cancellation_items'))
        ->firstWhere('code', 'TDK-EX-50');
    expect($cand7_50k)->not->toBeNull();

    $this->postJson("/api/v1/billings/{$visitSeventh->id}/reconcile-legacy", [
        'resolution' => 'restore',
        'restore_link_ids' => [$cand7_50k['link_id']],
        'reason' => 'Pulihkan tindakan Rp50rb yang ikut terbawa saat pembatalan tagihan lama',
    ])->assertOk()
        ->assertJsonPath('data.needs_reconciliation', false)
        ->assertJsonPath('data.status', 'Dibatalkan');

    $this->postJson("/api/v1/billings/{$visitSeventh->id}/generate")
        ->assertOk()
        ->assertJsonPath('data.bill_status', 'open')
        ->assertJsonPath('data.net_total', 50000)
        ->assertJsonCount(1, 'data.items');

    // 8. Rincian historis tanpa header (id_billing = null, id_visit = visit) ikut dihitung dan dilunasi di ProcessBillingPayment
    $admEighth = Admission::create([
        'id_pasien' => $this->patientTwo->id,
        'id_jenis_asuransi' => $this->umum->id,
        'waktu_admisi' => '2026-12-12 14:00:00',
        'cara_masuk' => 'poliklinik',
        'status' => ActiveFlag::Active,
        'created_at' => '2026-12-12 14:00:00',
    ]);
    $visitEighth = Visit::create([
        'id_admisi' => $admEighth->id,
        'id_poliklinik' => $this->polyUmum->id,
        'id_dokter' => $this->doctor->id,
        'order_visum' => 'tidak',
        'rujukan_internal' => '',
        'id_poliklinik_previous' => 0,
        'id_perawat' => 0,
        'id_user_triase' => 0,
        'id_dpjp_residen' => 0,
        'status_dilayani' => 'Ya',
        'cek_farmasi' => 'Tidak',
        'cek_lunas_visit' => 'belum bayar',
        'status' => 1,
        'created_at' => '2026-12-12 14:00:00',
    ]);
    $hdrOrphan = Billing::create([
        'id_admisi' => $admEighth->id,
        'id_visit' => $visitEighth->id,
        'no_invoice' => 'INV-ORPHAN-DETAIL',
        'status_lunas' => 'belum bayar',
        'diskon' => 0,
        'status' => '1',
        'created_at' => '2026-12-12 14:05:00',
    ]);
    BillingDetail::create([
        'id_billing' => $hdrOrphan->id,
        'id_visit' => $visitEighth->id,
        'jenis' => 'TDK',
        'kode' => 'TDK-HDR-40K',
        'nama' => 'Tindakan Header 40k',
        'harga' => 40000,
        'jumlah_item' => 1,
        'total' => 40000,
        'diskon' => 0,
        'sub_total' => 40000,
        'status_lunas' => 'belum bayar',
        'status' => 1,
        'created_at' => '2026-12-12 14:05:00',
    ]);
    BillingDetail::create([
        'id_billing' => null,
        'id_visit' => $visitEighth->id,
        'jenis' => 'TDK',
        'kode' => 'TDK-ORPH-60K',
        'nama' => 'Tindakan Tanpa Header 60k',
        'harga' => 60000,
        'jumlah_item' => 1,
        'total' => 60000,
        'diskon' => 0,
        'sub_total' => 60000,
        'status_lunas' => 'belum bayar',
        'status' => 1,
        'created_at' => '2026-12-12 14:05:00',
    ]);

    $this->postJson("/api/v1/billings/{$visitEighth->id}/confirm")
        ->assertOk()
        ->assertJsonPath('data.net_total', 100000)
        ->assertJsonPath('data.remaining_balance', 100000);

    $this->postJson("/api/v1/billings/{$visitEighth->id}/payments", [
        'payment_method' => 'Tunai',
        'amount' => 40000,
        'tendered_amount' => 40000,
        'idempotency_key' => 'orphan-pay-40k',
    ])->assertCreated()
        ->assertJsonPath('data.net_total', 100000)
        ->assertJsonPath('data.paid_amount', 40000)
        ->assertJsonPath('data.remaining_balance', 60000)
        ->assertJsonPath('data.status', 'Dibayar Sebagian');

    $this->postJson("/api/v1/billings/{$visitEighth->id}/payments", [
        'payment_method' => 'Tunai',
        'amount' => 60000,
        'tendered_amount' => 60000,
        'idempotency_key' => 'orphan-pay-60k',
    ])->assertCreated()
        ->assertJsonPath('data.net_total', 100000)
        ->assertJsonPath('data.paid_amount', 100000)
        ->assertJsonPath('data.remaining_balance', 0)
        ->assertJsonPath('data.status', 'Lunas');

    // 9. Kunjungan tanpa header trx_billing sama sekali (hanya rincian orphan id_billing = null) dapat dibentuk, dikonfirmasi, dan dibayar
    $admNinth = Admission::create([
        'id_pasien' => $this->patientTwo->id,
        'id_jenis_asuransi' => $this->umum->id,
        'waktu_admisi' => '2026-12-12 15:00:00',
        'cara_masuk' => 'poliklinik',
        'status' => ActiveFlag::Active,
        'created_at' => '2026-12-12 15:00:00',
    ]);
    $visitNinth = Visit::create([
        'id_admisi' => $admNinth->id,
        'id_poliklinik' => $this->polyUmum->id,
        'id_dokter' => $this->doctor->id,
        'order_visum' => 'tidak',
        'rujukan_internal' => '',
        'id_poliklinik_previous' => 0,
        'id_perawat' => 0,
        'id_user_triase' => 0,
        'id_dpjp_residen' => 0,
        'status_dilayani' => 'Ya',
        'cek_farmasi' => 'Tidak',
        'cek_lunas_visit' => 'belum bayar',
        'status' => 1,
        'created_at' => '2026-12-12 15:00:00',
    ]);
    BillingDetail::create([
        'id_billing' => null,
        'id_visit' => $visitNinth->id,
        'jenis' => 'TDK',
        'kode' => 'TDK-ZERO-HDR-60K',
        'nama' => 'Tindakan Historis Tanpa Header Sama Sekali',
        'harga' => 60000,
        'jumlah_item' => 1,
        'total' => 60000,
        'diskon' => 0,
        'sub_total' => 60000,
        'status_lunas' => 'belum bayar',
        'status' => 1,
        'created_at' => '2026-12-12 15:05:00',
    ]);

    $this->getJson("/api/v1/billings/{$visitNinth->id}")
        ->assertOk()
        ->assertJsonPath('data.billing_id', null)
        ->assertJsonPath('data.net_total', 60000)
        ->assertJsonPath('data.remaining_balance', 60000);

    $generated9 = $this->postJson("/api/v1/billings/{$visitNinth->id}/generate")
        ->assertOk()
        ->assertJsonPath('data.net_total', 60000)
        ->assertJsonPath('data.remaining_balance', 60000);
    expect($generated9->json('data.billing_id'))->not->toBeNull();

    $this->postJson("/api/v1/billings/{$visitNinth->id}/confirm")
        ->assertOk()
        ->assertJsonPath('data.bill_status', 'confirmed');

    $this->postJson("/api/v1/billings/{$visitNinth->id}/payments", [
        'payment_method' => 'Tunai',
        'amount' => 60000,
        'tendered_amount' => 60000,
        'idempotency_key' => 'zero-hdr-orphan-pay-60k',
    ])->assertCreated()
        ->assertJsonPath('data.net_total', 60000)
        ->assertJsonPath('data.paid_amount', 60000)
        ->assertJsonPath('data.remaining_balance', 0)
        ->assertJsonPath('data.status', 'Lunas');

    // 10. Rincian historis tanpa header bertanda 'sudah bayar' tetap Lunas, tidak dapat dibentuk ulang sebagai tagihan belum bayar, dan tidak tertagih ganda saat ada order baru
    $admTenth = Admission::create([
        'id_pasien' => $this->patientTwo->id,
        'id_jenis_asuransi' => $this->umum->id,
        'waktu_admisi' => '2026-12-12 16:00:00',
        'cara_masuk' => 'poliklinik',
        'status' => ActiveFlag::Active,
        'created_at' => '2026-12-12 16:00:00',
    ]);
    $visitTenth = Visit::create([
        'id_admisi' => $admTenth->id,
        'id_poliklinik' => $this->polyUmum->id,
        'id_dokter' => $this->doctor->id,
        'order_visum' => 'tidak',
        'rujukan_internal' => '',
        'id_poliklinik_previous' => 0,
        'id_perawat' => 0,
        'id_user_triase' => 0,
        'id_dpjp_residen' => 0,
        'status_dilayani' => 'Ya',
        'cek_farmasi' => 'Tidak',
        'cek_lunas_visit' => 'sudah bayar',
        'status' => 1,
        'created_at' => '2026-12-12 16:00:00',
    ]);
    $paidOrphan10 = BillingDetail::create([
        'id_billing' => null,
        'id_visit' => $visitTenth->id,
        'jenis' => 'TDK',
        'kode' => 'TDK-ORPH-PAID-60K',
        'nama' => 'Tindakan Historis Tanpa Header Sudah Lunas',
        'harga' => 60000,
        'jumlah_item' => 1,
        'total' => 60000,
        'diskon' => 0,
        'sub_total' => 60000,
        'status_lunas' => 'sudah bayar',
        'status' => 1,
        'created_at' => '2026-12-12 16:05:00',
    ]);

    $this->getJson("/api/v1/billings/{$visitTenth->id}")
        ->assertOk()
        ->assertJsonPath('data.status', 'Lunas')
        ->assertJsonPath('data.paid_amount', 60000)
        ->assertJsonPath('data.remaining_balance', 0)
        ->assertJsonPath('data.can_pay', false);

    $this->postJson("/api/v1/billings/{$visitTenth->id}/generate")
        ->assertUnprocessable();
    expect($paidOrphan10->fresh()->status_lunas)->toBe('sudah bayar');

    ProcedureOrder::create(['id_visit' => $visitTenth->id, 'id_tindakan' => $procEx2->id, 'qty' => 1, 'diskon' => 0, 'group' => 'umum']);

    $this->postJson("/api/v1/billings/{$visitTenth->id}/generate")
        ->assertOk()
        ->assertJsonPath('data.net_total', 110000)
        ->assertJsonPath('data.paid_amount', 60000)
        ->assertJsonPath('data.remaining_balance', 50000);
    expect($paidOrphan10->fresh()->status_lunas)->toBe('sudah bayar');
    expect($paidOrphan10->fresh()->id_billing)->toBeNull();

    $this->postJson("/api/v1/billings/{$visitTenth->id}/confirm")->assertOk();

    $this->postJson("/api/v1/billings/{$visitTenth->id}/payments", [
        'payment_method' => 'Tunai',
        'amount' => 60000,
        'tendered_amount' => 60000,
        'idempotency_key' => 'paid-orphan-overpay-check',
    ])->assertUnprocessable();

    $this->postJson("/api/v1/billings/{$visitTenth->id}/payments", [
        'payment_method' => 'Tunai',
        'amount' => 50000,
        'tendered_amount' => 50000,
        'idempotency_key' => 'paid-orphan-remaining-50k',
    ])->assertCreated()
        ->assertJsonPath('data.net_total', 110000)
        ->assertJsonPath('data.paid_amount', 110000)
        ->assertJsonPath('data.remaining_balance', 0)
        ->assertJsonPath('data.status', 'Lunas');
});
