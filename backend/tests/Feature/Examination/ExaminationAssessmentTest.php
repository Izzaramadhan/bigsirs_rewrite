<?php

use App\Enums\ActiveFlag;
use App\Enums\GuarantorType;
use App\Enums\PolyclinicServiceType;
use App\Models\Admission\Admission;
use App\Models\Admission\Visit;
use App\Models\Examination\ClinicalExamination;
use App\Models\Examination\NursingExamination;
use App\Models\Examination\VitalSign;
use App\Models\MasterData\Doctor;
use App\Models\MasterData\Employee;
use App\Models\MasterData\Guarantor;
use App\Models\MasterData\MasterPersonIndex;
use App\Models\MasterData\Polyclinic;
use App\Models\MasterData\Position;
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

    $polyUmum = Polyclinic::create([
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

    $docPerson1 = MasterPersonIndex::create([
        'nama' => 'dr. Ahmad Pratama, Sp.PD',
        'no_hp' => '08111111111',
        'status' => ActiveFlag::Active,
    ]);
    $this->doctorOne = Doctor::create([
        'id_mpi' => $docPerson1->id,
        'id_spesialisasi' => $spec->id,
        'no_str' => 'STR-DOC-01',
        'status' => ActiveFlag::Active,
    ]);

    $docPerson2 = MasterPersonIndex::create([
        'nama' => 'dr. Rina Lestari, Sp.PD',
        'no_hp' => '08111111112',
        'status' => ActiveFlag::Active,
    ]);
    $this->doctorTwo = Doctor::create([
        'id_mpi' => $docPerson2->id,
        'id_spesialisasi' => $spec->id,
        'no_str' => 'STR-DOC-02',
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
        'no_ktp' => '3404011205950011',
        'nama' => 'Dewi Kusuma',
        'gender' => 'P',
        'tempat_lahir' => 'Bantul',
        'tgl_lahir' => '1991-04-10',
        'alamat' => 'Jl. Parangtritis Km 5',
        'no_hp' => '08190001111',
        'gol_darah' => '-',
        'status' => ActiveFlag::Active,
    ]);
    $patient = Patient::create([
        'id_mpi' => $this->patientPerson->id,
        'id_jenis_asuransi' => $umum->id,
        'no_bpjs' => '',
        'no_rm' => '000301',
        'alergi' => 'tidak',
        'ket_alergi' => '',
        'status' => ActiveFlag::Active,
    ]);

    $adm = Admission::create([
        'id_pasien' => $patient->id,
        'id_jenis_asuransi' => $umum->id,
        'waktu_admisi' => '2026-12-11 08:30:00',
        'cara_masuk' => 'poliklinik',
        'alasan_datang' => 'Pusing',
        'status' => ActiveFlag::Active,
        'created_at' => '2026-12-11 08:30:00',
    ]);
    $this->visit = Visit::create([
        'id_admisi' => $adm->id,
        'id_poliklinik' => $polyUmum->id,
        'id_dokter' => $this->doctorOne->id,
        'order_visum' => 'tidak',
        'rujukan_internal' => '',
        'id_poliklinik_previous' => 0,
        'id_perawat' => 0,
        'id_user_triase' => 0,
        'id_dpjp_residen' => 0,
        'status_dilayani' => 'Proses',
        'status' => 1,
        'created_at' => '2026-12-11 08:30:00',
    ]);
});

it('memvalidasi TTV dan asesmen sekaligus serta membatalkan seluruh penulisan saat salah satu gagal', function () {
    Auth::signIn($this->clinician, [ClinicalExamination::MENU_LINK]);

    // 1. Vitals sah, tetapi peran/aktor perawat tidak sah -> 422 dan ZERO rows tercipta (tidak ada TTV parsial!)
    $this->putJson("/api/v1/examinations/{$this->visit->id}/assessment", [
        'role' => 'perawat',
        'nurse_id' => $this->pharmacist->id,
        'chief_complaint' => 'Keluhan perawat',
        'vitals' => [
            'systole' => 120,
            'diastole' => 80,
            'temperature' => 36.7,
        ],
    ])->assertUnprocessable()
        ->assertJsonValidationErrors(['nurse_id']);

    expect(VitalSign::query()->where('id_visit', $this->visit->id)->count())->toBe(0)
        ->and(ClinicalExamination::query()->where('id_visit', $this->visit->id)->count())->toBe(0)
        ->and(NursingExamination::query()->where('id_visit', $this->visit->id)->count())->toBe(0);

    // 2. Suhu tidak masuk akal -> validasi gagal sebelum menulis dokter/DPJP baru
    $this->putJson("/api/v1/examinations/{$this->visit->id}/assessment", [
        'role' => 'dokter',
        'doctor_id' => $this->doctorTwo->id,
        'chief_complaint' => 'Sesak napas',
        'vitals' => [
            'systole' => 120,
            'diastole' => 80,
            'temperature' => 99.0,
        ],
    ])->assertUnprocessable()
        ->assertJsonValidationErrors(['vitals.temperature']);

    expect($this->visit->fresh()->id_dokter)->toBe($this->doctorOne->id)
        ->and(VitalSign::query()->where('id_visit', $this->visit->id)->count())->toBe(0)
        ->and(ClinicalExamination::query()->where('id_visit', $this->visit->id)->count())->toBe(0);

    // 3. Peran bidan tanpa pegawai bidan aktif ditolak 422, namun skema kebidanan sudah terpetakan
    $this->putJson("/api/v1/examinations/{$this->visit->id}/assessment", [
        'role' => 'bidan',
        'chief_complaint' => 'Tes bidan',
    ])->assertUnprocessable()
        ->assertJsonValidationErrors(['midwife_id']);

    $detail = $this->getJson("/api/v1/examinations/{$this->visit->id}")->assertOk();
    expect($detail->json('data.staff_availability.bidan_schema_mapped'))->toBeTrue()
        ->and($detail->json('data.staff_availability.hais_schema_mapped'))->toBeFalse();
});

it('memelihara kepemilikan field dokter dan perawat saat simpan Dokter lalu Perawat dan mendukung simpan ulang', function () {
    Auth::signIn($this->clinician, [ClinicalExamination::MENU_LINK]);

    // Dokter simpan pertama tanpa mengirim GCS, lingkar pinggang, golongan darah, kesadaran, atau status merokok
    $saveDoc = $this->putJson("/api/v1/examinations/{$this->visit->id}/assessment", [
        'role' => 'dokter',
        'doctor_id' => $this->doctorTwo->id,
        'chief_complaint' => 'Nyeri ulu hati sejak pagi',
        'subjective' => 'Mual setelah sarapan',
        'objective' => 'Nyeri tekan epigastrium (+)',
        'assessment' => 'Dispepsia fungsional',
        'plan' => 'Omeprazole 1x20mg',
        'ppa_instruction' => 'Diet lunak, hindari kopi',
        'vitals' => [
            'systole' => 125,
            'diastole' => 80,
            'heart_rate' => 84,
            'temperature' => 36.8,
        ],
    ])->assertOk();

    // Nilai yang tidak direkam tidak boleh dikarang
    expect($saveDoc->json('data.vitals.gcs'))->toBe('')
        ->and($saveDoc->json('data.vitals.waist_circumference'))->toBe('')
        ->and($saveDoc->json('data.nursing.smoking'))->toBe('')
        ->and($saveDoc->json('data.nursing.general_condition'))->toBe('')
        ->and($saveDoc->json('data.dokter.chief_complaint'))->toBe('Nyeri ulu hati sejak pagi')
        ->and($saveDoc->json('data.dokter.dpjp_id'))->toBe($this->doctorTwo->id);

    // Perawat simpan kedua pada visit yang sama: tidak boleh menimpa SOAP/keluhan/instruksi Dokter!
    $saveNurse = $this->putJson("/api/v1/examinations/{$this->visit->id}/assessment", [
        'role' => 'perawat',
        'nurse_id' => $this->nurse->id,
        'chief_complaint' => 'Pasien tampak memegangi perut saat masuk',
        'smoking_status' => 'Tidak',
        'consciousness' => 'Compos mentis',
        'nursing_notes' => 'Skala nyeri 4/10, akral hangat',
        'ppa_instruction' => 'Edukasi tarik napas dalam',
        'vitals' => [
            'systole' => 128,
            'diastole' => 82,
            'waist_circumference' => 76,
            'blood_type' => 'B',
        ],
    ])->assertOk();

    expect($saveNurse->json('data.dokter.dpjp_id'))->toBe($this->doctorTwo->id)
        ->and($saveNurse->json('data.dokter.chief_complaint'))->toBe('Nyeri ulu hati sejak pagi')
        ->and($saveNurse->json('data.dokter.ppa_instruction'))->toBe('Diet lunak, hindari kopi')
        ->and($saveNurse->json('data.soap.subjective'))->toBe('Mual setelah sarapan')
        ->and($saveNurse->json('data.soap.assessment'))->toBe('Dispepsia fungsional')
        ->and($saveNurse->json('data.nursing.nurse_id'))->toBe($this->nurse->id)
        ->and($saveNurse->json('data.nursing.chief_complaint'))->toBe('Pasien tampak memegangi perut saat masuk')
        ->and($saveNurse->json('data.nursing.smoking'))->toBe('Tidak')
        ->and($saveNurse->json('data.nursing.general_condition'))->toBe('Compos mentis')
        ->and($saveNurse->json('data.nursing.physical_exam_note'))->toBe('Skala nyeri 4/10, akral hangat')
        ->and($saveNurse->json('data.nursing.advice'))->toBe('Edukasi tarik napas dalam')
        ->and($saveNurse->json('data.vitals.waist_circumference'))->toBe('76')
        ->and($saveNurse->json('data.blood_type'))->toBe('B');

    // Simpan ulang Dokter setelah sukses (memperbarui rencana tanpa menimpa data Perawat atau menduplikasi row)
    $reSaveDoc = $this->putJson("/api/v1/examinations/{$this->visit->id}/assessment", [
        'role' => 'dokter',
        'doctor_id' => $this->doctorTwo->id,
        'chief_complaint' => 'Nyeri ulu hati berkurang',
        'subjective' => 'Mual setelah sarapan',
        'objective' => 'Nyeri tekan epigastrium berkurang',
        'assessment' => 'Dispepsia perbaikan',
        'plan' => 'Omeprazole lanjut 5 hari',
        'ppa_instruction' => 'Kontrol bila nyeri berulang',
        'vitals' => [
            'systole' => 122,
            'diastole' => 78,
        ],
    ])->assertOk();

    expect($reSaveDoc->json('data.dokter.chief_complaint'))->toBe('Nyeri ulu hati berkurang')
        ->and($reSaveDoc->json('data.nursing.nurse_id'))->toBe($this->nurse->id)
        ->and($reSaveDoc->json('data.nursing.chief_complaint'))->toBe('Pasien tampak memegangi perut saat masuk')
        ->and($reSaveDoc->json('data.nursing.advice'))->toBe('Edukasi tarik napas dalam')
        ->and($reSaveDoc->json('data.vitals.waist_circumference'))->toBe('76')
        ->and($reSaveDoc->json('data.blood_type'))->toBe('B')
        ->and(VitalSign::query()->where('id_visit', $this->visit->id)->count())->toBe(1)
        ->and(ClinicalExamination::query()->where('id_visit', $this->visit->id)->count())->toBe(1)
        ->and(NursingExamination::query()->where('id_visit', $this->visit->id)->count())->toBe(1);
});

it('memelihara catatan Perawat saat Perawat menyimpan lebih dahulu lalu Dokter menyimpan', function () {
    Auth::signIn($this->clinician, [ClinicalExamination::MENU_LINK]);

    $this->putJson("/api/v1/examinations/{$this->visit->id}/assessment", [
        'role' => 'perawat',
        'nurse_id' => $this->nurse->id,
        'chief_complaint' => 'Triase awal: demam sejak kemarin',
        'smoking_status' => 'Ya',
        'consciousness' => 'Compos mentis',
        'nursing_notes' => 'Observasi suhu berkala',
        'ppa_instruction' => 'Kompres hangat di dahi',
        'vitals' => [
            'temperature' => 38.2,
            'waist_circumference' => 82,
            'blood_type' => 'AB',
        ],
    ])->assertOk();

    $afterDoc = $this->putJson("/api/v1/examinations/{$this->visit->id}/assessment", [
        'role' => 'dokter',
        'doctor_id' => $this->doctorOne->id,
        'chief_complaint' => 'Demam naik turun 2 hari',
        'subjective' => 'Menggigil sore hari',
        'objective' => 'Faring hiperemis ringan',
        'assessment' => 'Observasi febris',
        'plan' => 'Paracetamol 3x500mg',
        'ppa_instruction' => 'Minum cukup dan cek lab bila berlanjut',
        'vitals' => [
            'systole' => 118,
            'diastole' => 76,
            'temperature' => 38.0,
        ],
    ])->assertOk();

    expect($afterDoc->json('data.nursing.nurse_id'))->toBe($this->nurse->id)
        ->and($afterDoc->json('data.nursing.chief_complaint'))->toBe('Triase awal: demam sejak kemarin')
        ->and($afterDoc->json('data.nursing.smoking'))->toBe('Ya')
        ->and($afterDoc->json('data.nursing.general_condition'))->toBe('Compos mentis')
        ->and($afterDoc->json('data.nursing.physical_exam_note'))->toBe('Observasi suhu berkala')
        ->and($afterDoc->json('data.nursing.advice'))->toBe('Kompres hangat di dahi')
        ->and($afterDoc->json('data.vitals.waist_circumference'))->toBe('82')
        ->and($afterDoc->json('data.blood_type'))->toBe('AB')
        ->and($afterDoc->json('data.dokter.chief_complaint'))->toBe('Demam naik turun 2 hari')
        ->and($afterDoc->json('data.dokter.ppa_instruction'))->toBe('Minum cukup dan cek lab bila berlanjut');
});
