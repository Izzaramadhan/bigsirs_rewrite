<?php

use App\Enums\ActiveFlag;
use App\Enums\DeletedMarker;
use App\Models\MasterData\District;
use App\Models\MasterData\Doctor;
use App\Models\MasterData\Education;
use App\Models\MasterData\Employee;
use App\Models\MasterData\MasterPersonIndex;
use App\Models\MasterData\Occupation;
use App\Models\MasterData\Position;
use App\Models\MasterData\Province;
use App\Models\MasterData\Regency;
use App\Models\MasterData\Specialization;
use App\Models\MasterData\Village;
use App\Models\User;
use App\Support\Editor;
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
    Regency::create(['id' => '0102', 'id_provinsi' => '01', 'nama' => 'Kota Semarang', 'kode_kabupaten' => '3374', 'status' => 1]);
    Regency::create(['id' => '0201', 'id_provinsi' => '02', 'nama' => 'Kota Yogyakarta', 'kode_kabupaten' => '3471', 'status' => 1]);

    District::create(['id' => '0101001', 'id_kabupaten' => '0101', 'nama' => 'Kecamatan Kembar', 'kode_kecamatan' => '332001', 'status' => 1]);
    District::create(['id' => '0201001', 'id_kabupaten' => '0201', 'nama' => 'Kecamatan Kembar', 'kode_kecamatan' => '347101', 'status' => 1]);

    $this->villageA = Village::create(['id_kecamatan' => '0101001', 'nama' => 'Kelurahan Kembar', 'kode_kelurahan' => 'KEL-01', 'status' => 1]);
    $this->villageB = Village::create(['id_kecamatan' => '0201001', 'nama' => 'Kelurahan Kembar', 'kode_kelurahan' => 'KEL-02', 'status' => 1]);

    $this->education = Education::create(['pendidikan' => 'S1 Keperawatan', 'status' => ActiveFlag::Active]);
    $this->occupation = Occupation::create(['pekerjaan' => 'Tenaga Kesehatan', 'status' => ActiveFlag::Active]);

    Editor::actAs($this->staff->id, function (): void {
        $this->posNurse = Position::create(['kode' => 'JBT-PRW', 'jabatan' => 'Perawat', 'status' => ActiveFlag::Active]);
        $this->posAdmin = Position::create(['kode' => 'JBT-ADM', 'jabatan' => 'Administrasi', 'status' => ActiveFlag::Active]);
    });
});

it('mengatur izin CRUD Pegawai dan seluruh rangkaian lookup untuk pemilik maupun modul pemakai', function () {
    $this->getJson(route('v1.master-data.employees.index'))->assertUnauthorized();
    $this->postJson(route('v1.master-data.employees.store'), [])->assertUnauthorized();
    $this->getJson(route('v1.lookups.employees'))->assertUnauthorized();
    $this->getJson(route('v1.lookups.positions'))->assertUnauthorized();

    Auth::signIn(User::factory()->create(), menus: [District::MENU_LINK]);
    $this->getJson(route('v1.master-data.employees.index'))->assertForbidden();
    $this->postJson(route('v1.master-data.employees.store'), [])->assertForbidden();
    $this->getJson(route('v1.lookups.employees'))->assertForbidden();
    $this->getJson(route('v1.lookups.positions'))->assertForbidden();

    $mpi = MasterPersonIndex::create([
        'no_ktp' => '3320010101860001',
        'nama' => 'Siti Aminah, S.Kep',
        'gender' => 'P',
        'no_hp' => '08123456789',
        'jenis_person' => 'karyawan',
        'status' => ActiveFlag::Active,
    ]);
    Employee::create([
        'id_mpi' => $mpi->id,
        'nip' => 'NIP-001',
        'id_jabatan' => $this->posNurse->id,
        'status' => ActiveFlag::Active,
    ]);

    // Pemilik modul Pegawai bisa membaca seluruh rangkaian lookup alamat, pendidikan, pekerjaan, jabatan, & pegawai, tapi 403 pada CRUD master lain
    Auth::signIn(User::factory()->create(), menus: [Employee::MENU_LINK]);
    $this->getJson(route('v1.master-data.employees.index'))->assertOk()->assertJsonCount(1, 'data');
    $this->getJson(route('v1.lookups.employees'))->assertOk()->assertJsonCount(1, 'data');
    $this->getJson(route('v1.lookups.positions'))->assertOk()->assertJsonCount(2, 'data');
    $this->getJson(route('v1.lookups.provinces'))->assertOk()->assertJsonCount(2, 'data');
    $this->getJson(route('v1.lookups.regencies', ['province_id' => '01']))->assertOk()->assertJsonCount(2, 'data');
    $this->getJson(route('v1.lookups.districts', ['regency_id' => '0101']))->assertOk()->assertJsonCount(1, 'data');
    $this->getJson(route('v1.lookups.villages', ['district_id' => '0101001']))->assertOk()->assertJsonCount(1, 'data');
    $this->getJson(route('v1.lookups.educations'))->assertOk()->assertJsonCount(1, 'data');
    $this->getJson(route('v1.lookups.occupations'))->assertOk()->assertJsonCount(1, 'data');

    $this->postJson(route('v1.master-data.regencies.store'), [])->assertForbidden();
    $this->postJson(route('v1.master-data.districts.store'), [])->assertForbidden();
    $this->postJson(route('v1.master-data.villages.store'), [])->assertForbidden();
    $this->postJson(route('v1.master-data.educations.store'), [])->assertForbidden();
    $this->postJson(route('v1.master-data.occupations.store'), [])->assertForbidden();

    // Pemegang izin Jabatan boleh membaca /lookups/positions, tetapi 403 pada CRUD Pegawai & lookup pegawai
    Auth::signIn(User::factory()->create(), menus: [Position::MENU_LINK]);
    $this->getJson(route('v1.lookups.positions'))->assertOk()->assertJsonCount(2, 'data');
    $this->getJson(route('v1.master-data.employees.index'))->assertForbidden();
    $this->postJson(route('v1.master-data.employees.store'), [])->assertForbidden();
    $this->getJson(route('v1.lookups.employees'))->assertForbidden();

    // Pemegang izin Mapping Tindakan User (masterdata/tindakan_user/) boleh membaca /lookups/employees, tetapi 403 pada CRUD Pegawai & lookup jabatan
    Auth::signIn(User::factory()->create(), menus: ['masterdata/tindakan_user/']);
    $this->getJson(route('v1.lookups.employees'))->assertOk()->assertJsonCount(1, 'data');
    $this->getJson(route('v1.master-data.employees.index'))->assertForbidden();
    $this->postJson(route('v1.master-data.employees.store'), ['name' => 'Baru'])->assertForbidden();
    $this->getJson(route('v1.lookups.positions'))->assertForbidden();
});

it('menambah, membaca detail, memperbarui multipart atau parsial, unggah tanda tangan, toggle status, dan menjaga baris SIMRS lama', function () {
    Storage::fake('public');
    Auth::signIn($this->staff, menus: [Employee::MENU_LINK]);

    $pngBytes = (string) base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');

    $createResponse = $this->post(route('v1.master-data.employees.store'), [
        'national_id' => '3320010101860010',
        'code' => ' NIP-2026-01 ',
        'name' => ' Siti Aminah, S.Kep ',
        'birth_place' => ' Jepara ',
        'birth_date' => '1986-05-10',
        'gender' => 'P',
        'blood_type' => 'Unknown',
        'religion' => 'Buddha',
        'marital_status' => 'Kawin',
        'nationality' => 'WNI',
        'allergies' => ' Debu ',
        'address' => ' Jl. Kartini No. 1 ',
        'province_id' => '01',
        'regency_id' => '0101',
        'district_id' => '0101001',
        'village_id' => $this->villageA->id,
        'postal_code' => '59411',
        'phone' => '081234567890',
        'email' => 'siti@simrs.local',
        'education_id' => $this->education->id,
        'occupation_id' => $this->occupation->id,
        'position_id' => $this->posNurse->id,
        'signature' => UploadedFile::fake()->createWithContent('ttd-siti.png', $pngBytes),
    ], ['Accept' => 'application/json'])
        ->assertCreated()
        ->assertJsonPath('data.name', 'Siti Aminah, S.Kep')
        ->assertJsonPath('data.code', 'NIP-2026-01')
        ->assertJsonPath('data.blood_type', '-')
        ->assertJsonPath('data.religion', 'Budha')
        ->assertJsonPath('data.province_id', '01')
        ->assertJsonPath('data.regency_id', '0101')
        ->assertJsonPath('data.district_id', '0101001')
        ->assertJsonPath('data.village_id', $this->villageA->id)
        ->assertJsonPath('data.position.name', 'Perawat')
        ->assertJsonPath('data.has_signature', true)
        ->assertJsonPath('data.is_active', true);

    $employeeId = $createResponse->json('data.id');
    $mpiId = $createResponse->json('data.mpi_id');
    $storedTtd = DB::table('ref_pegawai')->where('id', $employeeId)->value('ttd');
    expect($storedTtd)->toBeString()->and(Storage::disk('public')->exists($storedTtd))->toBeTrue();

    $this->assertDatabaseHas('master_person_index', [
        'id' => $mpiId,
        'nama' => 'Siti Aminah, S.Kep',
        'gol_darah' => '-',
        'agama' => 'Budha',
        'jenis_person' => 'karyawan',
        'id_user' => $this->staff->id,
        'deleted_at' => DeletedMarker::ZERO,
    ]);

    $this->assertDatabaseHas('ref_pegawai', [
        'id' => $employeeId,
        'id_mpi' => $mpiId,
        'nip' => 'NIP-2026-01',
        'id_jabatan' => $this->posNurse->id,
        'status' => ActiveFlag::Active->value,
        'id_user' => $this->staff->id,
        'deleted_at' => DeletedMarker::ZERO,
    ]);

    $this->getJson(route('v1.master-data.employees.show', $employeeId))
        ->assertOk()
        ->assertJsonPath('data.district.name', 'Kecamatan Kembar')
        ->assertJsonPath('data.village.name', 'Kelurahan Kembar')
        ->assertJsonPath('data.education.name', 'S1 Keperawatan')
        ->assertJsonPath('data.occupation.name', 'Tenaga Kesehatan');

    // Update dengan multipart POST + _method=PUT, pindah wilayah ke DIY dan hapus tanda tangan
    $this->post(route('v1.master-data.employees.update', $employeeId), [
        '_method' => 'PUT',
        'national_id' => '3320010101860010',
        'code' => 'NIP-2026-02',
        'name' => 'Siti Aminah Revisi',
        'religion' => 'Khonghucu',
        'province_id' => '02',
        'regency_id' => '0201',
        'district_id' => '0201001',
        'village_id' => $this->villageB->id,
        'phone' => '',
        'position_id' => $this->posAdmin->id,
        'remove_signature' => '1',
    ], ['Accept' => 'application/json'])
        ->assertOk()
        ->assertJsonPath('data.name', 'Siti Aminah Revisi')
        ->assertJsonPath('data.code', 'NIP-2026-02')
        ->assertJsonPath('data.religion', 'Khong Hucu')
        ->assertJsonPath('data.province_id', '02')
        ->assertJsonPath('data.village_id', $this->villageB->id)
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
    $this->patchJson(route('v1.master-data.employees.update', $employeeId), [
        'postal_code' => '55111',
    ])->assertOk()
        ->assertJsonPath('data.name', 'Siti Aminah Revisi')
        ->assertJsonPath('data.code', 'NIP-2026-02')
        ->assertJsonPath('data.postal_code', '55111');

    // Toggle status ke nonaktif tetap memunculkan pegawai dalam daftar & reset deleted_at ke zero-date
    $this->patchJson(route('v1.master-data.employees.status', $employeeId), ['is_active' => false])
        ->assertOk()
        ->assertJsonPath('data.is_active', false);

    $this->getJson(route('v1.master-data.employees.index', ['is_active' => 'false']))
        ->assertOk()
        ->assertJsonCount(1, 'data');

    // Baris SIMRS lama yang status='1' tetapi deleted_at terisi CURRENT_TIMESTAMP tetap terlihat
    $legacyMpiId = DB::table('master_person_index')->insertGetId([
        'no_ktp' => '3320010101860099',
        'nama' => 'Pegawai Lama SIMRS',
        'no_hp' => '08111',
        'jenis_person' => 'karyawan',
        'status' => '1',
        'deleted_at' => DeletedMarker::ZERO,
    ]);
    $legacyEmpId = DB::table('ref_pegawai')->insertGetId([
        'id_mpi' => $legacyMpiId,
        'nip' => 'NIP-LAMA',
        'id_jabatan' => $this->posNurse->id,
        'status' => '1',
        'created_at' => '2021-01-01 08:00:00',
        'updated_at' => '2021-01-01 08:00:00',
        'deleted_at' => '2021-01-01 08:00:00',
        'id_user' => $this->staff->id,
    ]);

    $this->getJson(route('v1.master-data.employees.show', $legacyEmpId))
        ->assertOk()
        ->assertJsonPath('data.name', 'Pegawai Lama SIMRS');
});

it('menggagalkan unggah tanda tangan tanpa menghapus file lama saat penyimpanan mengembalikan false', function () {
    Storage::fake('public');
    Auth::signIn($this->staff, menus: [Employee::MENU_LINK]);

    $pngBytes = (string) base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');

    $create = $this->post(route('v1.master-data.employees.store'), [
        'name' => 'Pegawai TTD Aman',
        'signature' => UploadedFile::fake()->createWithContent('ttd-awal.png', $pngBytes),
    ], ['Accept' => 'application/json'])->assertCreated();

    $employeeId = $create->json('data.id');
    $originalSignature = Employee::query()->findOrFail($employeeId)->ttd;
    expect($originalSignature)->not->toBeNull();

    $diskMock = Mockery::mock();
    $diskMock->shouldReceive('putFile')->once()->andReturn(false);
    $diskMock->shouldReceive('delete')->never();
    Storage::shouldReceive('disk')->with('public')->andReturn($diskMock);

    $this->post(route('v1.master-data.employees.update', $employeeId), [
        '_method' => 'PATCH',
        'signature' => UploadedFile::fake()->createWithContent('ttd-gagal.png', $pngBytes),
    ], ['Accept' => 'application/json'])->assertStatus(500);

    expect(Employee::query()->findOrFail($employeeId)->ttd)->toBe($originalSignature);
});

it('memvalidasi batas kolom, charset, duplikasi NIK dan NIP, serta konsistensi wilayah bertingkat', function () {
    Auth::signIn($this->staff, menus: [Employee::MENU_LINK]);

    $this->postJson(route('v1.master-data.employees.store'), [
        'national_id' => 'abc',
        'code' => str_repeat('1', 31),
        'name' => 'Pegawai Emoji 🩺',
        'gender' => 'X',
        'email' => 'bukan-email',
        'province_id' => '01',
        'regency_id' => '0201',
        'position_id' => 999999,
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors([
            'national_id',
            'code',
            'name',
            'gender',
            'email',
            'regency_id',
            'position_id',
        ]);

    $first = $this->postJson(route('v1.master-data.employees.store'), [
        'national_id' => '3320010101860022',
        'code' => 'NIP-UNIK-01',
        'name' => 'Pegawai Pertama',
        'province_id' => '01',
        'regency_id' => '0101',
        'district_id' => '0101001',
        'village_id' => $this->villageA->id,
        'position_id' => $this->posNurse->id,
    ])->assertCreated();

    $firstId = $first->json('data.id');

    // Duplikasi NIK & NIP (case-insensitive) ditolak 422
    $this->postJson(route('v1.master-data.employees.store'), [
        'national_id' => '3320010101860022',
        'code' => 'nip-unik-01',
        'name' => 'Pegawai Duplikat',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['national_id', 'code']);

    // PATCH wilayah parsial tanpa menyesuaikan turunan ditolak 422
    $this->patchJson(route('v1.master-data.employees.update', $firstId), [
        'regency_id' => '0102',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['district_id']);

    // PATCH dengan mengosongkan turunan berhasil 200
    $this->patchJson(route('v1.master-data.employees.update', $firstId), [
        'regency_id' => '0102',
        'district_id' => null,
        'village_id' => null,
    ])
        ->assertOk()
        ->assertJsonPath('data.regency_id', '0102')
        ->assertJsonPath('data.district_id', null);

    // Input array pada lookup tidak memicu 500
    $this->patchJson(route('v1.master-data.employees.update', $firstId), [
        'province_id' => ['01'],
        'position_id' => ['1'],
        'education_id' => ['1'],
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['province_id', 'position_id', 'education_id']);

    // Setelah diarsipkan, NIK dan NIP boleh dipakai kembali
    $this->deleteJson(route('v1.master-data.employees.destroy', $firstId))->assertNoContent();

    $reused = $this->postJson(route('v1.master-data.employees.store'), [
        'national_id' => '3320010101860022',
        'code' => 'NIP-UNIK-01',
        'name' => 'Pegawai Pengganti',
        'position_id' => $this->posNurse->id,
    ])->assertCreated();

    // Jabatan nonaktif boleh tetap dipakai saat mengedit record lama jika jabatannya tidak diubah
    $this->posNurse->update(['status' => ActiveFlag::Inactive]);

    $this->patchJson(route('v1.master-data.employees.update', $reused->json('data.id')), [
        'name' => 'Pegawai Pengganti Revisi',
        'position_id' => $this->posNurse->id,
    ])->assertOk()->assertJsonPath('data.name', 'Pegawai Pengganti Revisi');
});

it('menolak arsip pegawai yang masih dipakai, menjaga jumlah query konstan, dan memelihara MPI bersama dokter', function () {
    Auth::signIn($this->staff, menus: [Employee::MENU_LINK]);

    for ($i = 1; $i <= 5; $i++) {
        $mpi = MasterPersonIndex::create([
            'no_ktp' => '332001010186010'.$i,
            'nama' => sprintf('Pegawai Urut %02d', $i),
            'no_hp' => '08123',
            'jenis_person' => 'karyawan',
            'status' => ActiveFlag::Active,
        ]);
        Employee::create([
            'id_mpi' => $mpi->id,
            'nip' => sprintf('NIP-%02d', $i),
            'id_jabatan' => $i % 2 === 0 ? $this->posAdmin->id : $this->posNurse->id,
            'status' => ActiveFlag::Active,
        ]);
    }

    $countQueries = function (int $perPage): int {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->getJson(route('v1.master-data.employees.index', ['per_page' => $perPage]))->assertOk();
        $count = count(DB::getQueryLog());
        DB::disableQueryLog();

        return $count;
    };

    expect($countQueries(2))->toBe($countQueries(10));

    $this->getJson(route('v1.master-data.employees.index', ['position_id' => $this->posAdmin->id]))
        ->assertOk()
        ->assertJsonCount(2, 'data');

    $employee = Employee::query()->firstOrFail();

    if (! Schema::hasTable('formulir_transfer_pasien')) {
        Schema::create('formulir_transfer_pasien', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('id_perawat_pengirim')->nullable();
            $table->integer('id_perawat_penerima')->nullable();
            $table->integer('id_petugas_pendamping')->nullable();
        });
    }

    $transferId = DB::table('formulir_transfer_pasien')->insertGetId([
        'id_perawat_pengirim' => $employee->id,
    ]);

    $this->deleteJson(route('v1.master-data.employees.destroy', $employee))
        ->assertUnprocessable();

    DB::table('formulir_transfer_pasien')->where('id', $transferId)->delete();

    $exclusiveMpiId = $employee->id_mpi;
    $this->deleteJson(route('v1.master-data.employees.destroy', $employee))->assertNoContent();
    expect(Employee::query()->find($employee->id))->toBeNull()
        ->and(MasterPersonIndex::query()->find($exclusiveMpiId))->toBeNull();

    // MPI yang juga dipakai oleh Dokter aktif tidak ikut terarsip saat pegawai diarsipkan
    $spec = Specialization::create(['kode' => 'SP-A', 'nama_spesialisasi' => 'Anak', 'status' => ActiveFlag::Active]);
    $sharedMpi = MasterPersonIndex::create([
        'no_ktp' => '3320010101860200',
        'nama' => 'dr. Pegawai Sekaligus Dokter',
        'no_hp' => '08123',
        'jenis_person' => 'dokter',
        'status' => ActiveFlag::Active,
    ]);
    Doctor::create(['id_mpi' => $sharedMpi->id, 'id_spesialisasi' => $spec->id, 'status' => ActiveFlag::Active]);
    $sharedEmp = Employee::create(['id_mpi' => $sharedMpi->id, 'nip' => 'NIP-SHARED', 'id_jabatan' => $this->posNurse->id, 'status' => ActiveFlag::Active]);

    $this->deleteJson(route('v1.master-data.employees.destroy', $sharedEmp))->assertNoContent();
    expect(MasterPersonIndex::query()->find($sharedMpi->id))->not->toBeNull();

    // Sebaliknya, arsip Dokter tidak boleh menghilangkan MPI bersama pegawai nonaktif yang belum diarsipkan
    $inactiveSharedMpi = MasterPersonIndex::create([
        'no_ktp' => '3320010101860201',
        'nama' => 'dr. Pegawai Nonaktif Bersama',
        'no_hp' => '08123',
        'jenis_person' => 'dokter',
        'status' => ActiveFlag::Active,
    ]);
    $sharedDoctor = Doctor::create(['id_mpi' => $inactiveSharedMpi->id, 'id_spesialisasi' => $spec->id, 'status' => ActiveFlag::Active]);
    $inactiveSharedEmp = Employee::create([
        'id_mpi' => $inactiveSharedMpi->id,
        'nip' => 'NIP-INACT-SH',
        'id_jabatan' => $this->posNurse->id,
        'status' => ActiveFlag::Inactive,
        'deleted_at' => DeletedMarker::ZERO,
    ]);

    Auth::signIn($this->staff, menus: [Doctor::MENU_LINK, Employee::MENU_LINK]);
    $this->deleteJson(route('v1.master-data.doctors.destroy', $sharedDoctor))->assertNoContent();
    expect(MasterPersonIndex::query()->find($inactiveSharedMpi->id))->not->toBeNull();
    $this->getJson(route('v1.master-data.employees.show', $inactiveSharedEmp))
        ->assertOk()
        ->assertJsonPath('data.name', 'dr. Pegawai Nonaktif Bersama');
});

it('tetap mempertahankan pegawai SIMRS lama ketika dinonaktifkan dan diaktifkan kembali lewat endpoint PATCH update', function () {
    Auth::signIn($this->staff, menus: [Employee::MENU_LINK]);

    $legacyMpiId = DB::table('master_person_index')->insertGetId([
        'no_ktp' => '3320010101860301',
        'nama' => 'Pegawai Lama Patch Status',
        'no_hp' => '08111',
        'jenis_person' => 'karyawan',
        'status' => '1',
        'deleted_at' => DeletedMarker::ZERO,
    ]);
    $legacyEmpId = DB::table('ref_pegawai')->insertGetId([
        'id_mpi' => $legacyMpiId,
        'nip' => 'NIP-PATCH-LAMA',
        'id_jabatan' => $this->posNurse->id,
        'status' => '1',
        'created_at' => '2021-01-01 08:00:00',
        'updated_at' => '2021-01-01 08:00:00',
        'deleted_at' => '2021-01-01 08:00:00',
        'id_user' => $this->staff->id,
    ]);

    $this->patchJson(route('v1.master-data.employees.update', $legacyEmpId), ['is_active' => false])
        ->assertOk()
        ->assertJsonPath('data.is_active', false);

    $this->getJson(route('v1.master-data.employees.show', $legacyEmpId))
        ->assertOk()
        ->assertJsonPath('data.name', 'Pegawai Lama Patch Status')
        ->assertJsonPath('data.is_active', false);

    $this->patchJson(route('v1.master-data.employees.update', $legacyEmpId), ['is_active' => true])
        ->assertOk()
        ->assertJsonPath('data.is_active', true);
});

it('membatasi hasil lookup jabatan dan pegawai per halaman serta menyertakan ids nonaktif saat diminta', function () {
    Auth::signIn($this->staff, menus: [Employee::MENU_LINK]);

    for ($i = 1; $i <= 101; $i++) {
        Position::create([
            'kode' => sprintf('POS-%03d', $i),
            'jabatan' => sprintf('Jabatan %03d', $i),
            'status' => ActiveFlag::Active,
        ]);
    }
    $inactivePos = Position::create(['kode' => 'POS-OFF', 'jabatan' => 'Jabatan Nonaktif', 'status' => ActiveFlag::Inactive]);

    $this->getJson(route('v1.lookups.positions'))
        ->assertOk()
        ->assertJsonCount(100, 'data')
        ->assertJsonPath('meta.last_page', 2);

    $this->getJson(route('v1.lookups.positions', ['page' => 2]))
        ->assertOk()
        ->assertJsonCount(3, 'data');

    $this->getJson(route('v1.lookups.positions', ['is_active' => 1, 'ids' => (string) $inactivePos->id]))
        ->assertOk()
        ->assertJsonPath('meta.total', 104);

    $mpiActive = MasterPersonIndex::create(['nama' => 'Pegawai Aktif', 'no_hp' => '', 'jenis_person' => 'karyawan']);
    $activeEmp = Employee::create(['id_mpi' => $mpiActive->id, 'nip' => 'NIP-ACT', 'id_jabatan' => $this->posNurse->id, 'status' => ActiveFlag::Active]);

    $mpiInactive = MasterPersonIndex::create(['nama' => 'Pegawai Nonaktif', 'no_hp' => '', 'jenis_person' => 'karyawan']);
    $inactiveEmp = Employee::create(['id_mpi' => $mpiInactive->id, 'nip' => 'NIP-OFF', 'id_jabatan' => $this->posAdmin->id, 'status' => ActiveFlag::Inactive]);

    $this->getJson(route('v1.lookups.employees', ['is_active' => 1]))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $activeEmp->id);

    $this->getJson(route('v1.lookups.employees', ['is_active' => 1, 'ids' => (string) $inactiveEmp->id]))
        ->assertOk()
        ->assertJsonCount(2, 'data');
});
