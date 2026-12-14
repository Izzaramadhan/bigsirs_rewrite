<?php

use App\Enums\ActiveFlag;
use App\Enums\GuarantorType;
use App\Enums\PolyclinicServiceType;
use App\Models\Admission\Admission;
use App\Models\Admission\Queue;
use App\Models\Admission\Visit;
use App\Models\Examination\ClinicalExamination;
use App\Models\Examination\PatientDiagnosis;
use App\Models\Examination\ProcedureOrder;
use App\Models\Examination\SurgeryReport;
use App\Models\Examination\SurgerySchedule;
use App\Models\Examination\VkProcedureLog;
use App\Models\MasterData\Bed;
use App\Models\MasterData\Building;
use App\Models\MasterData\Doctor;
use App\Models\MasterData\Employee;
use App\Models\MasterData\Floor;
use App\Models\MasterData\FollowUpHandling;
use App\Models\MasterData\Guarantor;
use App\Models\MasterData\Icd10Code;
use App\Models\MasterData\MasterPersonIndex;
use App\Models\MasterData\MedicalProcedure;
use App\Models\MasterData\Polyclinic;
use App\Models\MasterData\Position;
use App\Models\MasterData\ProcedureCategory;
use App\Models\MasterData\Room;
use App\Models\MasterData\RoomClass;
use App\Models\MasterData\Specialization;
use App\Models\MasterData\TariffType;
use App\Models\MasterData\Ward;
use App\Models\Registration\Patient;
use App\Models\User;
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

    $this->specBedah = Specialization::create([
        'kode' => 'BD',
        'nama_spesialisasi' => 'Bedah Umum',
        'status' => ActiveFlag::Active,
    ]);
    $nursePos = Position::create([
        'kode' => 'PRW',
        'jabatan' => 'Perawat Pelaksana',
        'deskripsi' => 'Keperawatan',
        'status' => ActiveFlag::Active,
    ]);

    $docPerson = MasterPersonIndex::create([
        'nama' => 'dr. Hendra Bedah, Sp.B',
        'no_hp' => '08111111111',
        'status' => ActiveFlag::Active,
    ]);
    $this->doctor = Doctor::create([
        'id_mpi' => $docPerson->id,
        'id_spesialisasi' => $this->specBedah->id,
        'no_str' => 'STR-OP-01',
        'status' => ActiveFlag::Active,
    ]);

    $nursePerson = MasterPersonIndex::create([
        'nama' => 'Ns. Budi, S.Kep',
        'no_hp' => '08122223333',
        'status' => ActiveFlag::Active,
    ]);
    $this->nurse = Employee::create([
        'id_mpi' => $nursePerson->id,
        'nip' => '199101012015011001',
        'id_jabatan' => $nursePos->id,
        'status' => ActiveFlag::Active,
    ]);

    $patientPerson = MasterPersonIndex::create([
        'no_ktp' => '3404011205950088',
        'nama' => 'Siti Aminah',
        'gender' => 'P',
        'no_hp' => '08177778888',
        'status' => ActiveFlag::Active,
    ]);
    $patient = Patient::create([
        'id_mpi' => $patientPerson->id,
        'id_jenis_asuransi' => $umum->id,
        'no_bpjs' => '',
        'no_rm' => '000701',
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

    // Building -> Floor -> Ward -> RoomClass -> Room -> Bed
    $building = Building::create(['nama' => 'Gedung Sentral', 'status' => ActiveFlag::Active]);
    $floor = Floor::create(['id_gedung' => $building->id, 'nama' => 'Lantai 2', 'status' => ActiveFlag::Active]);
    $ward = Ward::create(['id_lantai' => $floor->id, 'kode' => 'IBS', 'nama' => 'Kamar Operasi IBS', 'status' => ActiveFlag::Active]);
    $roomClass = RoomClass::create(['kode' => 'OK-1', 'nama' => 'Kelas OK Utama', 'status' => ActiveFlag::Active]);
    $room = Room::create([
        'id_bangsal' => $ward->id,
        'id_kelas' => $roomClass->id,
        'kode' => 'OK-A',
        'nama' => 'Ruang OK 1',
        'status' => ActiveFlag::Active,
    ]);
    $this->bedAvailable = Bed::create([
        'id_kamar' => $room->id,
        'nama' => 'Meja Operasi 1',
        'status' => ActiveFlag::Active,
    ]);
    $this->bedOccupied = Bed::create([
        'id_kamar' => $room->id,
        'nama' => 'Meja Operasi Terpakai',
        'status' => ActiveFlag::Active,
    ]);
    $this->bedOccupied->forceFill(['tersedia' => 'terpakai'])->save();

    $tariffType = TariffType::create(['kode' => 'RJ', 'nama' => 'Rawat Jalan', 'deskripsi' => 'RJ', 'status' => 1]);
    $procCat = ProcedureCategory::create(['kode' => 'VK', 'nama' => 'VK', 'deskripsi' => 'VK', 'status' => 1]);
    $procRef = MedicalProcedure::create([
        'id_jenis_tarif' => $tariffType->id,
        'id_kategori' => $procCat->id,
        'kode' => 'TDK-VK01',
        'nama' => 'Partus Normal',
        'harga' => 500000,
        'status' => '1',
    ]);

    $this->procVisitOne = ProcedureOrder::create([
        'id_visit' => $this->visitOne->id,
        'id_tindakan' => $procRef->id,
        'qty' => 1,
        'group' => 'umum',
        'status' => 1,
        'created_at' => '2026-12-11 08:10:00',
    ]);
    $this->procVisitTwo = ProcedureOrder::create([
        'id_visit' => $this->visitTwo->id,
        'id_tindakan' => $procRef->id,
        'qty' => 1,
        'group' => 'umum',
        'status' => 1,
        'created_at' => '2026-12-11 09:10:00',
    ]);

    $this->followUpActive = FollowUpHandling::create([
        'nama' => 'Kontrol Rawat Jalan',
        'status' => 1,
        'kode_inacbg' => 2,
    ]);
    $this->followUpInactive = FollowUpHandling::create([
        'nama' => 'Arsip Lama',
        'status' => 0,
        'kode_inacbg' => 5,
    ]);
});

it('memberi akses baca lookup operasi & penanganan lanjutan bagi pemeriksaan tanpa membuka CRUD master data', function () {
    Auth::signIn($this->clinician, [ClinicalExamination::MENU_LINK]);

    $this->getJson('/api/v1/lookups/specializations')->assertOk()
        ->assertJsonPath('data.0.id', $this->specBedah->id);
    $this->getJson('/api/v1/lookups/beds?availability=kosong')->assertOk()
        ->assertJsonPath('data.0.id', $this->bedAvailable->id);
    $this->getJson('/api/v1/lookups/follow-up-handlings')->assertOk()
        ->assertJsonPath('data.0.id', $this->followUpActive->id);

    $this->getJson('/api/v1/master-data/beds')->assertForbidden();
    $this->getJson('/api/v1/master-data/follow-up-handlings')->assertForbidden();
});

it('mengelola jadwal operasi IBS dengan validasi bed, bentrok jadwal, idempotency, dan kunci pasca laporan/terlaksana', function () {
    Auth::signIn($this->clinician, [ClinicalExamination::MENU_LINK]);

    // Tolak bed yang berstatus terpakai
    $this->postJson("/api/v1/examinations/{$this->visitOne->id}/surgery-schedules", [
        'bed_id' => $this->bedOccupied->id,
        'specialization_id' => $this->specBedah->id,
        'scheduled_at' => '2026-12-12 10:00:00',
        'procedure_type' => 'Apendektomi',
    ])->assertStatus(422);

    $payload = [
        'bed_id' => $this->bedAvailable->id,
        'specialization_id' => $this->specBedah->id,
        'scheduled_at' => '2026-12-12 10:00:00',
        'procedure_type' => 'Apendektomi',
        'idempotency_key' => 'ibs-001',
    ];

    $created = $this->postJson("/api/v1/examinations/{$this->visitOne->id}/surgery-schedules", $payload)
        ->assertCreated()
        ->assertJsonPath('data.bed_id', $this->bedAvailable->id)
        ->assertJsonPath('data.can_edit', true);

    $schedId = (int) $created->json('data.id');

    // Replay
    $this->postJson("/api/v1/examinations/{$this->visitOne->id}/surgery-schedules", $payload)
        ->assertOk()
        ->assertJsonPath('data.id', $schedId);
    expect(SurgerySchedule::count())->toBe(1);

    // Tolak jadwal bentrok pada bed & waktu sama dari visitTwo
    $this->postJson("/api/v1/examinations/{$this->visitTwo->id}/surgery-schedules", [
        'bed_id' => $this->bedAvailable->id,
        'specialization_id' => $this->specBedah->id,
        'scheduled_at' => '2026-12-12 10:00:00',
        'procedure_type' => 'Herniotomi',
    ])->assertStatus(422);

    // Cross-visit 404
    $this->deleteJson("/api/v1/examinations/{$this->visitTwo->id}/surgery-schedules/{$schedId}")->assertNotFound();

    // Update jadwal terbuka
    $this->putJson("/api/v1/examinations/{$this->visitOne->id}/surgery-schedules/{$schedId}", [
        'bed_id' => $this->bedAvailable->id,
        'specialization_id' => $this->specBedah->id,
        'scheduled_at' => '2026-12-12 13:00:00',
        'procedure_type' => 'Apendektomi Laparoskopi',
    ])->assertOk()
        ->assertJsonPath('data.procedure_type', 'Apendektomi Laparoskopi');

    // Kunci ketika terlaksana = 1
    SurgerySchedule::whereKey($schedId)->update(['terlaksana' => 1]);
    $this->deleteJson("/api/v1/examinations/{$this->visitOne->id}/surgery-schedules/{$schedId}")->assertStatus(422);
});

it('memisahkan penatalaksanaan VK per tindakan kunjungan dan mengelola laporan operasi secara independen', function () {
    Auth::signIn($this->clinician, [ClinicalExamination::MENU_LINK]);

    // Tolak tindakan milik visitTwo pada VK log visitOne
    $this->postJson("/api/v1/examinations/{$this->visitOne->id}/vk-logs", [
        'procedure_order_id' => $this->procVisitTwo->id,
        'qty' => 1,
        'time' => '08:00',
    ])->assertStatus(422);

    // Simpan VK log sukses (tanpa kolom created_at di DB!)
    $vkRes = $this->postJson("/api/v1/examinations/{$this->visitOne->id}/vk-logs", [
        'procedure_order_id' => $this->procVisitOne->id,
        'qty' => 1,
        'time' => '08:00',
        'response_time' => '08:15',
        'morning_qty' => 1,
        'morning_time' => '08:05',
        'morning_response' => 'Stabil',
        'idempotency_key' => 'vk-001',
    ])->assertCreated()
        ->assertJsonPath('data.procedure_order_id', $this->procVisitOne->id);

    $vkId = (int) $vkRes->json('data.id');
    expect(VkProcedureLog::count())->toBe(1);

    // Simpan Laporan Operasi
    $repRes = $this->postJson("/api/v1/examinations/{$this->visitOne->id}/surgery-reports", [
        'surgeon_id' => $this->doctor->id,
        'nurse_id' => $this->nurse->id,
        'anesthesia_type' => 'Spinal',
        'surgery_grade' => 'besar',
        'surgery_name' => 'SC Elektif',
        'sent_to_pa' => 'tidak',
        'operation_date' => '2026-12-11',
        'start_time' => '09:00',
        'end_time' => '10:30',
        'findings' => 'Janin lahir hidup bugar, perdarahan terkontrol.',
        'idempotency_key' => 'rep-001',
    ])->assertCreated()
        ->assertJsonPath('data.surgery_grade', 'besar');

    $repId = (int) $repRes->json('data.id');
    expect(SurgeryReport::count())->toBe(1);

    // Cross-visit 404 & cleanup hapus
    $this->deleteJson("/api/v1/examinations/{$this->visitTwo->id}/vk-logs/{$vkId}")->assertNotFound();
    $this->deleteJson("/api/v1/examinations/{$this->visitTwo->id}/surgery-reports/{$repId}")->assertNotFound();

    $this->deleteJson("/api/v1/examinations/{$this->visitOne->id}/vk-logs/{$vkId}")->assertOk();
    $this->deleteJson("/api/v1/examinations/{$this->visitOne->id}/surgery-reports/{$repId}")->assertOk();
});

it('menyimpan draf resume medis dan memfinalisasi kunjungan bersama ref_penanganan_lanjutan', function () {
    Auth::signIn($this->clinician, [ClinicalExamination::MENU_LINK]);

    // Tolak ref_penanganan_lanjutan nonaktif
    $this->putJson("/api/v1/examinations/{$this->visitOne->id}/resume", [
        'follow_up_handling_id' => $this->followUpInactive->id,
        'doctor_id' => $this->doctor->id,
        'finalize' => false,
    ])->assertStatus(422);

    // Simpan draf terlebih dahulu -> status tetap terbuka
    $this->putJson("/api/v1/examinations/{$this->visitOne->id}/resume", [
        'follow_up_handling_id' => $this->followUpActive->id,
        'doctor_id' => $this->doctor->id,
        'paramedic_id' => $this->nurse->id,
        'final_condition' => 'Membaik',
        'discharge_instruction' => 'Kontrol 7 hari lagi',
        'control_letter_consent' => 'ya',
        'finalize' => false,
    ])->assertOk()
        ->assertJsonPath('data.service_locked', false)
        ->assertJsonPath('data.resume.follow_up_handling_id', $this->followUpActive->id)
        ->assertJsonPath('data.resume.follow_up_handling_name', 'Kontrol Rawat Jalan')
        ->assertJsonPath('data.resume.discharge_instruction', 'Kontrol 7 hari lagi');

    // Finalisasi resume ditolak sebelum ada diagnosis utama (Primer)
    $this->putJson("/api/v1/examinations/{$this->visitOne->id}/resume", [
        'follow_up_handling_id' => $this->followUpActive->id,
        'doctor_id' => $this->doctor->id,
        'paramedic_id' => $this->nurse->id,
        'final_condition' => 'Membaik',
        'discharge_instruction' => 'Kontrol 7 hari lagi ke Poli',
        'control_letter_consent' => 'ya',
        'finalize' => true,
    ])->assertStatus(422)
        ->assertJsonValidationErrors(['diagnosis', 'status']);

    $icd10 = Icd10Code::create(['code' => 'K30', 'nama' => 'Dispepsia', 'status' => ActiveFlag::Active]);
    PatientDiagnosis::create([
        'id_visit' => $this->visitOne->id,
        'id_diagnosa' => $icd10->id,
        'kategori' => 'Primer',
        'kasus' => 'Kasus Baru',
        'catatan' => '',
        'status' => 1,
    ]);

    // Finalisasi resume ditolak bila kondisi akhir pasien & instruksi pulang kosong
    $this->putJson("/api/v1/examinations/{$this->visitOne->id}/resume", [
        'follow_up_handling_id' => $this->followUpActive->id,
        'doctor_id' => $this->doctor->id,
        'finalize' => true,
    ])->assertStatus(422)
        ->assertJsonValidationErrors(['final_condition', 'discharge_instruction', 'status']);

    // Finalisasi resume -> status_dilayani = Ya, antrean disinkronkan (dilayani = 1, status_panggil = 1), + kunci edit
    $resumeQueue = Queue::create([
        'id_poliklinik' => $this->polyUmum->id,
        'no_rm' => '000701',
        'id_dokter' => $this->doctor->id,
        'no_antrian' => '001',
        'tanggal' => '2026-12-11',
        'id_admisi' => $this->visitOne->id_admisi,
        'id_visit' => $this->visitOne->id,
        'dilayani' => '0',
        'status_panggil' => '0',
        'status' => ActiveFlag::Active,
        'created_at' => '2026-12-11 08:05:00',
    ]);

    $this->putJson("/api/v1/examinations/{$this->visitOne->id}/resume", [
        'follow_up_handling_id' => $this->followUpActive->id,
        'doctor_id' => $this->doctor->id,
        'paramedic_id' => $this->nurse->id,
        'final_condition' => 'Membaik',
        'discharge_instruction' => 'Kontrol 7 hari lagi ke Poli',
        'control_letter_consent' => 'ya',
        'finalize' => true,
    ])->assertOk()
        ->assertJsonPath('data.status', 'Selesai')
        ->assertJsonPath('data.service_locked', true)
        ->assertJsonPath('data.queue_called', true)
        ->assertJsonPath('data.resume.is_finalized', true);

    expect($this->visitOne->fresh()->status_dilayani)->toBe('Ya')
        ->and($this->visitOne->fresh()->id_penanganan_lanjutan)->toBe($this->followUpActive->id)
        ->and($resumeQueue->fresh()->dilayani)->toBe('1')
        ->and($resumeQueue->fresh()->status_panggil)->toBe('1');

    // Perubahan lanjutan ditolak 422 setelah finalisasi
    $this->putJson("/api/v1/examinations/{$this->visitOne->id}/resume", [
        'follow_up_handling_id' => $this->followUpActive->id,
        'doctor_id' => $this->doctor->id,
        'finalize' => false,
    ])->assertStatus(422);
});
