<?php

use App\Enums\ActiveFlag;
use App\Enums\GuarantorType;
use App\Enums\PolyclinicServiceType;
use App\Models\Admission\Admission;
use App\Models\Admission\Visit;
use App\Models\Examination\ClinicalExamination;
use App\Models\Examination\PatientDiagnosis;
use App\Models\Examination\PrescriptionCompound;
use App\Models\Examination\PrescriptionOrder;
use App\Models\Examination\PrescriptionOrderItem;
use App\Models\Examination\ProcedureOrder;
use App\Models\Logistics\Invoice;
use App\Models\Logistics\InvoiceDetail;
use App\Models\Logistics\StockLog;
use App\Models\MasterData\Doctor;
use App\Models\MasterData\Guarantor;
use App\Models\MasterData\Icd10Code;
use App\Models\MasterData\MasterPersonIndex;
use App\Models\MasterData\MedicalProcedure;
use App\Models\MasterData\Medicine;
use App\Models\MasterData\MedicineCategory;
use App\Models\MasterData\MedicineUnit;
use App\Models\MasterData\Polyclinic;
use App\Models\MasterData\ProcedureCategory;
use App\Models\MasterData\Specialization;
use App\Models\MasterData\Supplier;
use App\Models\MasterData\TariffType;
use App\Models\MasterData\Warehouse;
use App\Models\Registration\Patient;
use App\Models\User;
use Tests\Support\Auth;

beforeEach(function () {
    $this->clinician = User::factory()->create();

    $this->umum = Guarantor::create([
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
        'no_str' => 'STR-DOC-01',
        'status' => ActiveFlag::Active,
    ]);

    $this->patientPerson = MasterPersonIndex::create([
        'no_ktp' => '3404011205950002',
        'nama' => 'Sari Wulandari',
        'gender' => 'P',
        'tempat_lahir' => 'Yogyakarta',
        'tgl_lahir' => '1993-02-14',
        'alamat' => 'Jl. Magelang Km 5',
        'no_hp' => '08188888888',
        'gol_darah' => 'A',
        'alergi_obat' => 'Penisilin',
        'alergi_makanan' => 'Udang',
        'alergi_lainnya' => '',
        'status' => ActiveFlag::Active,
    ]);

    $this->patient = Patient::create([
        'id_mpi' => $this->patientPerson->id,
        'id_jenis_asuransi' => $this->umum->id,
        'no_bpjs' => '',
        'no_rm' => '000201',
        'alergi' => 'tidak',
        'ket_alergi' => '',
        'status' => ActiveFlag::Active,
    ]);

    $otherPerson = MasterPersonIndex::create([
        'no_ktp' => '3404011205950009',
        'nama' => 'Pasien Lain',
        'gender' => 'L',
        'no_hp' => '08177777777',
        'status' => ActiveFlag::Active,
    ]);
    $otherPatient = Patient::create([
        'id_mpi' => $otherPerson->id,
        'id_jenis_asuransi' => $this->umum->id,
        'no_bpjs' => '',
        'no_rm' => '000299',
        'alergi' => 'tidak',
        'ket_alergi' => '',
        'status' => ActiveFlag::Active,
    ]);

    $adm1 = Admission::create([
        'id_pasien' => $this->patient->id,
        'id_jenis_asuransi' => $this->umum->id,
        'waktu_admisi' => '2026-12-08 08:30:00',
        'cara_masuk' => 'poliklinik',
        'alasan_datang' => 'Batuk dan demam',
        'status' => ActiveFlag::Active,
        'created_at' => '2026-12-08 08:30:00',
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
        'status_dilayani' => 'Ya',
        'status' => 1,
        'created_at' => '2026-12-08 08:30:00',
    ]);

    $adm2 = Admission::create([
        'id_pasien' => $this->patient->id,
        'id_jenis_asuransi' => $this->umum->id,
        'waktu_admisi' => '2026-12-10 09:00:00',
        'cara_masuk' => 'poliklinik',
        'alasan_datang' => 'Kontrol lanjutan',
        'status' => ActiveFlag::Active,
        'created_at' => '2026-12-10 09:00:00',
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
        'created_at' => '2026-12-10 09:00:00',
    ]);

    $admOther = Admission::create([
        'id_pasien' => $otherPatient->id,
        'id_jenis_asuransi' => $this->umum->id,
        'waktu_admisi' => '2026-12-09 10:00:00',
        'cara_masuk' => 'poliklinik',
        'alasan_datang' => 'Kontrol pasien lain',
        'status' => ActiveFlag::Active,
        'created_at' => '2026-12-09 10:00:00',
    ]);
    $this->otherPatientVisit = Visit::create([
        'id_admisi' => $admOther->id,
        'id_poliklinik' => $this->polyUmum->id,
        'id_dokter' => $this->doctor->id,
        'order_visum' => 'tidak',
        'rujukan_internal' => '',
        'id_poliklinik_previous' => 0,
        'id_perawat' => 0,
        'id_user_triase' => 0,
        'id_dpjp_residen' => 0,
        'status_dilayani' => 'Ya',
        'status' => 1,
        'created_at' => '2026-12-09 10:00:00',
    ]);
});

it('mengisi riwayat kunjungan dari transaksi diagnosis, tindakan, dan resep historis secara terisolasi', function () {
    $icdPrimary = Icd10Code::create([
        'code' => 'J06.9',
        'code_root' => 'J06',
        'nama' => 'Infeksi Saluran Pernapasan Akut',
        'status' => ActiveFlag::Active,
    ]);
    $icdSecondary = Icd10Code::create([
        'code' => 'R50.9',
        'code_root' => 'R50',
        'nama' => 'Demam Tidak Spesifik',
        'status' => ActiveFlag::Active,
    ]);
    $icdCurrent = Icd10Code::create([
        'code' => 'I10',
        'code_root' => 'I10',
        'nama' => 'Hipertensi Esensial',
        'status' => ActiveFlag::Active,
    ]);
    $icdOtherPatient = Icd10Code::create([
        'code' => 'K30',
        'code_root' => 'K30',
        'nama' => 'Dispepsia',
        'status' => ActiveFlag::Active,
    ]);

    PatientDiagnosis::create([
        'id_visit' => $this->visitOne->id,
        'id_diagnosa' => $icdSecondary->id,
        'kasus' => 'Kasus Baru',
        'group' => 'umum',
        'kategori' => 'Sekunder',
        'catatan' => 'Keluhan tambahan',
        'status' => 1,
    ]);
    PatientDiagnosis::create([
        'id_visit' => $this->visitOne->id,
        'id_diagnosa' => $icdPrimary->id,
        'kasus' => 'Kasus Baru',
        'group' => 'umum',
        'kategori' => 'Primer',
        'catatan' => 'Diagnosis utama',
        'status' => 1,
    ]);
    // Diagnosis di visitTwo (aktif) & pasien lain tidak boleh bocor ke visit_history visitTwo
    PatientDiagnosis::create([
        'id_visit' => $this->visitTwo->id,
        'id_diagnosa' => $icdCurrent->id,
        'kasus' => 'Kasus Lama',
        'group' => 'umum',
        'kategori' => 'Primer',
        'catatan' => 'Kunjungan berjalan',
        'status' => 1,
    ]);
    PatientDiagnosis::create([
        'id_visit' => $this->otherPatientVisit->id,
        'id_diagnosa' => $icdOtherPatient->id,
        'kasus' => 'Kasus Baru',
        'group' => 'umum',
        'kategori' => 'Primer',
        'catatan' => 'Milik pasien lain',
        'status' => 1,
    ]);

    $tariffType = TariffType::create(['kode' => 'RJ', 'nama' => 'Rawat Jalan', 'deskripsi' => 'Tarif Rawat Jalan', 'status' => 1]);
    $procCat = ProcedureCategory::create(['kode' => 'POL', 'nama' => 'Poliklinik', 'deskripsi' => 'Tindakan Poliklinik', 'status' => 1]);
    $nebulizer = MedicalProcedure::create([
        'id_jenis_tarif' => $tariffType->id,
        'id_kategori' => $procCat->id,
        'kode' => 'TDK-01',
        'nama' => 'Nebulizer',
        'harga' => 45000,
        'status' => '1',
    ]);
    $ekg = MedicalProcedure::create([
        'id_jenis_tarif' => $tariffType->id,
        'id_kategori' => $procCat->id,
        'kode' => 'TDK-02',
        'nama' => 'Rekam EKG',
        'harga' => 80000,
        'status' => '1',
    ]);

    ProcedureOrder::create([
        'id_visit' => $this->visitOne->id,
        'id_tindakan' => $nebulizer->id,
        'qty' => 2,
        'diskon' => 0,
        'group' => 'umum',
        'status' => 1,
    ]);
    ProcedureOrder::create([
        'id_visit' => $this->visitTwo->id,
        'id_tindakan' => $ekg->id,
        'qty' => 1,
        'diskon' => 0,
        'group' => 'umum',
        'status' => 1,
    ]);

    $medCat = MedicineCategory::create(['nama' => 'Tablet', 'deskripsi' => 'Obat Tablet', 'status' => '1']);
    $medUnit = MedicineUnit::create(['nama' => 'Tablet', 'deskripsi' => 'Satuan Tablet', 'status' => '1']);
    $medicine = Medicine::create([
        'kode' => 'OBT-01',
        'nama' => 'Paracetamol 500mg',
        'id_kategori_obat' => $medCat->id,
        'id_satuan_obat' => $medUnit->id,
        'status' => '1',
    ]);
    $medCompound = Medicine::create([
        'kode' => 'OBT-02',
        'nama' => 'Ambroxol 30mg',
        'id_kategori_obat' => $medCat->id,
        'id_satuan_obat' => $medUnit->id,
        'status' => '1',
    ]);
    $supplier = Supplier::create(['nama' => 'PBF Sehat', 'telp' => '0274111222', 'alamat' => 'Jl. Kesehatan 1', 'status' => 1]);
    $warehouse = Warehouse::create(['kode' => 'GDG-APT', 'nama' => 'Apotek Rawat Jalan', 'deskripsi' => 'Depo Rawat Jalan', 'status' => ActiveFlag::Active]);
    $invoice = Invoice::create([
        'nomor' => 'FKT-HIST-01',
        'id_supplier' => $supplier->id,
        'tanggal' => '2026-12-01',
        'jumlah' => 50000,
        'diskon' => 0,
        'ppn' => 0,
        'total' => 50000,
        'jatuh_tempo' => '2026-12-31',
        'status' => 1,
    ]);
    $invDet1 = InvoiceDetail::create([
        'id_lgs_faktur' => $invoice->id,
        'id_obat' => $medicine->id,
        'qty' => 100,
        'harga_beli' => 1000,
        'ed' => '2028-01-01',
        'batch' => 'B1',
        'status' => 1,
    ]);
    $invDet2 = InvoiceDetail::create([
        'id_lgs_faktur' => $invoice->id,
        'id_obat' => $medCompound->id,
        'qty' => 100,
        'harga_beli' => 1500,
        'ed' => '2028-01-01',
        'batch' => 'B2',
        'status' => 1,
    ]);
    $log1 = StockLog::create([
        'id_gudang' => $warehouse->id,
        'id_lgs_faktur_detail' => $invDet1->id,
        'qty' => 100,
        'tanggal_transaksi' => '2026-12-01 00:00:00',
        'harga_jual' => 1500,
        'status' => 1,
    ]);
    $log2 = StockLog::create([
        'id_gudang' => $warehouse->id,
        'id_lgs_faktur_detail' => $invDet2->id,
        'qty' => 100,
        'tanggal_transaksi' => '2026-12-01 00:00:00',
        'harga_jual' => 2000,
        'status' => 1,
    ]);

    $rx1 = PrescriptionOrder::create([
        'id_visit' => $this->visitOne->id,
        'dokter_pengirim' => $this->doctor->id,
        'status_resep' => 'selesai',
        'status' => 1,
    ]);
    PrescriptionOrderItem::create([
        'id_resep' => $rx1->id,
        'id_lgs_log_stok' => $log1->id,
        'jml_item' => 10,
        'signa' => '3x1 tab',
        'status' => 1,
    ]);
    $compound = PrescriptionCompound::create([
        'name' => 'Puyer Batuk Dewasa',
        'jml_item' => 6,
        'signa' => '3x1 bks',
        'status' => 1,
    ]);
    PrescriptionOrderItem::create([
        'id_resep' => $rx1->id,
        'id_racikan' => $compound->id,
        'id_lgs_log_stok' => $log2->id,
        'jml_item' => 6,
        'signa' => '3x1 bks',
        'status' => 1,
    ]);

    Auth::signIn($this->clinician, [ClinicalExamination::MENU_LINK]);

    $detail = $this->getJson("/api/v1/examinations/{$this->visitTwo->id}")->assertOk();

    expect($detail->json('data.visit_history'))->toHaveCount(1)
        ->and($detail->json('data.visit_history.0.visit_id'))->toBe($this->visitOne->id)
        ->and($detail->json('data.visit_history.0.diagnosis'))->toBe('J06.9 - Infeksi Saluran Pernapasan Akut (Primer)')
        ->and($detail->json('data.visit_history.0.diagnoses'))->toBe([
            'J06.9 - Infeksi Saluran Pernapasan Akut (Primer)',
            'R50.9 - Demam Tidak Spesifik',
        ])
        ->and($detail->json('data.visit_history.0.procedures'))->toBe(['Nebulizer (2x)'])
        ->and($detail->json('data.visit_history.0.prescriptions'))->toBe([
            'Paracetamol 500mg (10) • 3x1 tab',
            'Racikan: Puyer Batuk Dewasa (6) • 3x1 bks',
        ]);

    // Kunjungan berjalan tidak masuk ke histori visitOne, dan pasien lain tidak bocor
    $visitOneDetail = $this->getJson("/api/v1/examinations/{$this->visitOne->id}")->assertOk();
    expect($visitOneDetail->json('data.visit_history'))->toHaveCount(1)
        ->and($visitOneDetail->json('data.visit_history.0.visit_id'))->toBe($this->visitTwo->id)
        ->and($visitOneDetail->json('data.visit_history.0.diagnoses'))->toBe(['I10 - Hipertensi Esensial (Primer)'])
        ->and($visitOneDetail->json('data.visit_history.0.procedures'))->toBe(['Rekam EKG']);
});

it('memelihara prioritas alergi kunjungan, pasien, MPI serta menjaga alergi obat dan makanan saat pembaruan atau pengosongan', function () {
    Auth::signIn($this->clinician, [ClinicalExamination::MENU_LINK]);

    // 1. Awal hanya ada alergi_obat & alergi_makanan di MPI: detail dan endpoint alergi harus konsisten
    $detailMpi = $this->getJson("/api/v1/examinations/{$this->visitTwo->id}")->assertOk();
    $allergyMpi = $this->getJson("/api/v1/examinations/{$this->visitTwo->id}/allergies")->assertOk();

    expect($detailMpi->json('data.has_allergy'))->toBeTrue()
        ->and($detailMpi->json('data.allergy_note'))->toBe('Penisilin, Udang')
        ->and($detailMpi->json('data.allergy_info.source'))->toBe('mpi')
        ->and($allergyMpi->json('data.allergy_note'))->toBe('Penisilin, Udang')
        ->and($allergyMpi->json('data.drug_allergy'))->toBe('Penisilin')
        ->and($allergyMpi->json('data.food_allergy'))->toBe('Udang');

    // 2. Prioritas pasien (ref_pasien) mengalahkan MPI ketika ref_pasien terisi
    $this->patient->update(['alergi' => 'ada', 'ket_alergi' => 'Sulfa (catatan pasien)']);
    $allergyPatient = $this->getJson("/api/v1/examinations/{$this->visitTwo->id}/allergies")->assertOk();
    expect($allergyPatient->json('data.allergy_note'))->toBe('Sulfa (catatan pasien)')
        ->and($allergyPatient->json('data.allergy_source'))->toBe('patient');

    // 3. Simpan catatan alergi kunjungan (trx_pemeriksaan) mengalahkan pasien & MPI tanpa menghapus alergi_obat/alergi_makanan MPI
    $this->putJson("/api/v1/examinations/{$this->visitTwo->id}/allergies", [
        'allergy_note' => 'Debu rumah',
    ])->assertOk()
        ->assertJsonPath('data.allergy_note', 'Debu rumah')
        ->assertJsonPath('data.allergy_source', 'visit');

    $freshPerson = $this->patientPerson->fresh();
    expect($freshPerson->alergi_obat)->toBe('Penisilin')
        ->and($freshPerson->alergi_makanan)->toBe('Udang')
        ->and($freshPerson->alergi_lainnya)->toBe('Debu rumah');

    // 4. Mengosongkan catatan alergi kunjungan menghapus catatan kunjungan, ref_pasien, dan alergi_lainnya, tetapi menjaga alergi_obat/alergi_makanan MPI
    $clearRes = $this->putJson("/api/v1/examinations/{$this->visitTwo->id}/allergies", [
        'allergy_note' => '',
    ])->assertOk();

    $freshPatient = $this->patient->fresh();
    $freshPersonAfterClear = $this->patientPerson->fresh();
    $freshClinical = ClinicalExamination::query()->where('id_visit', $this->visitTwo->id)->first();

    expect($freshClinical->riwayat_alergi_obat_makanan)->toBe('Tidak')
        ->and($freshClinical->ket_riwayat_alergi_obat_makanan)->toBe('')
        ->and($freshPatient->alergi)->toBe('tidak')
        ->and($freshPatient->ket_alergi)->toBe('')
        ->and($freshPersonAfterClear->alergi_lainnya)->toBe('')
        ->and($freshPersonAfterClear->alergi_obat)->toBe('Penisilin')
        ->and($freshPersonAfterClear->alergi_makanan)->toBe('Udang')
        ->and($clearRes->json('data.allergy_note'))->toBe('Penisilin, Udang')
        ->and($clearRes->json('data.allergy_source'))->toBe('mpi');

    // 5. Jika MPI obat/makanan juga kosong, maka kosongkan penuh menghasilkan has_allergy = false & note = ''
    $this->patientPerson->forceFill(['alergi_obat' => '', 'alergi_makanan' => ''])->save();
    $emptyRes = $this->putJson("/api/v1/examinations/{$this->visitTwo->id}/allergies", [
        'allergy_note' => 'Tidak ada',
    ])->assertOk();

    expect($emptyRes->json('data.has_allergy'))->toBeFalse()
        ->and($emptyRes->json('data.allergy_note'))->toBe('')
        ->and($this->getJson("/api/v1/examinations/{$this->visitTwo->id}")->json('data.allergy_note'))->toBe('');
});
