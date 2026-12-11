<?php

use App\Enums\ActiveFlag;
use App\Enums\DeletedMarker;
use App\Enums\GuarantorType;
use App\Enums\PolyclinicServiceType;
use App\Models\Admission\Admission;
use App\Models\Admission\Visit;
use App\Models\Billing\Billing;
use App\Models\Billing\BillingDetail;
use App\Models\Examination\ClinicalExamination;
use App\Models\Examination\ProcedureMedicalFee;
use App\Models\Examination\ProcedureOrder;
use App\Models\MasterData\Doctor;
use App\Models\MasterData\Employee;
use App\Models\MasterData\Guarantor;
use App\Models\MasterData\MasterPersonIndex;
use App\Models\MasterData\MedicalProcedure;
use App\Models\MasterData\MedicalProcedurePolyclinic;
use App\Models\MasterData\Polyclinic;
use App\Models\MasterData\Position;
use App\Models\MasterData\ProcedureCategory;
use App\Models\MasterData\ProcedurePackage;
use App\Models\MasterData\ProcedurePackageItem;
use App\Models\MasterData\Specialization;
use App\Models\MasterData\TariffType;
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
    $docPos = Position::create([
        'kode' => 'DOK',
        'jabatan' => 'Dokter Spesialis',
        'deskripsi' => 'Dokter',
        'status' => ActiveFlag::Active,
    ]);
    $nursePos = Position::create([
        'kode' => 'PRW',
        'jabatan' => 'Perawat Pelaksana',
        'deskripsi' => 'Keperawatan',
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
        'no_str' => 'STR-PROC-01',
        'status' => ActiveFlag::Active,
    ]);
    $this->doctorEmployee = Employee::create([
        'id_mpi' => $docPerson->id,
        'nip' => '198001012010011001',
        'id_jabatan' => $docPos->id,
        'status' => ActiveFlag::Active,
    ]);

    $nursePerson = MasterPersonIndex::create([
        'nama' => 'Siti Aminah, S.Kep., Ns',
        'no_hp' => '08122222222',
        'status' => ActiveFlag::Active,
    ]);
    $this->nurseEmployee = Employee::create([
        'id_mpi' => $nursePerson->id,
        'nip' => '198603142010012001',
        'id_jabatan' => $nursePos->id,
        'status' => ActiveFlag::Active,
    ]);

    $patientPerson = MasterPersonIndex::create([
        'no_ktp' => '3404011205950077',
        'nama' => 'Rudi Hartono',
        'gender' => 'L',
        'no_hp' => '08177771111',
        'status' => ActiveFlag::Active,
    ]);
    $patient = Patient::create([
        'id_mpi' => $patientPerson->id,
        'id_jenis_asuransi' => $umum->id,
        'no_bpjs' => '',
        'no_rm' => '000501',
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
        'created_at' => '2026-12-11 09:00:00',
    ]);

    $tariffType = TariffType::create(['kode' => 'RJ', 'nama' => 'Rawat Jalan', 'deskripsi' => 'Tarif RJ', 'status' => 1]);
    $procCat = ProcedureCategory::create(['kode' => 'POL', 'nama' => 'Poliklinik', 'deskripsi' => 'Tindakan Poli', 'status' => 1]);

    $this->procKonsul = MedicalProcedure::create([
        'id_jenis_tarif' => $tariffType->id,
        'id_kategori' => $procCat->id,
        'kode' => 'TDK-KSL',
        'nama' => 'Konsultasi Dokter Spesialis',
        'harga' => 75000,
        'status' => '1',
    ]);
    $this->procNebulizer = MedicalProcedure::create([
        'id_jenis_tarif' => $tariffType->id,
        'id_kategori' => $procCat->id,
        'kode' => 'TDK-NEB',
        'nama' => 'Nebulizer',
        'harga' => 45000,
        'status' => '1',
    ]);
    $this->procScalingGigi = MedicalProcedure::create([
        'id_jenis_tarif' => $tariffType->id,
        'id_kategori' => $procCat->id,
        'kode' => 'TDK-GIGI',
        'nama' => 'Scaling Karang Gigi',
        'harga' => 120000,
        'status' => '1',
    ]);
    MedicalProcedurePolyclinic::create([
        'id_poliklinik' => $this->polyGigi->id,
        'id_ref_tarif_tindakan' => $this->procScalingGigi->id,
        'status' => ActiveFlag::Active,
    ]);

    $this->packagePoli = ProcedurePackage::create([
        'nama' => 'Paket Respirasi Poli Umum',
        'status' => ActiveFlag::Active,
    ]);
    ProcedurePackageItem::create([
        'id_ref_paket_tindakan' => $this->packagePoli->id,
        'id_ref_tarif_tindakan' => $this->procKonsul->id,
        'status' => ActiveFlag::Active,
    ]);
    ProcedurePackageItem::create([
        'id_ref_paket_tindakan' => $this->packagePoli->id,
        'id_ref_tarif_tindakan' => $this->procNebulizer->id,
        'status' => ActiveFlag::Active,
    ]);
});

it('memberi akses lookup tindakan & paket bagi pemeriksaan tanpa membuka CRUD master tindakan', function () {
    Auth::signIn($this->clinician, [ClinicalExamination::MENU_LINK]);

    $this->getJson('/api/v1/lookups/procedures?is_visible=1')
        ->assertOk();
    $this->getJson('/api/v1/lookups/procedure-packages?is_active=1')
        ->assertOk();

    $this->getJson('/api/v1/master-data/procedures')->assertForbidden();
    $this->getJson('/api/v1/master-data/procedure-packages')->assertForbidden();
});

it('menurunkan tarif tindakan di server, mendukung paket, dan menjaga idempotensi submit ganda', function () {
    Auth::signIn($this->clinician, [ClinicalExamination::MENU_LINK]);

    // 1. Tolak tindakan khusus Poli Gigi ketika visit di Poli Umum
    $this->postJson("/api/v1/examinations/{$this->visitOne->id}/procedures", [
        'procedure_id' => $this->procScalingGigi->id,
    ])->assertUnprocessable()
        ->assertJsonValidationErrors(['procedure_id']);

    // 2. Tolak diskon melebihi gross
    $this->postJson("/api/v1/examinations/{$this->visitOne->id}/procedures", [
        'procedure_id' => $this->procKonsul->id,
        'qty' => 1,
        'discount' => 999999,
    ])->assertUnprocessable()
        ->assertJsonValidationErrors(['discount']);

    // 3. Simpan satuan mengabaikan harga palsu dari klien + menyinkronkan aktor jasa medis + idempotency key
    $payload = [
        'procedure_id' => $this->procKonsul->id,
        'qty' => 2,
        'discount' => 10000,
        'price' => 1, // palsu, harus diabaikan
        'subtotal' => 1,
        'doctor_id' => $this->doctor->id,
        'paramedic_id' => $this->nurseEmployee->id,
        'notes' => 'Kontrol poli',
        'idempotency_key' => 'proc-key-001',
    ];

    $first = $this->postJson("/api/v1/examinations/{$this->visitOne->id}/procedures", $payload)
        ->assertCreated()
        ->assertJsonPath('data.price', 75000)
        ->assertJsonPath('data.qty', 2)
        ->assertJsonPath('data.discount', 10000)
        ->assertJsonPath('data.subtotal', 140000)
        ->assertJsonPath('data.paramedic_id', $this->nurseEmployee->id)
        ->assertJsonPath('data.doctor_employee_id', $this->doctorEmployee->id);

    $firstOrderId = $first->json('data.id');

    // Replay dengan idempotency_key yang sama -> mengembalikan 200 dan TIDAK menambah baris baru
    $replay = $this->postJson("/api/v1/examinations/{$this->visitOne->id}/procedures", $payload)
        ->assertOk();
    expect($replay->json('data.id'))->toBe($firstOrderId)
        ->and(ProcedureOrder::query()->where('id_visit', $this->visitOne->id)->count())->toBe(1)
        ->and(ProcedureMedicalFee::query()->where('id_trx_tindakan', $firstOrderId)->count())->toBe(2);

    // 4. Tambah paket tindakan -> menguraikan item paket dengan harga master masing-masing
    $pkgRes = $this->postJson("/api/v1/examinations/{$this->visitOne->id}/procedures", [
        'package_id' => $this->packagePoli->id,
        'doctor_id' => $this->doctor->id,
        'idempotency_key' => 'proc-pkg-001',
    ])->assertCreated();

    expect($pkgRes->json('items'))->toHaveCount(2)
        ->and(ProcedureOrder::query()->where('id_visit', $this->visitOne->id)->count())->toBe(3);
});

it('memeriksa kepemilikan visit serta dependensi billing dan VK sebelum ubah atau hapus tindakan', function () {
    Auth::signIn($this->clinician, [ClinicalExamination::MENU_LINK]);

    $created = $this->postJson("/api/v1/examinations/{$this->visitOne->id}/procedures", [
        'procedure_id' => $this->procNebulizer->id,
        'paramedic_id' => $this->nurseEmployee->id,
    ])->assertCreated();
    $orderId = $created->json('data.id');

    // Lintas visit -> 404
    $this->putJson("/api/v1/examinations/{$this->visitTwo->id}/procedures/{$orderId}", ['qty' => 2])->assertNotFound();
    $this->deleteJson("/api/v1/examinations/{$this->visitTwo->id}/procedures/{$orderId}")->assertNotFound();

    // Update qty sah di visitOne -> hitung ulang subtotal
    $this->putJson("/api/v1/examinations/{$this->visitOne->id}/procedures/{$orderId}", [
        'qty' => 3,
        'discount' => 5000,
    ])->assertOk()
        ->assertJsonPath('data.subtotal', 130000);

    // Simulasikan tindakan sudah masuk billing -> ubah dan hapus harus ditolak (422)
    $billing = Billing::create([
        'id_admisi' => $this->visitOne->id_admisi,
        'id_visit' => $this->visitOne->id,
        'status_lunas' => 'belum bayar',
        'status' => '1',
        'created_at' => '2026-12-11 08:30:00',
    ]);
    $bd = BillingDetail::create([
        'id_billing' => $billing->id,
        'id_visit' => $this->visitOne->id,
        'jenis' => 'TDK',
        'ref_id' => $this->procNebulizer->id,
        'ref_id_trx_tindakan' => $orderId,
        'nama' => 'Nebulizer',
        'harga' => 45000,
        'jumlah_item' => 3,
        'total' => 130000,
        'sub_total' => 130000,
        'status' => 1,
    ]);

    $this->putJson("/api/v1/examinations/{$this->visitOne->id}/procedures/{$orderId}", ['qty' => 1])->assertUnprocessable();
    $this->deleteJson("/api/v1/examinations/{$this->visitOne->id}/procedures/{$orderId}")->assertUnprocessable();

    // Lepas billing, pasang rujukan VK -> juga ditolak 422
    $bd->update(['status' => 0]);
    $vkId = DB::table('trx_tindakan_waktu_penatalasana_vk')->insertGetId([
        'id_visit' => $this->visitOne->id,
        'id_trx_tindakan' => $orderId,
        'jml' => 1,
        'jam' => '09:00:00',
        'response' => '00:05:00',
        'jml_tdk_pagi' => 1,
        'jml_tdk_malam' => 0,
        'jml_tdk_siang' => 0,
        'jam_tdk_pagi' => '09:00:00',
        'jam_tdk_malam' => '00:00:00',
        'jam_tdk_siang' => '00:00:00',
        'response_tdk_pagi' => 'Baik',
        'response_tdk_siang' => '',
        'response_tdk_malam' => '',
        'deleted_at' => DeletedMarker::ZERO,
        'id_user' => $this->clinician->id,
        'status' => 1,
    ]);
    $this->deleteJson("/api/v1/examinations/{$this->visitOne->id}/procedures/{$orderId}")->assertUnprocessable();

    // Setelah rujukan VK dilepas -> hapus berhasil mengarsipkan trx_tindakan dan trx_tindakan_jasa_medis
    DB::table('trx_tindakan_waktu_penatalasana_vk')->where('id', $vkId)->update(['status' => 0]);
    $this->deleteJson("/api/v1/examinations/{$this->visitOne->id}/procedures/{$orderId}")->assertOk();

    expect(ProcedureOrder::withDeleted()->findOrFail($orderId)->status)->toBe(0)
        ->and(ProcedureMedicalFee::withDeleted()->where('id_trx_tindakan', $orderId)->first()->status)->toBe(0);
});
