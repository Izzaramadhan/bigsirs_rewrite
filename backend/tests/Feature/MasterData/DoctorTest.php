<?php

use App\Enums\ActiveFlag;
use App\Enums\DeletedMarker;
use App\Models\MasterData\District;
use App\Models\MasterData\Doctor;
use App\Models\MasterData\Education;
use App\Models\MasterData\MasterPersonIndex;
use App\Models\MasterData\Occupation;
use App\Models\MasterData\Province;
use App\Models\MasterData\Regency;
use App\Models\MasterData\Specialization;
use App\Models\MasterData\Village;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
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

    $this->education = Education::create(['pendidikan' => 'S2 Kedokteran', 'status' => ActiveFlag::Active]);
    $this->occupation = Occupation::create(['pekerjaan' => 'Dokter Spesialis', 'status' => ActiveFlag::Active]);

    $this->specChild = Specialization::create(['kode' => 'SP-A', 'nama_spesialisasi' => 'Anak', 'title' => 'Sp.A', 'status' => ActiveFlag::Active]);
    $this->specInternal = Specialization::create(['kode' => 'SP-PD', 'nama_spesialisasi' => 'Penyakit Dalam', 'title' => 'Sp.PD', 'status' => ActiveFlag::Active]);
});

it('mengatur izin CRUD Dokter dan akses baca lookup untuk pemilik serta modul pemakai', function () {
    $this->getJson(route('v1.master-data.doctors.index'))->assertUnauthorized();
    $this->postJson(route('v1.master-data.doctors.store'), [])->assertUnauthorized();
    $this->getJson(route('v1.lookups.doctors'))->assertUnauthorized();
    $this->getJson(route('v1.lookups.specializations'))->assertUnauthorized();

    Auth::signIn(User::factory()->create(), menus: [District::MENU_LINK]);
    $this->getJson(route('v1.master-data.doctors.index'))->assertForbidden();
    $this->postJson(route('v1.master-data.doctors.store'), [])->assertForbidden();
    $this->getJson(route('v1.lookups.doctors'))->assertForbidden();
    $this->getJson(route('v1.lookups.specializations'))->assertForbidden();

    $mpi = MasterPersonIndex::create([
        'no_ktp' => '3320010101850001',
        'nama' => 'dr. Sinta, Sp.A',
        'gender' => 'P',
        'no_hp' => '08123456789',
        'jenis_person' => 'dokter',
        'status' => ActiveFlag::Active,
    ]);
    $doctor = Doctor::create([
        'id_mpi' => $mpi->id,
        'id_spesialisasi' => $this->specChild->id,
        'status' => ActiveFlag::Active,
    ]);

    // Pemilik modul Dokter dapat memakai seluruh lookup yang dibutuhkan, tetapi mendapat 403 pada CRUD master lain
    Auth::signIn(User::factory()->create(), menus: [Doctor::MENU_LINK]);
    $this->getJson(route('v1.master-data.doctors.index'))->assertOk();
    $this->getJson(route('v1.lookups.doctors'))->assertOk()->assertJsonCount(1, 'data');
    $this->getJson(route('v1.lookups.specializations'))->assertOk()->assertJsonCount(2, 'data');
    $this->getJson(route('v1.lookups.provinces'))->assertOk()->assertJsonCount(2, 'data');
    $this->getJson(route('v1.lookups.regencies', ['province_id' => '01']))->assertOk()->assertJsonCount(1, 'data');
    $this->getJson(route('v1.lookups.districts', ['regency_id' => '0101']))->assertOk()->assertJsonCount(1, 'data');
    $this->getJson(route('v1.lookups.villages', ['district_id' => '0101001']))->assertOk()->assertJsonCount(1, 'data');
    $this->getJson(route('v1.lookups.educations'))->assertOk()->assertJsonCount(1, 'data');
    $this->getJson(route('v1.lookups.occupations'))->assertOk()->assertJsonCount(1, 'data');

    $this->postJson(route('v1.master-data.regencies.store'), [])->assertForbidden();
    $this->postJson(route('v1.master-data.districts.store'), [])->assertForbidden();
    $this->postJson(route('v1.master-data.villages.store'), [])->assertForbidden();
    $this->postJson(route('v1.master-data.educations.store'), [])->assertForbidden();
    $this->postJson(route('v1.master-data.occupations.store'), [])->assertForbidden();

    // Modul Jadwal Dokter boleh membaca lookup dokter, tetapi ditolak pada CRUD Dokter
    Auth::signIn(User::factory()->create(), menus: ['masterdata/jadwal_dokter/']);
    $this->getJson(route('v1.lookups.doctors'))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.name', 'dr. Sinta, Sp.A');
    $this->getJson(route('v1.master-data.doctors.index'))->assertForbidden();
    $this->getJson(route('v1.master-data.doctors.show', $doctor))->assertForbidden();
    $this->postJson(route('v1.master-data.doctors.store'), [])->assertForbidden();
    $this->putJson(route('v1.master-data.doctors.update', $doctor), [])->assertForbidden();
    $this->patchJson(route('v1.master-data.doctors.status', $doctor), ['is_active' => false])->assertForbidden();
    $this->deleteJson(route('v1.master-data.doctors.destroy', $doctor))->assertForbidden();

    // Modul Spesialisasi boleh membaca lookup spesialisasi, tetapi ditolak pada CRUD Dokter
    Auth::signIn(User::factory()->create(), menus: [Specialization::MENU_LINK]);
    $this->getJson(route('v1.lookups.specializations'))->assertOk()->assertJsonCount(2, 'data');
    $this->getJson(route('v1.master-data.doctors.index'))->assertForbidden();
});

it('menambah, membaca, mengubah, mengupload tanda tangan, toggle status, dan mengarsipkan dokter dengan audit SIMRS', function () {
    Storage::fake('public');
    Auth::signIn($this->staff, menus: [Doctor::MENU_LINK]);

    $payload = [
        'person' => [
            'national_id' => '3320010101850001',
            'name' => ' dr. Budi Santoso, Sp.A ',
            'birth_place' => ' Semarang ',
            'birth_date' => '1985-05-10',
            'gender' => 'L',
            'blood_type' => '-',
            'religion' => 'Islam',
            'marital_status' => 'Kawin',
            'nationality' => 'WNI',
            'allergies' => ' Debu ',
            'address' => ' Jl. Kesehatan No. 1 ',
            'province_id' => '01',
            'regency_id' => '0101',
            'district_id' => '0101001',
            'village_id' => $this->villageA->id,
            'postal_code' => '59411',
            'phone' => '081234567890',
            'email' => 'budi@simrs.local',
            'ihs_number' => '1000999888',
            'education_id' => $this->education->id,
            'occupation_id' => $this->occupation->id,
        ],
        'professional' => [
            'specialization_id' => $this->specChild->id,
            'str_number' => ' STR-001 ',
            'sip_number' => ' SIP-001 ',
            'sip_valid_until' => '2029-12-31',
            'bpjs_dpjp_code' => ' 99001 ',
            'queue_code' => ' A1 ',
        ],
        'signature' => UploadedFile::fake()->createWithContent(
            'ttd-budi.png',
            (string) base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='),
        ),
    ];

    $createResponse = $this->post(route('v1.master-data.doctors.store'), $payload, ['Accept' => 'application/json'])
        ->assertCreated()
        ->assertJsonPath('data.name', 'dr. Budi Santoso, Sp.A')
        ->assertJsonPath('data.person.province_id', '01')
        ->assertJsonPath('data.person.regency_id', '0101')
        ->assertJsonPath('data.person.district_id', '0101001')
        ->assertJsonPath('data.person.village_id', $this->villageA->id)
        ->assertJsonPath('data.person.blood_type', '-')
        ->assertJsonPath('data.person.email', 'budi@simrs.local')
        ->assertJsonPath('data.specialization.name', 'Anak')
        ->assertJsonPath('data.queue_code', 'A1')
        ->assertJsonPath('data.has_signature', true)
        ->assertJsonPath('data.is_active', true);

    $doctorId = $createResponse->json('data.id');
    $mpiId = $createResponse->json('data.mpi_id');
    $storedTtd = DB::table('ref_dokter')->where('id', $doctorId)->value('ttd');
    expect($storedTtd)->toBeString()->and(Storage::disk('public')->exists($storedTtd))->toBeTrue();

    $this->assertDatabaseHas('master_person_index', [
        'id' => $mpiId,
        'nama' => 'dr. Budi Santoso, Sp.A',
        'id_provinsi' => '01',
        'id_kabupaten' => '0101',
        'id_kecamatan' => '0101001',
        'id_kelurahan' => (string) $this->villageA->id,
        'gol_darah' => '-',
        'jenis_person' => 'dokter',
        'id_user' => $this->staff->id,
        'deleted_at' => DeletedMarker::ZERO,
    ]);

    $this->assertDatabaseHas('ref_dokter', [
        'id' => $doctorId,
        'id_mpi' => $mpiId,
        'id_spesialisasi' => $this->specChild->id,
        'no_str' => 'STR-001',
        'sip' => 'SIP-001',
        'kode_dpjp' => '99001',
        'kode_antrian' => 'A1',
        'status' => ActiveFlag::Active->value,
        'id_user' => $this->staff->id,
        'deleted_at' => DeletedMarker::ZERO,
    ]);

    // Update dengan multipart POST + _method=PUT, pindah wilayah ke DI Yogyakarta dan hapus tanda tangan
    $this->post(route('v1.master-data.doctors.update', $doctorId), [
        '_method' => 'PUT',
        'person' => [
            'national_id' => '3320010101850001',
            'name' => 'dr. Budi Santoso, Sp.PD',
            'gender' => 'L',
            'province_id' => '02',
            'regency_id' => '0201',
            'district_id' => '0201001',
            'village_id' => $this->villageB->id,
            'phone' => '',
        ],
        'professional' => [
            'specialization_id' => $this->specInternal->id,
            'str_number' => '',
            'sip_number' => 'SIP-002',
        ],
        'remove_signature' => '1',
    ], ['Accept' => 'application/json'])
        ->assertOk()
        ->assertJsonPath('data.name', 'dr. Budi Santoso, Sp.PD')
        ->assertJsonPath('data.person.province_id', '02')
        ->assertJsonPath('data.person.village_id', $this->villageB->id)
        ->assertJsonPath('data.str_number', null)
        ->assertJsonPath('data.has_signature', false)
        ->assertJsonPath('data.signature_url', null);

    expect(Storage::disk('public')->exists($storedTtd))->toBeFalse();
    $this->assertDatabaseHas('master_person_index', [
        'id' => $mpiId,
        'no_hp' => '',
        'id_provinsi' => '02',
        'id_kelurahan' => (string) $this->villageB->id,
    ]);

    // PATCH parsial tidak mengosongkan kolom lain
    $this->patchJson(route('v1.master-data.doctors.update', $doctorId), [
        'professional' => ['queue_code' => 'B9'],
    ])->assertOk()
        ->assertJsonPath('data.name', 'dr. Budi Santoso, Sp.PD')
        ->assertJsonPath('data.sip_number', 'SIP-002')
        ->assertJsonPath('data.queue_code', 'B9');

    // Toggle status tidak menghapus baris
    $this->patchJson(route('v1.master-data.doctors.status', $doctorId), ['is_active' => false])
        ->assertOk()
        ->assertJsonPath('data.is_active', false);

    $this->getJson(route('v1.master-data.doctors.index', ['is_active' => 'false', 'specialization_id' => $this->specInternal->id]))
        ->assertOk()
        ->assertJsonPath('meta.total', 1)
        ->assertJsonPath('data.0.id', $doctorId);

    // Arsip soft delete dokter & MPI eksklusifnya
    $this->deleteJson(route('v1.master-data.doctors.destroy', $doctorId))->assertNoContent();
    $this->getJson(route('v1.master-data.doctors.show', $doctorId))->assertNotFound();
    $this->getJson(route('v1.master-data.doctors.index'))->assertOk()->assertJsonCount(0, 'data');
    $this->assertDatabaseHas('ref_dokter', ['id' => $doctorId, 'status' => ActiveFlag::Inactive->value]);
    expect(DB::table('ref_dokter')->where('id', $doctorId)->value('deleted_at'))->not->toBe(DeletedMarker::ZERO);
    expect(DB::table('master_person_index')->where('id', $mpiId)->value('deleted_at'))->not->toBe(DeletedMarker::ZERO);
});

it('memvalidasi input, panjang kolom, latin1, enum, hierarki wilayah, dan menjaga relasi nonaktif lama saat edit', function () {
    Auth::signIn($this->staff, menus: [Doctor::MENU_LINK]);

    $this->postJson(route('v1.master-data.doctors.store'), [
        'person' => [
            'national_id' => 'abc',
            'name' => 'dr. Emoji 🩺',
            'gender' => 'X',
            'blood_type' => 'Unknown',
            'email' => 'bukan-email',
            'province_id' => '01',
            'regency_id' => '0201', // milik provinsi 02!
        ],
        'professional' => [
            'specialization_id' => 999999,
            'str_number' => str_repeat('1', 26),
        ],
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors([
            'person.national_id',
            'person.name',
            'person.gender',
            'person.blood_type',
            'person.email',
            'person.regency_id',
            'professional.specialization_id',
            'professional.str_number',
        ]);

    // Membuat dokter lalu menonaktifkan spesialisasi & kecamatannya -> edit nama tetap berhasil jika induknya tidak diubah
    $create = $this->postJson(route('v1.master-data.doctors.store'), [
        'person' => [
            'national_id' => '3320010101850011',
            'name' => 'dr. Lama',
            'gender' => 'P',
            'province_id' => '01',
            'regency_id' => '0101',
            'district_id' => '0101001',
            'village_id' => $this->villageA->id,
        ],
        'professional' => [
            'specialization_id' => $this->specChild->id,
        ],
    ])->assertCreated();

    $doctorId = $create->json('data.id');
    $this->specChild->update(['status' => ActiveFlag::Inactive]);
    District::query()->whereKey('0101001')->update(['status' => 0]);

    $this->putJson(route('v1.master-data.doctors.update', $doctorId), [
        'person' => [
            'national_id' => '3320010101850011',
            'name' => 'dr. Lama Diubah',
            'gender' => 'P',
            'province_id' => '01',
            'regency_id' => '0101',
            'district_id' => '0101001',
            'village_id' => $this->villageA->id,
        ],
        'professional' => [
            'specialization_id' => $this->specChild->id,
        ],
    ])->assertOk()->assertJsonPath('data.name', 'dr. Lama Diubah');

    // Tetapi mengganti ke kelurahan yang berada di bawah kecamatan berbeda tetap ditolak 422
    $this->putJson(route('v1.master-data.doctors.update', $doctorId), [
        'person' => [
            'national_id' => '3320010101850011',
            'name' => 'dr. Lama Diubah',
            'gender' => 'P',
            'province_id' => '01',
            'regency_id' => '0101',
            'district_id' => '0101001',
            'village_id' => $this->villageB->id,
        ],
        'professional' => [
            'specialization_id' => $this->specChild->id,
        ],
    ])->assertUnprocessable()->assertJsonValidationErrors(['person.village_id']);
});

it('menolak arsip dokter jika masih dipakai jadwal dokter atau kunjungan, dan menjaga query daftar konstan', function () {
    Auth::signIn($this->staff, menus: [Doctor::MENU_LINK]);

    for ($i = 1; $i <= 5; $i++) {
        $mpi = MasterPersonIndex::create([
            'no_ktp' => '332001010185010'.$i,
            'nama' => sprintf('dr. Urut %02d', $i),
            'gender' => 'L',
            'no_hp' => '08123',
            'jenis_person' => 'dokter',
            'status' => ActiveFlag::Active,
        ]);
        Doctor::create([
            'id_mpi' => $mpi->id,
            'id_spesialisasi' => $this->specChild->id,
            'no_str' => sprintf('STR-%02d', $i),
            'status' => ActiveFlag::Active,
        ]);
    }

    $countQueries = function (int $perPage): int {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->getJson(route('v1.master-data.doctors.index', ['per_page' => $perPage]))->assertOk();
        $count = count(DB::getQueryLog());
        DB::disableQueryLog();

        return $count;
    };

    expect($countQueries(2))->toBe($countQueries(10));

    $doctor = Doctor::query()->firstOrFail();

    if (! Schema::hasTable('trx_jadwal_dokter')) {
        Schema::create('trx_jadwal_dokter', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('id_dokter')->nullable();
            $table->enum('status', ['0', '1'])->default('1');
            $table->dateTime('deleted_at')->nullable();
        });
    }

    $scheduleId = DB::table('trx_jadwal_dokter')->insertGetId([
        'id_dokter' => $doctor->id,
        'hari_praktik' => 'Senin',
        'status' => '1',
    ]);

    $this->deleteJson(route('v1.master-data.doctors.destroy', $doctor))
        ->assertUnprocessable()
        ->assertJsonPath('message', 'Dokter masih memiliki jadwal, antrian, kunjungan, atau rekam medis terkait. Gunakan fitur nonaktifkan status.');

    DB::table('trx_jadwal_dokter')->where('id', $scheduleId)->update(['status' => '0']);

    $this->deleteJson(route('v1.master-data.doctors.destroy', $doctor))->assertNoContent();
});

it('membatasi hasil lookup spesialisasi, kelurahan, dan dokter per halaman serta mendukung pencarian dan ids', function () {
    Auth::signIn($this->staff, menus: [Doctor::MENU_LINK]);

    for ($i = 1; $i <= 101; $i++) {
        Specialization::create([
            'kode' => sprintf('SP-%03d', $i),
            'nama_spesialisasi' => sprintf('Spesialis %03d', $i),
            'status' => ActiveFlag::Active,
        ]);
        Village::create([
            'id_kecamatan' => '0101001',
            'nama' => sprintf('Desa Halaman %03d', $i),
            'kode_kelurahan' => sprintf('KH-%03d', $i),
            'status' => 1,
        ]);
    }

    $this->getJson(route('v1.lookups.specializations'))
        ->assertOk()
        ->assertJsonCount(100, 'data')
        ->assertJsonPath('meta.last_page', 2);
    $this->getJson(route('v1.lookups.specializations', ['page' => 2]))
        ->assertOk()
        ->assertJsonCount(3, 'data');

    $this->getJson(route('v1.lookups.villages', ['district_id' => '0101001']))
        ->assertOk()
        ->assertJsonCount(100, 'data')
        ->assertJsonPath('meta.last_page', 2);
    $this->getJson(route('v1.lookups.villages', ['district_id' => '0101001', 'page' => 2]))
        ->assertOk()
        ->assertJsonCount(2, 'data');

    $mpiActive = MasterPersonIndex::create(['nama' => 'dr. Aktif', 'no_hp' => '', 'jenis_person' => 'dokter']);
    $activeDoctor = Doctor::create(['id_mpi' => $mpiActive->id, 'id_spesialisasi' => $this->specChild->id, 'status' => ActiveFlag::Active]);

    $mpiInactive = MasterPersonIndex::create(['nama' => 'dr. Nonaktif', 'no_hp' => '', 'jenis_person' => 'dokter']);
    $inactiveDoctor = Doctor::create(['id_mpi' => $mpiInactive->id, 'id_spesialisasi' => $this->specInternal->id, 'status' => ActiveFlag::Inactive]);

    $this->getJson(route('v1.lookups.doctors', ['is_active' => 1]))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $activeDoctor->id);

    $this->getJson(route('v1.lookups.doctors', ['is_active' => 1, 'ids' => (string) $inactiveDoctor->id]))
        ->assertOk()
        ->assertJsonCount(2, 'data');
});

it('menolak duplikasi NIK dan SIP pada dokter aktif serta mengizinkan pemakaian ulang setelah arsip', function () {
    Auth::signIn($this->staff, menus: [Doctor::MENU_LINK]);

    $first = $this->postJson(route('v1.master-data.doctors.store'), [
        'person' => [
            'national_id' => '3320010101850099',
            'name' => 'dr. Pertama',
            'gender' => 'L',
        ],
        'professional' => [
            'specialization_id' => $this->specChild->id,
            'sip_number' => 'SIP/999/01',
        ],
    ])->assertCreated();

    $firstId = $first->json('data.id');

    $this->postJson(route('v1.master-data.doctors.store'), [
        'person' => [
            'national_id' => '3320010101850099',
            'name' => 'dr. Kedua',
            'gender' => 'P',
        ],
        'professional' => [
            'specialization_id' => $this->specInternal->id,
            'sip_number' => 'SIP/999/02',
        ],
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['person.national_id']);

    $this->postJson(route('v1.master-data.doctors.store'), [
        'person' => [
            'national_id' => '3320010101850098',
            'name' => 'dr. Ketiga',
            'gender' => 'P',
        ],
        'professional' => [
            'specialization_id' => $this->specInternal->id,
            'sip_number' => 'SIP/999/01',
        ],
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['professional.sip_number']);

    $this->patchJson(route('v1.master-data.doctors.update', $firstId), [
        'person' => [
            'national_id' => '3320010101850099',
            'name' => 'dr. Pertama Revisi',
        ],
        'professional' => [
            'sip_number' => 'SIP/999/01',
        ],
    ])->assertOk()->assertJsonPath('data.name', 'dr. Pertama Revisi');

    $this->deleteJson(route('v1.master-data.doctors.destroy', $firstId))->assertNoContent();

    $this->postJson(route('v1.master-data.doctors.store'), [
        'person' => [
            'national_id' => '3320010101850099',
            'name' => 'dr. Pengganti',
            'gender' => 'P',
        ],
        'professional' => [
            'specialization_id' => $this->specInternal->id,
            'sip_number' => 'SIP/999/01',
        ],
    ])->assertCreated();
});

it('menggagalkan unggah tanda tangan tanpa menghapus file lama saat penyimpanan mengembalikan false', function () {
    Storage::fake('public');
    Auth::signIn($this->staff, menus: [Doctor::MENU_LINK]);

    $pngBytes = (string) base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');

    $create = $this->post(route('v1.master-data.doctors.store'), [
        'person' => [
            'national_id' => '3320010101850077',
            'name' => 'dr. TTD Aman',
            'gender' => 'L',
        ],
        'professional' => [
            'specialization_id' => $this->specChild->id,
        ],
        'signature' => UploadedFile::fake()->createWithContent('ttd-awal.png', $pngBytes),
    ], ['Accept' => 'application/json'])->assertCreated();

    $doctorId = $create->json('data.id');
    $originalSignature = Doctor::query()->findOrFail($doctorId)->ttd;
    expect($originalSignature)->not->toBeNull();

    $diskMock = Mockery::mock();
    $diskMock->shouldReceive('putFile')->once()->andReturn(false);
    $diskMock->shouldReceive('delete')->never();
    Storage::shouldReceive('disk')->with('public')->andReturn($diskMock);

    $this->post(route('v1.master-data.doctors.update', $doctorId), [
        '_method' => 'PATCH',
        'signature' => UploadedFile::fake()->createWithContent('ttd-gagal.png', $pngBytes),
    ], ['Accept' => 'application/json'])->assertStatus(500);

    expect(Doctor::query()->findOrFail($doctorId)->ttd)->toBe($originalSignature);
});

it('menolak PATCH alamat parsial yang tidak konsisten dan input array wilayah tanpa 500', function () {
    Auth::signIn($this->staff, menus: [Doctor::MENU_LINK]);

    Regency::create([
        'id' => '0102',
        'id_provinsi' => '01',
        'nama' => 'Kota Semarang',
        'kode_kabupaten' => '3374',
        'status' => 1,
    ]);

    $create = $this->postJson(route('v1.master-data.doctors.store'), [
        'person' => [
            'national_id' => '3320010101850066',
            'name' => 'dr. Alamat Konsisten',
            'gender' => 'P',
            'province_id' => '01',
            'regency_id' => '0101',
            'district_id' => '0101001',
            'village_id' => $this->villageA->id,
        ],
        'professional' => [
            'specialization_id' => $this->specChild->id,
        ],
    ])->assertCreated();

    $doctorId = $create->json('data.id');

    $this->patchJson(route('v1.master-data.doctors.update', $doctorId), [
        'person' => [
            'regency_id' => '0102',
        ],
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['person.district_id']);

    $this->patchJson(route('v1.master-data.doctors.update', $doctorId), [
        'person' => [
            'regency_id' => '0102',
            'district_id' => null,
            'village_id' => null,
        ],
    ])
        ->assertOk()
        ->assertJsonPath('data.person.regency_id', '0102')
        ->assertJsonPath('data.person.district_id', null);

    $this->patchJson(route('v1.master-data.doctors.update', $doctorId), [
        'person' => [
            'province_id' => ['01'],
            'education_id' => ['1'],
        ],
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['person.province_id', 'person.education_id']);
});

it('menolak arsip dokter jika masih direferensikan di formulir_transfer_pasien', function () {
    Auth::signIn($this->staff, menus: [Doctor::MENU_LINK]);

    $mpi = MasterPersonIndex::create([
        'no_ktp' => '3320010101850055',
        'nama' => 'dr. Transfer',
        'gender' => 'L',
        'no_hp' => '081234',
        'jenis_person' => 'dokter',
        'status' => ActiveFlag::Active,
    ]);
    $doctor = Doctor::create([
        'id_mpi' => $mpi->id,
        'id_spesialisasi' => $this->specChild->id,
        'status' => ActiveFlag::Active,
    ]);

    if (! Schema::hasTable('formulir_transfer_pasien')) {
        Schema::create('formulir_transfer_pasien', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('id_dokter')->nullable();
        });
    }

    $transferId = DB::table('formulir_transfer_pasien')->insertGetId([
        'id_dokter' => $doctor->id,
    ]);

    $this->deleteJson(route('v1.master-data.doctors.destroy', $doctor))
        ->assertUnprocessable();

    DB::table('formulir_transfer_pasien')->where('id', $transferId)->delete();

    $this->deleteJson(route('v1.master-data.doctors.destroy', $doctor))
        ->assertNoContent();
});
