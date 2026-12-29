<?php

use App\Enums\ActiveFlag;
use App\Enums\GuarantorType;
use App\Enums\PolyclinicServiceType;
use App\Models\Admission\Admission;
use App\Models\Admission\Visit;
use App\Models\Examination\ClinicalExamination;
use App\Models\Examination\Odontogram;
use App\Models\Examination\PatientDiagnosis;
use App\Models\Examination\PatientIcd9;
use App\Models\MasterData\Doctor;
use App\Models\MasterData\FollowUpHandling;
use App\Models\MasterData\Guarantor;
use App\Models\MasterData\Icd10Code;
use App\Models\MasterData\Icd9Cm;
use App\Models\MasterData\MasterPersonIndex;
use App\Models\MasterData\Polyclinic;
use App\Models\MasterData\Specialization;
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
    $doctor = Doctor::create([
        'id_mpi' => $docPerson->id,
        'id_spesialisasi' => $spec->id,
        'no_str' => 'STR-DX-01',
        'status' => ActiveFlag::Active,
    ]);

    $patientPerson = MasterPersonIndex::create([
        'no_ktp' => '3404011205950055',
        'nama' => 'Hendra Wijaya',
        'gender' => 'L',
        'tempat_lahir' => 'Sleman',
        'tgl_lahir' => '1990-01-15',
        'alamat' => 'Jl. Solo Km 8',
        'no_hp' => '08155555555',
        'status' => ActiveFlag::Active,
    ]);
    $patient = Patient::create([
        'id_mpi' => $patientPerson->id,
        'id_jenis_asuransi' => $umum->id,
        'no_bpjs' => '',
        'no_rm' => '000401',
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
        'id_dokter' => $doctor->id,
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
        'waktu_admisi' => '2026-12-11 10:00:00',
        'cara_masuk' => 'poliklinik',
        'status' => ActiveFlag::Active,
        'created_at' => '2026-12-11 10:00:00',
    ]);
    $this->visitTwo = Visit::create([
        'id_admisi' => $adm2->id,
        'id_poliklinik' => $this->polyGigi->id,
        'id_dokter' => $doctor->id,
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

    $this->icd10A = Icd10Code::create([
        'code' => 'J06.9',
        'code_root' => 'J06',
        'nama' => 'Infeksi Saluran Pernapasan Akut',
        'status' => ActiveFlag::Active,
    ]);
    $this->icd10B = Icd10Code::create([
        'code' => 'K02.1',
        'code_root' => 'K02',
        'nama' => 'Karies Dentin',
        'status' => ActiveFlag::Active,
    ]);
    $this->icd9A = Icd9Cm::create([
        'kode' => '89.03',
        'nama' => 'Interview and evaluation, described as comprehensive',
        'status' => 1,
    ]);
    $this->icd9B = Icd9Cm::create([
        'kode' => '23.09',
        'nama' => 'Extraction of other tooth',
        'status' => 1,
    ]);
});

it('memberi akses lookup ICD-10 dan ICD-9 bagi menu pemeriksaan tanpa membuka CRUD master data', function () {
    Auth::signIn($this->clinician, [ClinicalExamination::MENU_LINK]);

    $this->getJson('/api/v1/lookups/icd10-codes?search=J06&is_active=1')
        ->assertOk()
        ->assertJsonPath('data.0.code', 'J06.9');

    $this->getJson('/api/v1/lookups/icd9-cms?search=89.03&is_active=1')
        ->assertOk()
        ->assertJsonPath('data.0.code', '89.03');

    $this->getJson('/api/v1/master-data/icd10')->assertForbidden();
    $this->getJson('/api/v1/master-data/icd9-cms')->assertForbidden();
});

it('mengelola CRUD diagnosis ICD-10 dengan aturan Primer, duplikasi, odontogram, kepemilikan visit, dan proteksi integrasi', function () {
    $odoVisitOne = Odontogram::create(['id_visit' => $this->visitOne->id, 'no_gigi' => '11', 'kategori_gigi' => 'Dewasa']);
    $odoVisitTwo = Odontogram::create(['id_visit' => $this->visitTwo->id, 'no_gigi' => '46', 'kategori_gigi' => 'Dewasa']);

    Auth::signIn($this->clinician, [ClinicalExamination::MENU_LINK]);

    // 1. Tambah Primer
    $createPrimer = $this->postJson("/api/v1/examinations/{$this->visitOne->id}/diagnoses", [
        'diagnosis_id' => $this->icd10A->id,
        'type' => 'Utama',
        'case_type' => 'Kasus Baru',
        'category' => 'Diagnosis Kerja',
        'note' => 'Keluhan saluran napas',
    ])->assertCreated()
        ->assertJsonPath('data.kategori', 'Primer')
        ->assertJsonPath('data.type', 'Utama')
        ->assertJsonPath('data.case_type', 'Kasus Baru')
        ->assertJsonPath('data.jenis_diagnosis', 'kerja');

    $primerId = $createPrimer->json('data.id');
    $this->assertDatabaseHas('trx_diagnosa', ['id' => $primerId, 'jumlah' => 1]);

    // 2. Tolak duplikasi kode sama di visit sama
    $this->postJson("/api/v1/examinations/{$this->visitOne->id}/diagnoses", [
        'diagnosis_id' => $this->icd10A->id,
        'type' => 'Sekunder',
    ])->assertUnprocessable()
        ->assertJsonValidationErrors(['diagnosis_id']);

    // 3. Tolak Primer kedua ketika sudah ada Primer aktif
    $this->postJson("/api/v1/examinations/{$this->visitOne->id}/diagnoses", [
        'diagnosis_id' => $this->icd10B->id,
        'type' => 'Utama',
    ])->assertUnprocessable()
        ->assertJsonValidationErrors(['type']);

    // 4. Tolak odontogram milik visit lain
    $this->postJson("/api/v1/examinations/{$this->visitOne->id}/diagnoses", [
        'diagnosis_id' => $this->icd10B->id,
        'type' => 'Sekunder',
        'group' => 'gigi',
        'odontogram_id' => $odoVisitTwo->id,
    ])->assertUnprocessable()
        ->assertJsonValidationErrors(['odontogram_id']);

    // 5. Simpan Sekunder dengan odontogram milik visit yang benar
    $createSec = $this->postJson("/api/v1/examinations/{$this->visitOne->id}/diagnoses", [
        'diagnosis_id' => $this->icd10B->id,
        'type' => 'Sekunder',
        'case_type' => 'Kasus Lama',
        'category' => 'Diagnosis Akhir',
        'group' => 'gigi',
        'odontogram_id' => $odoVisitOne->id,
        'note' => 'Karies gigi 11',
    ])->assertCreated()
        ->assertJsonPath('data.group', 'gigi')
        ->assertJsonPath('data.odontogram_id', $odoVisitOne->id)
        ->assertJsonPath('data.tooth_number', '11');

    $secId = $createSec->json('data.id');

    // 6. Tolak ubah & hapus diagnosis milik visit lain dengan 404
    $this->putJson("/api/v1/examinations/{$this->visitTwo->id}/diagnoses/{$secId}", [
        'note' => 'Lintas visit',
    ])->assertNotFound();
    $this->deleteJson("/api/v1/examinations/{$this->visitTwo->id}/diagnoses/{$secId}")->assertNotFound();

    // 7. Update catatan dan status kasus pada visit yang tepat
    $this->putJson("/api/v1/examinations/{$this->visitOne->id}/diagnoses/{$secId}", [
        'note' => 'Catatan diperbarui',
        'case_type' => 'Kasus Baru',
    ])->assertOk()
        ->assertJsonPath('data.note', 'Catatan diperbarui')
        ->assertJsonPath('data.case_type', 'Kasus Baru');

    // 8. Hapus/arsip diagnosis non-integrasi -> deleted_at terisi & status = 0
    $this->deleteJson("/api/v1/examinations/{$this->visitOne->id}/diagnoses/{$secId}")->assertOk();
    $archivedSec = PatientDiagnosis::withDeleted()->find($secId);
    expect($archivedSec->status)->toBe(0)
        ->and($archivedSec->isDeleted())->toBeTrue();

    // 9. Kolom integrasi (ihs_id/status_send_inacbg) dilindungi saat edit catatan & blokir ganti kode / hapus
    $primer = PatientDiagnosis::findOrFail($primerId);
    $primer->forceFill([
        'ihs_id' => 'IHS-DIAG-123',
        'fhir_id' => 'Condition/abc',
        'status_send_inacbg' => 1,
    ])->save();

    $this->putJson("/api/v1/examinations/{$this->visitOne->id}/diagnoses/{$primerId}", [
        'note' => 'Tambahan keterangan klinis',
    ])->assertOk()
        ->assertJsonPath('data.ihs_id', 'IHS-DIAG-123')
        ->assertJsonPath('data.fhir_id', 'Condition/abc')
        ->assertJsonPath('data.status_send_inacbg', 1)
        ->assertJsonPath('data.integration_locked', true);

    $this->putJson("/api/v1/examinations/{$this->visitOne->id}/diagnoses/{$primerId}", [
        'diagnosis_id' => $this->icd10B->id,
    ])->assertUnprocessable()
        ->assertJsonValidationErrors(['diagnosis_id']);

    $this->deleteJson("/api/v1/examinations/{$this->visitOne->id}/diagnoses/{$primerId}")
        ->assertUnprocessable();
});

it('mengelola CRUD prosedur ICD-9 dengan id_odontogram, duplikasi, kepemilikan visit, dan kunci status selesai', function () {
    $odoVisitTwo = Odontogram::create(['id_visit' => $this->visitTwo->id, 'no_gigi' => '36', 'kategori_gigi' => 'Dewasa']);

    Auth::signIn($this->clinician, [ClinicalExamination::MENU_LINK]);

    // 1. Tambah ICD-9 umum -> id_odontogram otomatis 0 di DB & null di resource
    $createUmum = $this->postJson("/api/v1/examinations/{$this->visitOne->id}/icd9", [
        'icd9_id' => $this->icd9A->id,
    ])->assertCreated()
        ->assertJsonPath('data.code', '89.03')
        ->assertJsonPath('data.group', 'umum')
        ->assertJsonPath('data.odontogram_id', null);

    $recUmumId = $createUmum->json('data.id');
    expect(PatientIcd9::findOrFail($recUmumId)->id_odontogram)->toBe(0);

    // 2. Tolak duplikasi ICD-9 sama di visit sama
    $this->postJson("/api/v1/examinations/{$this->visitOne->id}/icd9", [
        'icd9_id' => $this->icd9A->id,
    ])->assertUnprocessable()
        ->assertJsonValidationErrors(['icd9_id']);

    // 3. VisitTwo (Poli Gigi) menyimpan ICD-9 terkait odontogram visitTwo sendiri
    $createGigi = $this->postJson("/api/v1/examinations/{$this->visitTwo->id}/icd9", [
        'icd9_id' => $this->icd9B->id,
        'group' => 'gigi',
        'odontogram_id' => $odoVisitTwo->id,
    ])->assertCreated()
        ->assertJsonPath('data.group', 'gigi')
        ->assertJsonPath('data.odontogram_id', $odoVisitTwo->id)
        ->assertJsonPath('data.tooth_number', '36');

    $recGigiId = $createGigi->json('data.id');

    // 4. Proteksi lintas visit (404) & hapus
    $this->deleteJson("/api/v1/examinations/{$this->visitOne->id}/icd9/{$recGigiId}")->assertNotFound();
    $this->deleteJson("/api/v1/examinations/{$this->visitOne->id}/icd9/{$recUmumId}")->assertOk();
    expect(PatientIcd9::withDeleted()->findOrFail($recUmumId)->status)->toBe(0);

    // 5. Kunjungan selesai menolak tambah/ubah/hapus ICD-10 dan ICD-9
    $this->putJson("/api/v1/examinations/{$this->visitTwo->id}/status", ['status' => 'Selesai'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['diagnosis', 'follow_up_handling_id']);

    $followUp = FollowUpHandling::create(['nama' => 'Pulang Sehat', 'status' => ActiveFlag::Active]);
    $this->postJson("/api/v1/examinations/{$this->visitTwo->id}/diagnoses", [
        'diagnosis_id' => $this->icd10A->id,
        'type' => 'Utama',
        'case_type' => 'Kasus Baru',
        'category' => 'Diagnosis Kerja',
    ])->assertCreated();
    $this->visitTwo->update([
        'id_penanganan_lanjutan' => $followUp->id,
        'kondisi_akhir_pasien' => 'Membaik',
    ]);
    ClinicalExamination::create([
        'id_visit' => $this->visitTwo->id,
        'instruksi_pulang' => 'Kontrol bila nyeri berlanjut',
        'waktu_verifikasi_dpjp' => '2026-12-11 10:30:00',
        'status' => 1,
        'created_at' => '2026-12-11 10:30:00',
    ]);

    $this->putJson("/api/v1/examinations/{$this->visitTwo->id}/status", ['status' => 'Selesai'])->assertOk();
    $this->postJson("/api/v1/examinations/{$this->visitTwo->id}/icd9", ['icd9_id' => $this->icd9A->id])->assertUnprocessable();
    $this->deleteJson("/api/v1/examinations/{$this->visitTwo->id}/icd9/{$recGigiId}")->assertUnprocessable();
});
