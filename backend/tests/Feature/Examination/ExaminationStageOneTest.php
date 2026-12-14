<?php

use App\Enums\ActiveFlag;
use App\Enums\GuarantorType;
use App\Enums\PolyclinicServiceType;
use App\Models\Admission\Admission;
use App\Models\Admission\Queue;
use App\Models\Admission\Visit;
use App\Models\Examination\ClinicalExamination;
use App\Models\Examination\MidwiferyAssessment;
use App\Models\Examination\NursingExamination;
use App\Models\Examination\PatientDiagnosis;
use App\Models\Examination\VitalSign;
use App\Models\MasterData\Doctor;
use App\Models\MasterData\Employee;
use App\Models\MasterData\FollowUpHandling;
use App\Models\MasterData\Guarantor;
use App\Models\MasterData\Icd10Code;
use App\Models\MasterData\MasterPersonIndex;
use App\Models\MasterData\Polyclinic;
use App\Models\MasterData\Position;
use App\Models\MasterData\Specialization;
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
        'no_str' => 'STR-DOC-01',
        'status' => ActiveFlag::Active,
    ]);

    $nursePos = Position::create([
        'kode' => 'JBT-PRW',
        'jabatan' => 'Perawat Pelaksana',
        'deskripsi' => 'Keperawatan',
        'status' => ActiveFlag::Active,
    ]);

    $pharmPos = Position::create([
        'kode' => 'JBT-APT',
        'jabatan' => 'Apoteker',
        'deskripsi' => 'Farmasi',
        'status' => ActiveFlag::Active,
    ]);

    $nursePerson = MasterPersonIndex::create([
        'nama' => 'Siti Aminah, S.Kep., Ns',
        'no_hp' => '08122222222',
        'status' => ActiveFlag::Active,
    ]);

    $this->nurse = Employee::create([
        'id_mpi' => $nursePerson->id,
        'nip' => '198603142010012001',
        'id_jabatan' => $nursePos->id,
        'status' => ActiveFlag::Active,
    ]);

    $pharmPerson = MasterPersonIndex::create([
        'nama' => 'Bambang Pratama, S.Farm., Apt',
        'no_hp' => '08133333333',
        'status' => ActiveFlag::Active,
    ]);

    $this->pharmacist = Employee::create([
        'id_mpi' => $pharmPerson->id,
        'nip' => '198906252014031002',
        'id_jabatan' => $pharmPos->id,
        'status' => ActiveFlag::Active,
    ]);

    $this->patientPerson = MasterPersonIndex::create([
        'no_ktp' => '3404011205950001',
        'nama' => 'Budi Santoso',
        'gender' => 'L',
        'tempat_lahir' => 'Sleman',
        'tgl_lahir' => '1995-05-12',
        'alamat' => 'Jl. Kaliurang Km 7',
        'no_hp' => '08199999999',
        'gol_darah' => '-',
        'status' => ActiveFlag::Active,
    ]);

    $this->patient = Patient::create([
        'id_mpi' => $this->patientPerson->id,
        'id_jenis_asuransi' => $this->umum->id,
        'no_bpjs' => '',
        'no_rm' => '000101',
        'alergi' => 'tidak',
        'ket_alergi' => '',
        'status' => ActiveFlag::Active,
    ]);

    $adm1 = Admission::create([
        'id_pasien' => $this->patient->id,
        'id_jenis_asuransi' => $this->umum->id,
        'waktu_admisi' => '2026-12-09 08:30:00',
        'cara_masuk' => 'poliklinik',
        'alasan_datang' => 'Demam 3 hari',
        'status' => ActiveFlag::Active,
        'created_at' => '2026-12-09 08:30:00',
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
        'status_dilayani' => 'Tidak',
        'status_triase' => 'Tidak',
        'status_janjian' => 'Tidak',
        'status_surveilans' => 'Tidak',
        'cek_farmasi' => 'Tidak',
        'cek_billing' => 'Tidak',
        'status' => 1,
        'created_at' => '2026-12-09 08:30:00',
    ]);

    $this->queueOne = Queue::create([
        'id_poliklinik' => $this->polyUmum->id,
        'no_rm' => $this->patient->no_rm,
        'id_dokter' => $this->doctor->id,
        'no_antrian' => '001',
        'tanggal' => '2026-12-09',
        'id_admisi' => $adm1->id,
        'id_visit' => $this->visitOne->id,
        'dilayani' => '0',
        'status_panggil' => '0',
        'status' => ActiveFlag::Active,
        'created_at' => '2026-12-09 08:30:00',
    ]);

    $adm2 = Admission::create([
        'id_pasien' => $this->patient->id,
        'id_jenis_asuransi' => $this->umum->id,
        'waktu_admisi' => '2026-12-10 09:00:00',
        'cara_masuk' => 'poliklinik',
        'alasan_datang' => 'Kontrol ulang',
        'status' => ActiveFlag::Active,
        'created_at' => '2026-12-10 09:00:00',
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
        'status_dilayani' => 'Tidak',
        'status_triase' => 'Tidak',
        'status_janjian' => 'Tidak',
        'status_surveilans' => 'Tidak',
        'cek_farmasi' => 'Tidak',
        'cek_billing' => 'Tidak',
        'status' => 1,
        'created_at' => '2026-12-10 09:00:00',
    ]);

    Queue::create([
        'id_poliklinik' => $this->polyGigi->id,
        'no_rm' => $this->patient->no_rm,
        'id_dokter' => $this->doctor->id,
        'no_antrian' => '001',
        'tanggal' => '2026-12-10',
        'id_admisi' => $adm2->id,
        'id_visit' => $this->visitTwo->id,
        'dilayani' => '0',
        'status_panggil' => '0',
        'status' => ActiveFlag::Active,
        'created_at' => '2026-12-10 09:00:00',
    ]);
});

it('mewajibkan login dan izin modul pemeriksaan tanpa memperluas akses CRUD master data', function () {
    $this->getJson('/api/v1/examinations')->assertUnauthorized();

    Auth::signIn($this->clinician, [Admission::MENU_LINK]);
    $this->getJson('/api/v1/examinations')->assertForbidden();
    $this->putJson("/api/v1/examinations/{$this->visitOne->id}/status", ['status' => 'Proses'])->assertForbidden();

    Auth::signIn($this->clinician, [ClinicalExamination::MENU_LINK]);
    $this->getJson('/api/v1/examinations')->assertOk();
    $this->getJson('/api/v1/lookups/polyclinics')->assertOk();
    $this->getJson('/api/v1/lookups/doctors')->assertOk();
    $this->getJson('/api/v1/lookups/employees')->assertOk();

    // Akses pemeriksaan & lookup tidak memberi izin CRUD Master Data
    $this->getJson('/api/v1/master-data/polyclinics')->assertForbidden();
    $this->getJson('/api/v1/master-data/doctors')->assertForbidden();
    $this->getJson('/api/v1/master-data/employees')->assertForbidden();
});

it('menampilkan daftar kunjungan aktif dan menolak ID salah atau kunjungan dari admisi batal dengan 404', function () {
    $cancelledAdm = Admission::create([
        'id_pasien' => $this->patient->id,
        'id_jenis_asuransi' => $this->umum->id,
        'waktu_admisi' => '2026-12-10 10:00:00',
        'cara_masuk' => 'poliklinik',
        'status' => ActiveFlag::Inactive,
        'created_at' => '2026-12-10 10:00:00',
    ]);
    $cancelledVisit = Visit::create([
        'id_admisi' => $cancelledAdm->id,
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
        'created_at' => '2026-12-10 10:00:00',
    ]);

    Auth::signIn($this->clinician, [ClinicalExamination::MENU_LINK]);

    $listRes = $this->getJson('/api/v1/examinations?date_from=2026-12-10&date_to=2026-12-10')->assertOk();
    expect($listRes->json('data'))->toHaveCount(1)
        ->and($listRes->json('data.0.visit_id'))->toBe($this->visitTwo->id)
        ->and($listRes->json('meta.total'))->toBe(1);

    $this->getJson('/api/v1/examinations/999999')->assertNotFound();
    $this->getJson("/api/v1/examinations/{$cancelledVisit->id}")->assertNotFound();

    $detailRes = $this->getJson("/api/v1/examinations/{$this->visitTwo->id}")->assertOk();
    expect($detailRes->json('data.visit_id'))->toBe($this->visitTwo->id)
        ->and($detailRes->json('data.staff_availability.dokter'))->toBeTrue()
        ->and($detailRes->json('data.staff_availability.perawat'))->toBeTrue()
        ->and($detailRes->json('data.staff_availability.bidan'))->toBeFalse()
        ->and($detailRes->json('data.staff_availability.bidan_schema_mapped'))->toBeTrue()
        ->and($detailRes->json('data.visit_history'))->toHaveCount(1)
        ->and($detailRes->json('data.visit_history.0.visit_id'))->toBe($this->visitOne->id);

    // Pemanggilan antrean pada kunjungan tanpa antrean sendiri tidak boleh menandai antrean kunjungan lain dalam admisi yang sama
    $visitSameAdmWithoutQueue = Visit::create([
        'id_admisi' => $this->visitOne->id_admisi,
        'id_poliklinik' => $this->polyGigi->id,
        'id_dokter' => $this->doctor->id,
        'order_visum' => 'tidak',
        'rujukan_internal' => '',
        'id_poliklinik_previous' => 0,
        'id_perawat' => 0,
        'id_user_triase' => 0,
        'id_dpjp_residen' => 0,
        'status_dilayani' => 'Tidak',
        'status' => 1,
        'created_at' => '2026-12-09 08:45:00',
    ]);
    $this->postJson("/api/v1/examinations/{$visitSameAdmWithoutQueue->id}/call")
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['queue']);
    expect($this->queueOne->fresh()->status_panggil)->toBe('0');

    // Antrean nonaktif (status = 0, deleted_at = null) tidak boleh dipanggil
    $inactiveQueue = Queue::create([
        'id_poliklinik' => $this->polyGigi->id,
        'no_rm' => $this->patient->no_rm,
        'id_dokter' => $this->doctor->id,
        'no_antrian' => '009',
        'tanggal' => '2026-12-09',
        'id_admisi' => $this->visitOne->id_admisi,
        'id_visit' => $visitSameAdmWithoutQueue->id,
        'dilayani' => '0',
        'status_panggil' => '0',
        'status' => ActiveFlag::Inactive,
        'created_at' => '2026-12-09 08:45:00',
    ]);
    $this->postJson("/api/v1/examinations/{$visitSameAdmWithoutQueue->id}/call")
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['queue']);
    expect($this->queueOne->fresh()->status_panggil)->toBe('0')
        ->and($inactiveQueue->fresh()->status_panggil)->toBe('0');

    // Jika kunjungan memiliki dua antrean aktif, panggil harus menandai antrean terbaru sesuai yang tampil di daftar
    $newerActiveQueue = Queue::create([
        'id_poliklinik' => $this->polyUmum->id,
        'no_rm' => $this->patient->no_rm,
        'id_dokter' => $this->doctor->id,
        'no_antrian' => '002',
        'tanggal' => '2026-12-09',
        'id_admisi' => $this->visitOne->id_admisi,
        'id_visit' => $this->visitOne->id,
        'dilayani' => '0',
        'status_panggil' => '0',
        'status' => ActiveFlag::Active,
        'created_at' => '2026-12-09 08:50:00',
    ]);

    $this->postJson("/api/v1/examinations/{$this->visitOne->id}/call")
        ->assertOk()
        ->assertJsonPath('data.queue_number', '002')
        ->assertJsonPath('data.queue_called', true)
        ->assertJsonPath('data.queue_call_status', 'Dipanggil');
    expect($newerActiveQueue->fresh()->status_panggil)->toBe('1')
        ->and($this->queueOne->fresh()->status_panggil)->toBe('0');

    // Antrean nonaktif yang dibuat lebih baru ('099', status=0) tidak boleh menggantikan antrean aktif ('002') di daftar maupun detail/call
    Queue::create([
        'id_poliklinik' => $this->polyUmum->id,
        'no_rm' => $this->patient->no_rm,
        'id_dokter' => $this->doctor->id,
        'no_antrian' => '099',
        'tanggal' => '2026-12-09',
        'id_admisi' => $this->visitOne->id_admisi,
        'id_visit' => $this->visitOne->id,
        'dilayani' => '0',
        'status_panggil' => '0',
        'status' => ActiveFlag::Inactive,
        'created_at' => '2026-12-09 08:52:00',
    ]);

    $this->getJson("/api/v1/examinations/{$this->visitOne->id}")
        ->assertOk()
        ->assertJsonPath('data.queue_number', '002')
        ->assertJsonPath('data.queue_called', true);

    // Pencarian nomor antrean di MySQL 5.7 (kolom ENUM '0','1','2') wajib menemukan antrean aktif '002' dan tidak menemukan antrean nonaktif '099'
    $searchActiveQueue = $this->getJson('/api/v1/examinations?search=002')->assertOk();
    expect($searchActiveQueue->json('data'))->toHaveCount(1)
        ->and($searchActiveQueue->json('data.0.visit_id'))->toBe($this->visitOne->id);

    $searchInactiveQueue = $this->getJson('/api/v1/examinations?search=099')->assertOk();
    expect($searchInactiveQueue->json('data'))->toHaveCount(0);

    // Pengurutan di semua kolom join (antrian, waktu, nama, klinik, dokter) harus sukses di SQLite & MySQL 5.7
    // dan jumlah total tidak terduplikasi oleh baris antrean ganda per visit
    foreach (['antrian', 'queue_number', 'waktu', 'nama', 'klinik', 'dokter'] as $sortCol) {
        $sorted = $this->getJson("/api/v1/examinations?sort={$sortCol}&direction=asc")->assertOk();
        expect($sorted->json('meta.total'))->toBe(3);
    }

    // Kunjungan yang masih Sedang Diperiksa & terkunci billing tanpa verifikasi DPJP harus mengembalikan is_finalized = false
    DB::table('trx_visit')->where('id', $this->visitTwo->id)->update([
        'status_dilayani' => 'Proses',
        'cek_billing' => 'Ya',
    ]);
    $billingLockedInProgress = $this->getJson("/api/v1/examinations/{$this->visitTwo->id}")->assertOk();
    expect($billingLockedInProgress->json('data.status'))->toBe('Sedang Diperiksa')
        ->and($billingLockedInProgress->json('data.service_locked'))->toBeTrue()
        ->and($billingLockedInProgress->json('data.resume.verified_at'))->toBeNull()
        ->and($billingLockedInProgress->json('data.resume.is_finalized'))->toBeFalse();

    // Mulai Pemeriksaan hanya memperbarui antrean aktif terbaru dan tidak menyentuh antrean nonaktif lama
    $visitOnlyInactiveQueue = Visit::create([
        'id_admisi' => $this->visitOne->id_admisi,
        'id_poliklinik' => $this->polyGigi->id,
        'id_dokter' => $this->doctor->id,
        'order_visum' => 'tidak',
        'rujukan_internal' => '',
        'id_poliklinik_previous' => 0,
        'id_perawat' => 0,
        'id_user_triase' => 0,
        'id_dpjp_residen' => 0,
        'status_dilayani' => 'Tidak',
        'status' => 1,
        'created_at' => '2026-12-09 08:55:00',
    ]);
    $staleInactiveQueue = Queue::create([
        'id_poliklinik' => $this->polyGigi->id,
        'no_rm' => $this->patient->no_rm,
        'id_dokter' => $this->doctor->id,
        'no_antrian' => '010',
        'tanggal' => '2026-12-09',
        'id_admisi' => $this->visitOne->id_admisi,
        'id_visit' => $visitOnlyInactiveQueue->id,
        'dilayani' => '0',
        'status_panggil' => '0',
        'status' => ActiveFlag::Inactive,
        'created_at' => '2026-12-09 08:55:00',
    ]);
    $this->putJson("/api/v1/examinations/{$visitOnlyInactiveQueue->id}/status", [
        'status' => 'Sedang Diperiksa',
    ])->assertOk();
    expect($staleInactiveQueue->fresh()->dilayani)->toBe('0')
        ->and($staleInactiveQueue->fresh()->status_panggil)->toBe('0');
});

it('memisahkan catatan vital, klinis dokter, dan keperawatan antara dua kunjungan pasien yang sama', function () {
    Auth::signIn($this->clinician, [ClinicalExamination::MENU_LINK]);

    $this->putJson("/api/v1/examinations/{$this->visitOne->id}/status", [
        'status' => 'Sedang Diperiksa',
    ])->assertOk()
        ->assertJsonPath('data.status', 'Sedang Diperiksa')
        ->assertJsonPath('data.service_status', 'Proses');

    expect($this->queueOne->fresh()->dilayani)->toBe('1');

    $this->putJson("/api/v1/examinations/{$this->visitOne->id}/vitals", [
        'systole' => 130,
        'diastole' => 85,
        'heart_rate' => 82,
        'respiratory_rate' => 20,
        'temperature' => 37.8,
        'spo2' => 98,
        'weight' => 65,
        'height' => 170,
        'blood_type' => 'O',
    ])->assertOk()
        ->assertJsonPath('data.visit_id', $this->visitOne->id)
        ->assertJsonPath('data.systole', '130')
        ->assertJsonPath('data.blood_type', 'O');

    $this->putJson("/api/v1/examinations/{$this->visitOne->id}/clinical", [
        'role' => 'dokter',
        'doctor_id' => $this->doctor->id,
        'chief_complaint' => 'Demam tinggi kunjungan pertama',
        'subjective' => 'Menggigil sejak malam',
        'objective' => 'Suhu 37.8 C, faring hiperemis',
        'assessment' => 'Suspek infeksi virus',
        'plan' => 'Paracetamol 3x500mg bila perlu',
        'ppa_instruction' => 'Kompres hangat dan observasi',
    ])->assertOk()
        ->assertJsonPath('data.visit_id', $this->visitOne->id);

    // Kunjungan kedua harus tetap kosong terpisah & mencatat riwayat kunjungan pertama
    $v2Detail = $this->getJson("/api/v1/examinations/{$this->visitTwo->id}")->assertOk();
    expect($v2Detail->json('data.vitals'))->toBeNull()
        ->and($v2Detail->json('data.clinical_examination'))->toBeNull()
        ->and($v2Detail->json('data.visit_history.0.subjective'))->toBe('Demam tinggi kunjungan pertama')
        ->and($v2Detail->json('data.visit_history.0.objective'))->toContain('TD: 130/85 mmHg');

    // Catat asesmen di kunjungan kedua dengan nilai berbeda
    $this->putJson("/api/v1/examinations/{$this->visitTwo->id}/vitals", [
        'systole' => 110,
        'diastole' => 70,
        'weight' => 64,
        'height' => 170,
    ])->assertOk();

    // Mutasi klinis pertama (save vitals) harus mentransisikan status_dilayani dari Tidak -> Proses (P0-07)
    expect($this->visitTwo->fresh()->status_dilayani)->toBe('Proses');

    $v1Detail = $this->getJson("/api/v1/examinations/{$this->visitOne->id}")->assertOk();
    expect($v1Detail->json('data.vitals.systole'))->toBe('130')
        ->and($v1Detail->json('data.vitals.diastole'))->toBe('85')
        ->and(VitalSign::query()->count())->toBe(2)
        ->and(ClinicalExamination::query()->count())->toBe(1);
});

it('memvalidasi jabatan perawat saat simpan asesmen perawat dan menolak pegawai non-perawat', function () {
    Auth::signIn($this->clinician, [ClinicalExamination::MENU_LINK]);

    // Apoteker tidak boleh dipilih sebagai perawat asesmen
    $this->putJson("/api/v1/examinations/{$this->visitOne->id}/clinical", [
        'role' => 'perawat',
        'nurse_id' => $this->pharmacist->id,
        'chief_complaint' => 'Keluhan dari form perawat',
        'physical_general' => 'Pasien tampak lemah',
    ])->assertUnprocessable()
        ->assertJsonValidationErrors(['nurse_id']);

    // Pegawai berjabatan Perawat Pelaksana sah disimpan dan tercatat di trx_visit & trx_pemeriksaan_keperawatan
    $this->putJson("/api/v1/examinations/{$this->visitOne->id}/clinical", [
        'role' => 'perawat',
        'nurse_id' => $this->nurse->id,
        'chief_complaint' => 'Pusing dan mual saat datang',
        'smoking_status' => 'Tidak',
        'consciousness' => 'Compos mentis',
        'physical_general' => 'Pasien tampak tenang, kesadaran baik',
        'ppa_instruction' => 'Edukasi hidrasi cukup',
    ])->assertOk();

    $visit = $this->visitOne->fresh();
    expect($visit->id_perawat)->toBe($this->nurse->id)
        ->and($visit->clinicalExamination->id_user)->toBe($this->clinician->id)
        ->and(NursingExamination::query()->where('id_visit', $this->visitOne->id)->exists())->toBeTrue();
});

it('memvalidasi jabatan bidan dan menyimpan asesmen awal bidan ke trx_pemeriksaan_obsteri_bidan', function () {
    $midwifePos = Position::create([
        'kode' => 'BDN',
        'jabatan' => 'Bidan Pelaksana',
        'deskripsi' => 'Tenaga Kebidanan',
        'status' => ActiveFlag::Active,
    ]);
    $midwifePerson = MasterPersonIndex::create([
        'nama' => 'Bd. Kartini, A.Md.Keb',
        'gender' => 'P',
        'no_hp' => '081333444666',
        'status' => ActiveFlag::Active,
    ]);
    $midwife = Employee::create([
        'id_mpi' => $midwifePerson->id,
        'nip' => '199105102016042001',
        'id_jabatan' => $midwifePos->id,
        'status' => ActiveFlag::Active,
    ]);

    Auth::signIn($this->clinician, [ClinicalExamination::MENU_LINK]);

    $this->getJson("/api/v1/examinations/{$this->visitOne->id}")
        ->assertOk()
        ->assertJsonPath('data.staff_availability.bidan', true)
        ->assertJsonPath('data.staff_availability.bidan_schema_mapped', true);

    // Non-bidan ditolak
    $this->putJson("/api/v1/examinations/{$this->visitOne->id}/clinical", [
        'role' => 'bidan',
        'midwife_id' => $this->pharmacist->id,
        'chief_complaint' => 'Kontrol kehamilan',
    ])->assertUnprocessable()
        ->assertJsonValidationErrors(['midwife_id']);

    // Bidan aktif sah disimpan terpisah dari asesmen dokter & perawat
    $saveRes = $this->putJson("/api/v1/examinations/{$this->visitOne->id}/clinical", [
        'role' => 'bidan',
        'midwife_id' => $midwife->id,
        'chief_complaint' => 'Mulas ringan trimester 3',
        'midwifery_data' => [
            'date' => '2026-12-09',
            'time' => '09:15',
            'hpht' => '2026-04-01',
            'hpl' => '2027-01-08',
            'gestational_weeks' => '36',
            'gestational_days' => '0',
        ],
    ])->assertOk()
        ->assertJsonPath('data.midwifery.midwife_id', $midwife->id)
        ->assertJsonPath('data.midwifery.chief_complaint', 'Mulas ringan trimester 3')
        ->assertJsonPath('data.midwifery.gestational_weeks', '36');

    expect(MidwiferyAssessment::query()->where('id_visit', $this->visitOne->id)->exists())->toBeTrue();
    expect($saveRes->json('data.midwifery.hpht'))->toBe('2026-04-01');
});

it('menyinkronkan catatan alergi ke pasien dan mengunci perubahan setelah pemeriksaan selesai', function () {
    Auth::signIn($this->clinician, [ClinicalExamination::MENU_LINK]);

    $this->putJson("/api/v1/examinations/{$this->visitOne->id}/allergies", [
        'allergy_note' => 'Amoxicillin (ruam merah)',
    ])->assertOk()
        ->assertJsonPath('data.has_allergy', true)
        ->assertJsonPath('data.allergy_note', 'Amoxicillin (ruam merah)');

    expect($this->patient->fresh()->alergi)->toBe('ada')
        ->and($this->patient->fresh()->ket_alergi)->toBe('Amoxicillin (ruam merah)')
        ->and($this->patientPerson->fresh()->alergi_lainnya)->toBe('Amoxicillin (ruam merah)');

    // BR-18 & AC-PRK-06: Tolak Selesai jika diagnosis utama, penanganan lanjutan, dan resume belum lengkap
    $this->putJson("/api/v1/examinations/{$this->visitOne->id}/status", [
        'status' => 'Selesai',
    ])->assertUnprocessable()
        ->assertJsonValidationErrors(['status', 'diagnosis', 'follow_up_handling_id', 'final_condition', 'discharge_instruction', 'resume']);

    $icd10 = Icd10Code::create(['code' => 'J06.9', 'nama' => 'ISPA Akut', 'status' => ActiveFlag::Active]);
    $followUp = FollowUpHandling::create(['nama' => 'Kontrol Poli', 'status' => ActiveFlag::Active]);
    PatientDiagnosis::create([
        'id_visit' => $this->visitOne->id,
        'id_diagnosa' => $icd10->id,
        'kategori' => 'Primer',
        'kasus' => 'Kasus Baru',
        'catatan' => '',
        'status' => 1,
    ]);
    $this->visitOne->update([
        'id_penanganan_lanjutan' => $followUp->id,
        'kondisi_akhir_pasien' => 'Membaik',
    ]);

    // Masih ditolak sebelum instruksi pulang & verifikasi DPJP resume tercatat
    $this->putJson("/api/v1/examinations/{$this->visitOne->id}/status", [
        'status' => 'Selesai',
    ])->assertUnprocessable()
        ->assertJsonValidationErrors(['discharge_instruction', 'resume']);

    // Tanggal verifikasi nol legacy ('0000-00-00 00:00:00') dianggap belum terverifikasi -> tetap ditolak 422
    $legacyClinical = ClinicalExamination::create([
        'id_visit' => $this->visitOne->id,
        'instruksi_pulang' => 'Istirahat cukup & kontrol 7 hari',
        'status' => 1,
    ]);

    if (DB::getDriverName() === 'mysql') {
        DB::statement('SET @prev_sql_mode = @@SESSION.sql_mode');
        DB::statement("SET SESSION sql_mode = REPLACE(REPLACE(REPLACE(@@SESSION.sql_mode, 'STRICT_TRANS_TABLES', ''), 'NO_ZERO_IN_DATE', ''), 'NO_ZERO_DATE', '')");
    }

    DB::table('trx_pemeriksaan')->where('id', $legacyClinical->id)->update([
        'id_user' => $this->clinician->id,
        'created_at' => '2026-12-09 09:30:00',
        'waktu_verifikasi_dpjp' => '0000-00-00 00:00:00',
    ]);

    if (DB::getDriverName() === 'mysql') {
        DB::statement('SET SESSION sql_mode = @prev_sql_mode');
    }

    $this->putJson("/api/v1/examinations/{$this->visitOne->id}/status", [
        'status' => 'Selesai',
    ])->assertUnprocessable()
        ->assertJsonValidationErrors(['resume']);

    // Tanggal verifikasi dengan hari tidak valid ('2026-12-00 09:30:00') harus ditolak sebelum rollover tanggal
    if (DB::getDriverName() === 'mysql') {
        DB::statement('SET @prev_sql_mode = @@SESSION.sql_mode');
        DB::statement("SET SESSION sql_mode = REPLACE(REPLACE(REPLACE(@@SESSION.sql_mode, 'STRICT_TRANS_TABLES', ''), 'NO_ZERO_IN_DATE', ''), 'NO_ZERO_DATE', '')");
    }

    DB::table('trx_pemeriksaan')->where('id', $legacyClinical->id)->update([
        'waktu_verifikasi_dpjp' => '2026-12-00 09:30:00',
    ]);

    if (DB::getDriverName() === 'mysql') {
        DB::statement('SET SESSION sql_mode = @prev_sql_mode');
    }

    $this->putJson("/api/v1/examinations/{$this->visitOne->id}/status", [
        'status' => 'Selesai',
    ])->assertUnprocessable()
        ->assertJsonValidationErrors(['resume']);

    DB::table('trx_pemeriksaan')->where('id', $legacyClinical->id)->update([
        'waktu_verifikasi_dpjp' => '2026-12-09 09:30:00',
    ]);

    $this->putJson("/api/v1/examinations/{$this->visitOne->id}/status", [
        'status' => 'Selesai',
    ])->assertOk()
        ->assertJsonPath('data.status', 'Selesai')
        ->assertJsonPath('data.service_status', 'Ya')
        ->assertJsonPath('data.service_locked', true);

    expect($this->visitOne->fresh()->waktu_selesai_periksa)->not->toBeNull();

    // Setelah selesai (Ya), status tidak boleh mundur dan asesmen terkunci (422)
    $this->putJson("/api/v1/examinations/{$this->visitOne->id}/status", ['status' => 'Proses'])
        ->assertUnprocessable();
    $this->putJson("/api/v1/examinations/{$this->visitOne->id}/vitals", ['systole' => 150])
        ->assertUnprocessable();
    $this->putJson("/api/v1/examinations/{$this->visitOne->id}/clinical", ['chief_complaint' => 'Diubah'])
        ->assertUnprocessable();
    $this->putJson("/api/v1/examinations/{$this->visitOne->id}/allergies", ['allergy_note' => 'Diubah'])
        ->assertUnprocessable();
});
