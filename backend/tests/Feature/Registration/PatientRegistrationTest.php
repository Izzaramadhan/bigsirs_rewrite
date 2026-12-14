<?php

use App\Enums\ActiveFlag;
use App\Enums\GuarantorType;
use App\Models\MasterData\District;
use App\Models\MasterData\Education;
use App\Models\MasterData\Guarantor;
use App\Models\MasterData\MasterPersonIndex;
use App\Models\MasterData\Occupation;
use App\Models\MasterData\Province;
use App\Models\MasterData\Regency;
use App\Models\MasterData\Village;
use App\Models\Registration\Patient;
use App\Models\User;
use App\Support\Editor;
use Tests\Support\Auth;

beforeEach(function () {
    $this->staff = User::factory()->create();

    Province::create(['id' => '01', 'nama' => 'Jawa Tengah', 'kode_provinsi' => '33']);
    Province::create(['id' => '02', 'nama' => 'DI Yogyakarta', 'kode_provinsi' => '34']);

    Regency::create(['id' => '0101', 'id_provinsi' => '01', 'nama' => 'Kabupaten Jepara', 'kode_kabupaten' => '3320', 'status' => 1]);
    Regency::create(['id' => '0201', 'id_provinsi' => '02', 'nama' => 'Kota Yogyakarta', 'kode_kabupaten' => '3471', 'status' => 1]);

    District::create(['id' => '0101001', 'id_kabupaten' => '0101', 'nama' => 'Kecamatan Kembar', 'kode_kecamatan' => '332001', 'status' => 1]);
    District::create(['id' => '0201001', 'id_kabupaten' => '0201', 'nama' => 'Kecamatan Kembar', 'kode_kecamatan' => '347101', 'status' => 1]);

    $this->villageA = Village::create(['id_kecamatan' => '0101001', 'nama' => 'Kelurahan Kembar', 'kode_kelurahan' => 'KEL-01', 'status' => 1]);
    $this->villageB = Village::create(['id_kecamatan' => '0201001', 'nama' => 'Kelurahan Kembar', 'kode_kelurahan' => 'KEL-02', 'status' => 1]);
    $this->inactiveVillage = Village::create(['id_kecamatan' => '0101001', 'nama' => 'Kelurahan Nonaktif', 'kode_kelurahan' => 'KEL-00', 'status' => 0]);

    $this->education = Education::create(['pendidikan' => 'S1', 'status' => ActiveFlag::Active]);
    $this->inactiveEducation = Education::create(['pendidikan' => 'Nonaktif Edu', 'status' => ActiveFlag::Inactive]);
    $this->occupation = Occupation::create(['pekerjaan' => 'Pegawai Swasta', 'status' => ActiveFlag::Active]);
    $this->inactiveOccupation = Occupation::create(['pekerjaan' => 'Nonaktif Occ', 'status' => ActiveFlag::Inactive]);

    $this->umum = Guarantor::create([
        'jenis_asuransi' => 'UMUM',
        'pemerintah' => false,
        'type' => GuarantorType::Umum,
        'id_inacbg' => '',
        'kode' => 'UMUM',
        'status' => 1,
    ]);
    $this->bpjs = Guarantor::create([
        'jenis_asuransi' => 'BPJS KESEHATAN',
        'pemerintah' => true,
        'type' => GuarantorType::Bpjs,
        'id_inacbg' => '3',
        'kode' => 'JKN',
        'status' => 1,
    ]);
    $this->inactiveGuarantor = Guarantor::create([
        'jenis_asuransi' => 'Nonaktif Asuransi',
        'pemerintah' => false,
        'type' => GuarantorType::Private,
        'id_inacbg' => '',
        'kode' => 'OFF',
        'status' => 0,
    ]);
});

function patientPayload(array $overrides = []): array
{
    return array_replace_recursive([
        'nik' => '3471011205860001',
        'ihs_number' => null,
        'name' => 'Bambang Setyadi',
        'birth_place' => 'Yogyakarta',
        'birth_date' => '1986-05-12',
        'gender' => 'L',
        'nationality' => 'WNI',
        'address' => 'Jl. Malioboro No. 12',
        'postal_code' => '55271',
        'phone' => '081227788991',
        'email' => 'bambang@example.test',
        'blood_type' => 'O',
        'religion' => 'ISLAM',
        'marital_status' => 'KAWIN',
        'insurance_number' => '0001234567890',
        'hak_kelas' => 'Kelas 1',
        'has_allergy' => 'ada',
        'allergy_notes' => 'Seafood',
        'is_fast_track' => 'ya',
        'patient_category' => 'PASIEN',
        'emergency_contact' => [
            'name' => 'Sri Wahyuni',
            'relationship' => 'Istri',
            'phone' => '081227788992',
            'address' => 'Jl. Malioboro No. 12',
        ],
    ], $overrides);
}

it('membatasi akses CRUD pasien dan membuka rangkaian lookup untuk modul Pendaftaran', function () {
    $this->getJson(route('v1.patients.index'))->assertUnauthorized();
    $this->getJson(route('v1.patients.search', ['q' => 'Bambang']))->assertUnauthorized();
    $this->postJson(route('v1.patients.store'), [])->assertUnauthorized();
    $this->getJson(route('v1.patients.show', ['patient' => 1]))->assertUnauthorized();
    $this->getJson(route('v1.lookups.guarantors'))->assertUnauthorized();

    Auth::signIn(User::factory()->create(), menus: [District::MENU_LINK]);
    $this->getJson(route('v1.patients.index'))->assertForbidden();
    $this->getJson(route('v1.patients.search', ['q' => 'Bambang']))->assertForbidden();
    $this->postJson(route('v1.patients.store'), [])->assertForbidden();
    $this->getJson(route('v1.patients.show', ['patient' => 1]))->assertForbidden();
    $this->getJson(route('v1.lookups.guarantors'))->assertForbidden();

    // Pemegang izin modul Pendaftaran bisa mengakses endpoint pasien + seluruh lookup terkait, namun 403 pada CRUD Master Data
    Auth::signIn($this->staff, menus: [Patient::MENU_LINK]);
    $this->getJson(route('v1.patients.index'))->assertOk();
    $this->getJson(route('v1.lookups.provinces'))->assertOk()->assertJsonCount(2, 'data');
    $this->getJson(route('v1.lookups.regencies', ['province_id' => '01']))->assertOk()->assertJsonCount(1, 'data');
    $this->getJson(route('v1.lookups.districts', ['regency_id' => '0101']))->assertOk()->assertJsonCount(1, 'data');
    $this->getJson(route('v1.lookups.villages', ['district_id' => '0101001']))->assertOk()->assertJsonCount(1, 'data');
    $this->getJson(route('v1.lookups.educations'))->assertOk()->assertJsonCount(1, 'data');
    $this->getJson(route('v1.lookups.occupations'))->assertOk()->assertJsonCount(1, 'data');
    $this->getJson(route('v1.lookups.guarantors'))->assertOk()->assertJsonCount(2, 'data');

    $this->postJson(route('v1.master-data.guarantors.store'), [])->assertForbidden();
    $this->postJson(route('v1.master-data.villages.store'), [])->assertForbidden();
    $this->postJson(route('v1.master-data.educations.store'), [])->assertForbidden();
    $this->postJson(route('v1.master-data.occupations.store'), [])->assertForbidden();
});

it('mendaftarkan pasien baru secara atomik, menerbitkan no_rm 6 digit berurutan, dan mengosongkan no_bpjs untuk UMUM', function () {
    Auth::signIn($this->staff, menus: [Patient::MENU_LINK]);

    $response = $this->postJson(route('v1.patients.store'), patientPayload([
        'province_id' => '02',
        'regency_id' => '0201',
        'district_id' => '0201001',
        'village_id' => $this->villageB->id,
        'education_id' => $this->education->id,
        'occupation_id' => $this->occupation->id,
        'guarantor_id' => $this->umum->id,
    ]));

    $response->assertCreated()
        ->assertJsonPath('data.medical_record_number', '000001')
        ->assertJsonPath('data.nik', '3471011205860001')
        ->assertJsonPath('data.name', 'Bambang Setyadi')
        ->assertJsonPath('data.region.province.id', '02')
        ->assertJsonPath('data.region.regency.id', '0201')
        ->assertJsonPath('data.region.district.id', '0201001')
        ->assertJsonPath('data.region.village.id', (string) $this->villageB->id)
        ->assertJsonPath('data.education.id', $this->education->id)
        ->assertJsonPath('data.occupation.id', $this->occupation->id)
        ->assertJsonPath('data.guarantor.id', $this->umum->id)
        ->assertJsonPath('data.insurance_number', null)
        ->assertJsonPath('data.hak_kelas', null)
        ->assertJsonPath('data.allergies.status', 'ada')
        ->assertJsonPath('data.allergies.notes', 'Seafood')
        ->assertJsonPath('data.fast_track', true)
        ->assertJsonPath('data.emergency_contact.name', 'Sri Wahyuni')
        ->assertJsonPath('data.is_active', true);

    $patient = Patient::query()->firstOrFail();
    expect($patient->no_rm)->toBe('000001')
        ->and($patient->id_user)->toBe($this->staff->id)
        ->and($patient->log_id_mpi)->toBe($patient->id_mpi)
        ->and($patient->deleted_at)->toBeNull();

    $person = MasterPersonIndex::query()->whereKey($patient->id_mpi)->firstOrFail();
    expect($person->jenis_person)->toBe('pasien')
        ->and($person->id_provinsi)->toBe('02')
        ->and($person->id_kabupaten)->toBe('0201')
        ->and($person->id_kecamatan)->toBe('0201001')
        ->and($person->id_kelurahan)->toBe((string) $this->villageB->id)
        ->and($person->id_user)->toBe($this->staff->id);

    // Pendaftaran kedua memakai penjamin BPJS dan mendapat RM 000002
    $second = $this->postJson(route('v1.patients.store'), patientPayload([
        'nik' => '3320011205860002',
        'name' => 'Siti Aminah',
        'gender' => 'P',
        'province_id' => '01',
        'regency_id' => '0101',
        'district_id' => '0101001',
        'village_id' => $this->villageA->id,
        'guarantor_id' => $this->bpjs->id,
        'insurance_number' => '0009998887776',
        'hak_kelas' => 'Kelas 2',
    ]));

    $second->assertCreated()
        ->assertJsonPath('data.medical_record_number', '000002')
        ->assertJsonPath('data.guarantor.id', $this->bpjs->id)
        ->assertJsonPath('data.insurance_number', '0009998887776')
        ->assertJsonPath('data.hak_kelas', 'Kelas 2');
});

it('menolak duplikasi NIK dan validasi wilayah/lookup tanpa meninggalkan rekam parsial', function () {
    Auth::signIn($this->staff, menus: [Patient::MENU_LINK]);

    $this->postJson(route('v1.patients.store'), patientPayload([
        'province_id' => '01',
        'regency_id' => '0101',
        'district_id' => '0101001',
        'village_id' => $this->villageA->id,
        'guarantor_id' => $this->umum->id,
    ]))->assertCreated();

    $initialMpiCount = MasterPersonIndex::query()->withDeleted()->count();
    $initialPatientCount = Patient::query()->withDeleted()->count();

    // Pengajuan ulang NIK yang sama -> 422, tidak meninggalkan baris MPI atau pasien baru
    $this->postJson(route('v1.patients.store'), patientPayload([
        'name' => 'Duplikat NIK',
        'guarantor_id' => $this->umum->id,
    ]))->assertUnprocessable()->assertJsonValidationErrors(['nik']);

    // Kabupaten tidak sesuai provinsi -> 422
    $this->postJson(route('v1.patients.store'), patientPayload([
        'nik' => '3471011205860099',
        'province_id' => '01',
        'regency_id' => '0201',
        'guarantor_id' => $this->umum->id,
    ]))->assertUnprocessable()->assertJsonValidationErrors(['regency_id']);

    // Kelurahan nonaktif atau penjamin nonaktif -> 422
    $this->postJson(route('v1.patients.store'), patientPayload([
        'nik' => '3471011205860098',
        'province_id' => '01',
        'regency_id' => '0101',
        'district_id' => '0101001',
        'village_id' => $this->inactiveVillage->id,
        'guarantor_id' => $this->inactiveGuarantor->id,
        'education_id' => $this->inactiveEducation->id,
        'occupation_id' => $this->inactiveOccupation->id,
    ]))->assertUnprocessable()->assertJsonValidationErrors([
        'village_id', 'guarantor_id', 'education_id', 'occupation_id',
    ]);

    expect(MasterPersonIndex::query()->withDeleted()->count())->toBe($initialMpiCount)
        ->and(Patient::query()->withDeleted()->count())->toBe($initialPatientCount);
});

it('melakukan rollback seluruh perubahan jika penulisan ref_pasien gagal di tengah transaksi', function () {
    Auth::signIn($this->staff, menus: [Patient::MENU_LINK]);

    $initialMpiCount = MasterPersonIndex::query()->withDeleted()->count();
    $initialPatientCount = Patient::query()->withDeleted()->count();

    Patient::creating(function (): bool {
        throw new RuntimeException('Simulasi kegagalan tulis ref_pasien');
    });

    try {
        $this->withoutExceptionHandling()
            ->postJson(route('v1.patients.store'), patientPayload([
                'guarantor_id' => $this->umum->id,
            ]));
        $this->fail('Seharusnya melempar RuntimeException');
    } catch (RuntimeException) {
        // Expected simulated failure
    } finally {
        Patient::flushEventListeners();
    }

    expect(MasterPersonIndex::query()->withDeleted()->count())->toBe($initialMpiCount)
        ->and(Patient::query()->withDeleted()->count())->toBe($initialPatientCount);
});

it('melanjutkan penomoran no_rm melewati format strip legacy dan batas 999999/1000000 tanpa duplikasi', function () {
    Auth::signIn($this->staff, menus: [Patient::MENU_LINK]);

    // Seed RM strip legacy 00-05-00
    $legacyMpi = MasterPersonIndex::create([
        'nama' => 'Pasien Strip Legacy',
        'no_ktp' => '3471011205860111',
        'gender' => 'L',
        'tgl_lahir' => '1980-01-01',
        'no_hp' => '0812000111',
        'status' => ActiveFlag::Active,
    ]);
    Patient::create([
        'id_mpi' => $legacyMpi->id,
        'no_rm' => '00-05-00',
        'id_jenis_asuransi' => $this->umum->id,
        'status' => ActiveFlag::Active,
    ]);

    $afterLegacy = $this->postJson(route('v1.patients.store'), patientPayload([
        'nik' => '3471011205860112',
        'guarantor_id' => $this->umum->id,
    ]))->assertCreated();
    expect($afterLegacy->json('data.medical_record_number'))->toBe('000501');

    // Seed 999999 dan 1000000 -> pasien berikutnya wajib mendapat 1000001 (bukan duplikat 1000000)
    foreach ([['999999', '3471011205860113'], ['1000000', '3471011205860114']] as [$rm, $nik]) {
        $mpi = MasterPersonIndex::create([
            'nama' => "Pasien {$rm}",
            'no_ktp' => $nik,
            'gender' => 'P',
            'tgl_lahir' => '1982-02-02',
            'no_hp' => '0812000222',
            'status' => ActiveFlag::Active,
        ]);
        Patient::create([
            'id_mpi' => $mpi->id,
            'no_rm' => $rm,
            'id_jenis_asuransi' => $this->umum->id,
            'status' => ActiveFlag::Active,
        ]);
    }

    $nextOverMillion = $this->postJson(route('v1.patients.store'), patientPayload([
        'nik' => '3471011205860115',
        'guarantor_id' => $this->umum->id,
    ]))->assertCreated();
    expect($nextOverMillion->json('data.medical_record_number'))->toBe('1000001');
});

it('mencari pasien berdasarkan nama, NIK, nomor RM, tanggal lahir dan menampilkan detail beserta 404', function () {
    Auth::signIn($this->staff, menus: [Patient::MENU_LINK]);

    $created = $this->postJson(route('v1.patients.store'), patientPayload([
        'nik' => '3471011205860077',
        'name' => 'Rina Kusuma',
        'birth_date' => '1991-04-20',
        'province_id' => '02',
        'regency_id' => '0201',
        'district_id' => '0201001',
        'village_id' => $this->villageB->id,
        'guarantor_id' => $this->bpjs->id,
        'insurance_number' => '0005556667778',
    ]))->assertCreated();

    $patientId = $created->json('data.id');
    $noRm = $created->json('data.medical_record_number');

    // Pencarian kosong atau terlalu pendek ditolak 422
    $this->getJson(route('v1.patients.search'))->assertUnprocessable();
    $this->getJson(route('v1.patients.search', ['q' => 'R']))->assertUnprocessable();

    // Cari via Nama
    $this->getJson(route('v1.patients.search', ['q' => 'Rina']))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $patientId);

    // Cari via NIK
    $this->getJson(route('v1.patients.search', ['q' => '3471011205860077']))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.medical_record_number', $noRm);

    // Cari via No. RM (dengan maupun tanpa prefix RM-)
    $this->getJson(route('v1.patients.search', ['q' => "RM-{$noRm}"]))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $patientId);

    // Cari via tanggal lahir saja
    $this->getJson(route('v1.patients.search', ['birth_date' => '1991-04-20']))
        ->assertOk()
        ->assertJsonCount(1, 'data');

    // Pencarian direktori pasien (/api/v1/patients?search= / ?q=) harus benar-benar menyaring
    $this->getJson(route('v1.patients.index', ['search' => 'ZZZZ_TIDAK_ADA_999']))
        ->assertOk()
        ->assertJsonCount(0, 'data')
        ->assertJsonPath('meta.total', 0);

    $this->getJson(route('v1.patients.index', ['q' => 'ZZZZ_TIDAK_ADA_999']))
        ->assertOk()
        ->assertJsonCount(0, 'data');

    $this->getJson(route('v1.patients.index', ['search' => 'Rina']))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $patientId);

    // Daftar pasien dengan filter guarantor_id
    $this->getJson(route('v1.patients.index', ['guarantor_id' => $this->bpjs->id]))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $patientId);

    // Detail pasien sah vs ID tidak ada -> 404
    $this->getJson(route('v1.patients.show', ['patient' => $patientId]))
        ->assertOk()
        ->assertJsonPath('data.id', $patientId)
        ->assertJsonPath('data.region.village.name', 'Kelurahan Kembar');

    $this->getJson(route('v1.patients.show', ['patient' => 999999]))->assertNotFound();

    // Soft-deleted pasien -> 404 di detail & hilang dari pencarian
    Editor::actAs($this->staff->id, function () use ($patientId): void {
        Patient::query()->whereKey($patientId)->firstOrFail()->delete();
    });

    $this->getJson(route('v1.patients.show', ['patient' => $patientId]))->assertNotFound();
    $this->getJson(route('v1.patients.search', ['q' => 'Rina']))
        ->assertOk()
        ->assertJsonCount(0, 'data');
});

it('mengizinkan dokter atau pegawai yang sudah terdaftar di MPI mendaftar sebagai pasien tanpa blokir silang', function () {
    Auth::signIn($this->staff, menus: [Patient::MENU_LINK]);

    MasterPersonIndex::create([
        'no_ktp' => '3471011205860010',
        'nama' => 'dr. Andi, Sp.PD',
        'gender' => 'L',
        'no_hp' => '081234567890',
        'jenis_person' => 'dokter',
        'status' => ActiveFlag::Active,
    ]);

    $this->postJson(route('v1.patients.store'), patientPayload([
        'nik' => '3471011205860010',
        'name' => 'dr. Andi, Sp.PD',
        'guarantor_id' => $this->umum->id,
    ]))->assertCreated();
});

it('memperbarui data pasien lama tanpa mengubah nomor rekam medis dan menolak duplikasi NIK pasien lain', function () {
    Auth::signIn($this->staff, menus: [Patient::MENU_LINK]);

    $first = $this->postJson(route('v1.patients.store'), patientPayload([
        'nik' => '3471011205860021',
        'name' => 'Pasien Pertama',
        'guarantor_id' => $this->umum->id,
    ]))->assertCreated();

    $second = $this->postJson(route('v1.patients.store'), patientPayload([
        'nik' => '3471011205860022',
        'name' => 'Pasien Kedua',
        'guarantor_id' => $this->umum->id,
    ]))->assertCreated();

    $patientId = (int) $first->json('data.id');
    $originalRm = (string) $first->json('data.medical_record_number');

    // Memperbarui data pasien dengan NIK sendiri harus berhasil dan No. RM tidak berubah (BR-06, BR-07)
    $this->putJson(route('v1.patients.update', ['patient' => $patientId]), patientPayload([
        'nik' => '3471011205860021',
        'name' => 'Pasien Pertama Diperbarui',
        'address' => 'Jl. Jenderal Sudirman No. 88',
        'phone' => '081333444555',
        'guarantor_id' => $this->bpjs->id,
        'insurance_number' => '0001122334455',
    ]))->assertOk()
        ->assertJsonPath('data.id', $patientId)
        ->assertJsonPath('data.medical_record_number', $originalRm)
        ->assertJsonPath('data.name', 'Pasien Pertama Diperbarui')
        ->assertJsonPath('data.address', 'Jl. Jenderal Sudirman No. 88');

    // Menyamakan NIK dengan pasien lain harus ditolak 422
    $this->putJson(route('v1.patients.update', ['patient' => $patientId]), patientPayload([
        'nik' => (string) $second->json('data.nik'),
        'name' => 'Pasien Pertama Diperbarui',
        'guarantor_id' => $this->umum->id,
    ]))->assertUnprocessable()->assertJsonValidationErrors(['nik']);

    $this->putJson(route('v1.patients.update', ['patient' => 999999]), patientPayload([
        'nik' => '3471011205860029',
        'name' => 'Tidak Ada',
        'guarantor_id' => $this->umum->id,
    ]))->assertNotFound();

    // Pasien dengan status alergi unknow mempertahankan statusnya saat mengedit kontak
    $unknowPatient = $this->postJson(route('v1.patients.store'), patientPayload([
        'nik' => '3471011205860030',
        'name' => 'Pasien Alergi Unknow',
        'guarantor_id' => $this->umum->id,
        'has_allergy' => 'unknow',
    ]))->assertCreated()
        ->assertJsonPath('data.allergies.status', 'unknow');

    $unknowId = (int) $unknowPatient->json('data.id');
    $this->putJson(route('v1.patients.update', ['patient' => $unknowId]), patientPayload([
        'nik' => '3471011205860030',
        'name' => 'Pasien Alergi Unknow',
        'phone' => '081777888999',
        'guarantor_id' => $this->umum->id,
        'has_allergy' => 'unknow',
    ]))->assertOk()
        ->assertJsonPath('data.phone', '081777888999')
        ->assertJsonPath('data.allergies.status', 'unknow');

    $omittedAllergyPayload = patientPayload([
        'nik' => '3471011205860030',
        'name' => 'Pasien Alergi Unknow',
        'phone' => '081777888000',
        'guarantor_id' => $this->umum->id,
    ]);
    unset($omittedAllergyPayload['has_allergy'], $omittedAllergyPayload['allergy_notes']);

    $this->putJson(route('v1.patients.update', ['patient' => $unknowId]), $omittedAllergyPayload)
        ->assertOk()
        ->assertJsonPath('data.allergies.status', 'unknow');
});
