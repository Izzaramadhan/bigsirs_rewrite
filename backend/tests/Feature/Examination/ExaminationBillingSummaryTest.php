<?php

use App\Enums\ActiveFlag;
use App\Enums\GuarantorType;
use App\Enums\PolyclinicServiceType;
use App\Models\Admission\Admission;
use App\Models\Admission\Visit;
use App\Models\Billing\Billing;
use App\Models\Billing\BillingDetail;
use App\Models\Billing\BillingDetailDiscount;
use App\Models\Examination\ClinicalExamination;
use App\Models\Examination\ProcedureOrder;
use App\Models\MasterData\Doctor;
use App\Models\MasterData\Guarantor;
use App\Models\MasterData\MasterPersonIndex;
use App\Models\MasterData\MedicalProcedure;
use App\Models\MasterData\MedicalProcedureTariffComponent;
use App\Models\MasterData\Polyclinic;
use App\Models\MasterData\ProcedureCategory;
use App\Models\MasterData\Specialization;
use App\Models\MasterData\TariffComponent;
use App\Models\MasterData\TariffType;
use App\Models\MasterData\TariffTypeComponent;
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

    $patientPerson = MasterPersonIndex::create([
        'no_ktp' => '3404011205950033',
        'nama' => 'Hendra Kusuma',
        'gender' => 'L',
        'no_hp' => '08177773333',
        'status' => ActiveFlag::Active,
    ]);
    $patient = Patient::create([
        'id_mpi' => $patientPerson->id,
        'id_jenis_asuransi' => $umum->id,
        'no_bpjs' => '',
        'no_rm' => '000801',
        'alergi' => 'tidak',
        'ket_alergi' => '',
        'status' => ActiveFlag::Active,
    ]);

    $this->admission = Admission::create([
        'id_pasien' => $patient->id,
        'id_jenis_asuransi' => $umum->id,
        'waktu_admisi' => '2026-12-11 08:00:00',
        'cara_masuk' => 'poliklinik',
        'status' => ActiveFlag::Active,
        'created_at' => '2026-12-11 08:00:00',
    ]);
    $this->visit = Visit::create([
        'id_admisi' => $this->admission->id,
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

    $tariffType = TariffType::create(['kode' => 'REG', 'nama' => 'Reguler', 'deskripsi' => 'Reguler', 'status' => 1]);
    $procCat = ProcedureCategory::create(['kode' => 'POL', 'nama' => 'Poliklinik', 'deskripsi' => 'Poliklinik', 'status' => 1]);
    $jaspelComp = TariffComponent::create(['kode' => 'jaspel', 'nama' => 'Jaspel', 'deskripsi' => 'Jaspel', 'status' => ActiveFlag::Active]);
    $mapComp = TariffTypeComponent::create(['id_jenis_tarif' => $tariffType->id, 'id_komponen' => $jaspelComp->id, 'persen' => 40, 'status' => ActiveFlag::Active]);

    $this->procBilled = MedicalProcedure::create([
        'id_jenis_tarif' => $tariffType->id,
        'id_kategori' => $procCat->id,
        'kode' => 'TDK-KSL',
        'nama' => 'Konsultasi Dokter',
        'harga' => 60000,
        'status' => '1',
    ]);
    MedicalProcedureTariffComponent::create([
        'id_tarif_tindakan' => $this->procBilled->id,
        'id_map_jenis_tarif_komponen' => $mapComp->id,
        'harga' => 24000,
        'status' => '1',
    ]);

    $this->procUnbilled = MedicalProcedure::create([
        'id_jenis_tarif' => $tariffType->id,
        'id_kategori' => $procCat->id,
        'kode' => 'TDK-NEB',
        'nama' => 'Nebulizer',
        'harga' => 45000,
        'status' => '1',
    ]);
});

it('memberi akses ringkasan tagihan kunjungan baca-saja untuk pemeriksaan tanpa membuka modul kasir billing', function () {
    Auth::signIn($this->clinician, [ClinicalExamination::MENU_LINK]);

    $this->getJson("/api/v1/examinations/{$this->visit->id}/billing")
        ->assertOk()
        ->assertJsonPath('data.visit_id', $this->visit->id)
        ->assertJsonPath('data.read_only_mode', true)
        ->assertJsonPath('data.payment_enabled', false);

    $this->getJson('/api/v1/examinations/999999/billing')->assertNotFound();

    // Modul kasir /billings tetap terlarang bagi akun pemeriksaan-only
    $this->getJson('/api/v1/billings')->assertForbidden();
    $this->getJson("/api/v1/billings/{$this->visit->id}")->assertForbidden();

    // Tanpa menu pemeriksaan/ harus ditolak
    Auth::signIn($this->clinician, [Admission::MENU_LINK]);
    $this->getJson("/api/v1/examinations/{$this->visit->id}/billing")->assertForbidden();
});

it('merekonsiliasi layanan pemeriksaan tanpa menghitung ganda rincian billing yang sudah masuk trx_billing_detail', function () {
    $trxProc1 = ProcedureOrder::create([
        'id_visit' => $this->visit->id,
        'id_tindakan' => $this->procBilled->id,
        'qty' => 1,
        'group' => 'umum',
        'status' => 1,
        'created_at' => '2026-12-11 08:15:00',
    ]);
    ProcedureOrder::create([
        'id_visit' => $this->visit->id,
        'id_tindakan' => $this->procUnbilled->id,
        'qty' => 2,
        'group' => 'umum',
        'status' => 1,
        'created_at' => '2026-12-11 08:20:00',
    ]);

    $billing = Billing::create([
        'id_admisi' => $this->admission->id,
        'id_visit' => $this->visit->id,
        'no_invoice' => 'INV-EXAM-001',
        'diskon' => 5000,
        'bayar' => 30000,
        'status_lunas' => 'kurang bayar',
        'status' => '1',
        'created_at' => '2026-12-11 08:30:00',
    ]);

    $bdProc = BillingDetail::create([
        'id_billing' => $billing->id,
        'id_visit' => $this->visit->id,
        'jenis' => 'TDK',
        'ref_id' => $this->procBilled->id,
        'ref_id_trx_tindakan' => $trxProc1->id,
        'kode' => 'TDK-KSL',
        'nama' => 'Konsultasi Dokter',
        'harga' => 60000,
        'jumlah_item' => 1,
        'total' => 60000,
        'sub_total' => 60000,
        'status_lunas' => 'belum bayar',
        'status' => 1,
        'created_at' => '2026-12-11 08:30:00',
    ]);

    BillingDetailDiscount::create([
        'id_billing' => $billing->id,
        'checklist_ke' => 1,
        'no_invoice' => 'INV-EXAM-001',
        'cara_bayar' => 'Tunai',
        'harga_total' => 60000,
        'diskon_total' => 5000,
        'total_bayar' => 30000,
        'sisa_bayar' => 25000,
        'status' => '1',
        'created_at' => '2026-12-11 08:30:00',
    ]);

    Auth::signIn($this->clinician, [ClinicalExamination::MENU_LINK]);

    $response = $this->getJson("/api/v1/examinations/{$this->visit->id}/billing")->assertOk();

    // 60.000 (sudah di trx_billing_detail, tidak terhitung ganda) + 2 x 45.000 (belum masuk billing) = 150.000
    // Diskon 5.000, bayar 30.000 -> sisa 115.000
    $response->assertJsonPath('data.verified_subtotal', 150000)
        ->assertJsonPath('data.recorded_discount', 5000)
        ->assertJsonPath('data.paid_amount', 30000)
        ->assertJsonPath('data.remaining_balance', 115000)
        ->assertJsonPath('data.reconciliation.billed_detail_count', 1)
        ->assertJsonPath('data.reconciliation.unbilled_source_count', 1)
        ->assertJsonPath('data.reconciliation.deduplicated_source_count', 1)
        ->assertJsonCount(2, 'data.items');

    // Trigger INSERTJASPELTDK di MySQL 5.7 mengisi harga_jaspel = 24000
    if (DB::connection()->getDriverName() === 'mysql') {
        expect((int) $bdProc->fresh()->harga_jaspel)->toBe(24000);
    }
});
