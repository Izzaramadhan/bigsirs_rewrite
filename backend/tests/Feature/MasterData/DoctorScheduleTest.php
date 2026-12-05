<?php

use App\Enums\ActiveFlag;
use App\Models\MasterData\District;
use App\Models\MasterData\Doctor;
use App\Models\MasterData\DoctorSchedule;
use App\Models\MasterData\MasterPersonIndex;
use App\Models\MasterData\Polyclinic;
use App\Models\MasterData\Specialization;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\Support\Auth;

beforeEach(function () {
    $this->staff = User::factory()->create();

    $spec = Specialization::create([
        'kode' => 'SP-PD',
        'nama_spesialisasi' => 'Penyakit Dalam',
        'title' => 'Sp.PD',
        'status' => ActiveFlag::Active,
    ]);

    $mpiA = MasterPersonIndex::create([
        'no_ktp' => '3320010101850001',
        'nama' => 'dr. Andi, Sp.PD',
        'gender' => 'L',
        'no_hp' => '08123456789',
        'jenis_person' => 'dokter',
        'status' => ActiveFlag::Active,
    ]);
    $this->doctorA = Doctor::create([
        'id_mpi' => $mpiA->id,
        'id_spesialisasi' => $spec->id,
        'status' => ActiveFlag::Active,
    ]);

    $mpiB = MasterPersonIndex::create([
        'no_ktp' => '3320010101850002',
        'nama' => 'dr. Budi, Sp.PD',
        'gender' => 'L',
        'no_hp' => '08123456780',
        'jenis_person' => 'dokter',
        'status' => ActiveFlag::Active,
    ]);
    $this->doctorB = Doctor::create([
        'id_mpi' => $mpiB->id,
        'id_spesialisasi' => $spec->id,
        'status' => ActiveFlag::Active,
    ]);

    $this->polyA = Polyclinic::factory()->create(['nama' => 'Poliklinik Penyakit Dalam', 'status' => ActiveFlag::Active]);
    $this->polyB = Polyclinic::factory()->create(['nama' => 'Poliklinik Eksekutif', 'status' => ActiveFlag::Active]);
});

it('mengatur izin CRUD Jadwal Dokter dan lookup Poliklinik serta Dokter bagi pemilik maupun pemakai', function () {
    $this->getJson(route('v1.master-data.doctor-schedules.index'))->assertUnauthorized();
    $this->getJson(route('v1.master-data.doctor-schedules.recap'))->assertUnauthorized();
    $this->postJson(route('v1.master-data.doctor-schedules.store'), [])->assertUnauthorized();
    $this->getJson(route('v1.lookups.polyclinics'))->assertUnauthorized();

    Auth::signIn(User::factory()->create(), menus: [District::MENU_LINK]);
    $this->getJson(route('v1.master-data.doctor-schedules.index'))->assertForbidden();
    $this->getJson(route('v1.master-data.doctor-schedules.recap'))->assertForbidden();
    $this->postJson(route('v1.master-data.doctor-schedules.store'), [])->assertForbidden();
    $this->getJson(route('v1.lookups.polyclinics'))->assertForbidden();

    $schedule = DoctorSchedule::create([
        'id_dokter' => $this->doctorA->id,
        'id_poliklinik' => $this->polyA->id,
        'index_hari' => 1,
        'hari_praktik' => 'Senin',
        'jam_mulai' => '08:00:00',
        'jam_selesai' => '12:00:00',
        'status' => ActiveFlag::Active,
        'libur' => 0,
        'kuota_online' => 20,
    ]);

    // Pemilik menu Jadwal Dokter bisa mengakses CRUD Jadwal Dokter serta lookup dokter & poliklinik, tapi ditolak CRUD Dokter/Poliklinik
    Auth::signIn(User::factory()->create(), menus: [DoctorSchedule::MENU_LINK]);
    $this->getJson(route('v1.master-data.doctor-schedules.index'))->assertOk()->assertJsonCount(1, 'data');
    $this->getJson(route('v1.master-data.doctor-schedules.recap'))->assertOk()->assertJsonCount(1, 'data');
    $this->getJson(route('v1.lookups.doctors'))->assertOk()->assertJsonCount(2, 'data');
    $this->getJson(route('v1.lookups.polyclinics'))->assertOk()->assertJsonCount(2, 'data');

    $this->getJson(route('v1.master-data.doctors.index'))->assertForbidden();
    $this->postJson(route('v1.master-data.doctors.store'), [])->assertForbidden();
    $this->getJson(route('v1.master-data.polyclinics.index'))->assertForbidden();
    $this->postJson(route('v1.master-data.polyclinics.store'), [])->assertForbidden();

    // Pemilik Poliklinik bisa membaca lookup poliklinik, tapi ditolak CRUD Jadwal Dokter
    Auth::signIn(User::factory()->create(), menus: [Polyclinic::MENU_LINK]);
    $this->getJson(route('v1.lookups.polyclinics'))->assertOk()->assertJsonCount(2, 'data');
    $this->getJson(route('v1.master-data.doctor-schedules.index'))->assertForbidden();
    $this->getJson(route('v1.master-data.doctor-schedules.show', $schedule))->assertForbidden();
    $this->deleteJson(route('v1.master-data.doctor-schedules.destroy', $schedule))->assertForbidden();

    // Pemilik Dokter bisa membaca lookup dokter, tapi ditolak CRUD Jadwal Dokter maupun lookup poliklinik
    Auth::signIn(User::factory()->create(), menus: [Doctor::MENU_LINK]);
    $this->getJson(route('v1.lookups.doctors'))->assertOk()->assertJsonCount(2, 'data');
    $this->getJson(route('v1.lookups.polyclinics'))->assertForbidden();
    $this->getJson(route('v1.master-data.doctor-schedules.index'))->assertForbidden();
});

it('menambah, membaca, mengubah, merekap, memfilter, mengarsipkan jadwal dokter dengan audit SIMRS', function () {
    Auth::signIn($this->staff, menus: [DoctorSchedule::MENU_LINK]);

    $first = $this->postJson(route('v1.master-data.doctor-schedules.store'), [
        'doctor_id' => $this->doctorA->id,
        'polyclinic_id' => $this->polyA->id,
        'day_of_week' => 1,
        'start_time' => '08:00',
        'end_time' => '12:00',
        'is_holiday' => false,
        'online_quota' => 25,
    ])
        ->assertCreated()
        ->assertJsonPath('data.doctor_id', $this->doctorA->id)
        ->assertJsonPath('data.doctor.name', 'dr. Andi, Sp.PD')
        ->assertJsonPath('data.doctor.specialization', 'Penyakit Dalam')
        ->assertJsonPath('data.polyclinic_id', $this->polyA->id)
        ->assertJsonPath('data.polyclinic.name', 'Poliklinik Penyakit Dalam')
        ->assertJsonPath('data.day_of_week', 1)
        ->assertJsonPath('data.day_name', 'Senin')
        ->assertJsonPath('data.start_time', '08:00')
        ->assertJsonPath('data.end_time', '12:00')
        ->assertJsonPath('data.is_holiday', false)
        ->assertJsonPath('data.online_quota', 25)
        ->json('data.id');

    $this->assertDatabaseHas('trx_jadwal_dokter', [
        'id' => $first,
        'id_dokter' => $this->doctorA->id,
        'id_poliklinik' => $this->polyA->id,
        'index_hari' => 1,
        'hari_praktik' => 'Senin',
        'jam_mulai' => '08:00:00',
        'jam_selesai' => '12:00:00',
        'kuota_online' => 25,
        'libur' => 0,
        'status' => ActiveFlag::Active->value,
        'id_user' => $this->staff->id,
    ]);

    // Sesi kedua pada hari yang sama yang berurutan tepat di jam selesai diperbolehkan
    $second = $this->postJson(route('v1.master-data.doctor-schedules.store'), [
        'doctor_id' => $this->doctorA->id,
        'polyclinic_id' => $this->polyB->id,
        'day_of_week' => 1,
        'start_time' => '12:00',
        'end_time' => '16:00',
        'is_holiday' => true,
        'online_quota' => null,
    ])->assertCreated()->json('data.id');

    $this->getJson(route('v1.master-data.doctor-schedules.recap'))
        ->assertOk()
        ->assertJsonCount(2, 'data');

    $this->getJson(route('v1.master-data.doctor-schedules.show', $first))
        ->assertOk()
        ->assertJsonPath('data.id', $first);

    $this->putJson(route('v1.master-data.doctor-schedules.update', $first), [
        'doctor_id' => $this->doctorA->id,
        'polyclinic_id' => $this->polyA->id,
        'day_of_week' => 2,
        'start_time' => '09:00',
        'end_time' => '13:00',
        'is_holiday' => true,
        'online_quota' => null,
    ])
        ->assertOk()
        ->assertJsonPath('data.day_of_week', 2)
        ->assertJsonPath('data.day_name', 'Selasa')
        ->assertJsonPath('data.start_time', '09:00')
        ->assertJsonPath('data.end_time', '13:00')
        ->assertJsonPath('data.is_holiday', true)
        ->assertJsonPath('data.online_quota', null);

    $this->patchJson(route('v1.master-data.doctor-schedules.update', $first), [
        'online_quota' => 30,
    ])
        ->assertOk()
        ->assertJsonPath('data.day_of_week', 2)
        ->assertJsonPath('data.online_quota', 30);

    // Filter dan pencarian
    $this->getJson(route('v1.master-data.doctor-schedules.index', [
        'polyclinic_id' => $this->polyA->id,
        'day_of_week' => 2,
        'is_holiday' => 'true',
        'search' => 'Andi',
    ]))
        ->assertOk()
        ->assertJsonPath('meta.total', 1)
        ->assertJsonPath('data.0.id', $first);

    // Arsip jadwal menyembunyikan dari daftar, recap, dan show serta membebaskan slot jam
    $this->deleteJson(route('v1.master-data.doctor-schedules.destroy', $first))->assertNoContent();
    $this->getJson(route('v1.master-data.doctor-schedules.show', $first))->assertNotFound();
    $this->getJson(route('v1.master-data.doctor-schedules.index'))->assertOk()->assertJsonPath('meta.total', 1);
    $this->getJson(route('v1.master-data.doctor-schedules.recap'))->assertOk()->assertJsonCount(1, 'data');
    $this->assertDatabaseHas('trx_jadwal_dokter', ['id' => $first, 'status' => ActiveFlag::Inactive->value]);

    // Slot yang baru diarsipkan dapat didaftarkan ulang
    $this->postJson(route('v1.master-data.doctor-schedules.store'), [
        'doctor_id' => $this->doctorA->id,
        'polyclinic_id' => $this->polyA->id,
        'day_of_week' => 2,
        'start_time' => '09:00',
        'end_time' => '13:00',
    ])->assertCreated();

    expect($second)->not->toBeNull();
});

it('memvalidasi bentrok jadwal, jam selesai, relasi nonaktif lama saat edit, dan query daftar konstan', function () {
    Auth::signIn($this->staff, menus: [DoctorSchedule::MENU_LINK]);

    $this->postJson(route('v1.master-data.doctor-schedules.store'), [
        'doctor_id' => $this->doctorA->id,
        'polyclinic_id' => $this->polyA->id,
        'day_of_week' => 8,
        'start_time' => '12:00',
        'end_time' => '08:00',
        'online_quota' => -1,
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['day_of_week', 'end_time', 'online_quota']);

    $existing = DoctorSchedule::create([
        'id_dokter' => $this->doctorA->id,
        'id_poliklinik' => $this->polyA->id,
        'index_hari' => 1,
        'hari_praktik' => 'Senin',
        'jam_mulai' => '08:00:00',
        'jam_selesai' => '12:00:00',
        'status' => ActiveFlag::Active,
    ]);

    // Jadwal bentrok untuk dokter yang sama pada hari yang sama ditolak 422
    $this->postJson(route('v1.master-data.doctor-schedules.store'), [
        'doctor_id' => $this->doctorA->id,
        'polyclinic_id' => $this->polyB->id,
        'day_of_week' => 1,
        'start_time' => '10:00',
        'end_time' => '14:00',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['start_time']);

    // Dokter berbeda pada hari & jam yang sama tetap diperbolehkan
    $this->postJson(route('v1.master-data.doctor-schedules.store'), [
        'doctor_id' => $this->doctorB->id,
        'polyclinic_id' => $this->polyA->id,
        'day_of_week' => 1,
        'start_time' => '10:00',
        'end_time' => '14:00',
    ])->assertCreated();

    // Nonaktifkan dokterA dan polyA lama -> edit jam pada jadwal yang ada tetap berhasil selama relasi tidak diganti
    $this->doctorA->update(['status' => ActiveFlag::Inactive]);
    $this->polyA->update(['status' => ActiveFlag::Inactive]);

    $this->putJson(route('v1.master-data.doctor-schedules.update', $existing), [
        'doctor_id' => $this->doctorA->id,
        'polyclinic_id' => $this->polyA->id,
        'day_of_week' => 1,
        'start_time' => '08:30',
        'end_time' => '11:30',
    ])->assertOk()->assertJsonPath('data.start_time', '08:30');

    // Mengganti ke dokter baru yang nonaktif ditolak 422
    $this->doctorB->update(['status' => ActiveFlag::Inactive]);
    $this->patchJson(route('v1.master-data.doctor-schedules.update', $existing), [
        'doctor_id' => $this->doctorB->id,
    ])->assertUnprocessable()->assertJsonValidationErrors(['doctor_id']);

    // Query daftar tetap konstan saat per_page berubah
    for ($d = 2; $d <= 6; $d++) {
        DoctorSchedule::create([
            'id_dokter' => $this->doctorB->id,
            'id_poliklinik' => $this->polyB->id,
            'index_hari' => $d,
            'hari_praktik' => DoctorSchedule::DAY_NAMES[$d],
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '12:00:00',
            'status' => ActiveFlag::Active,
        ]);
    }

    $countQueries = function (int $perPage): int {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->getJson(route('v1.master-data.doctor-schedules.index', ['per_page' => $perPage]))->assertOk();
        $count = count(DB::getQueryLog());
        DB::disableQueryLog();

        return $count;
    };

    expect($countQueries(2))->toBe($countQueries(10));
});

it('membatasi paginasi lookup poliklinik dan menyertakan ids nonaktif saat diminta', function () {
    Auth::signIn($this->staff, menus: [DoctorSchedule::MENU_LINK]);

    for ($i = 1; $i <= 101; $i++) {
        Polyclinic::factory()->create([
            'kode' => sprintf('PL-%03d', $i),
            'nama' => sprintf('Poli Halaman %03d', $i),
            'status' => ActiveFlag::Active,
        ]);
    }

    $inactivePoly = Polyclinic::factory()->create(['nama' => 'Poli Nonaktif', 'status' => ActiveFlag::Inactive]);

    $this->getJson(route('v1.lookups.polyclinics'))
        ->assertOk()
        ->assertJsonCount(100, 'data')
        ->assertJsonPath('meta.last_page', 2);

    $this->getJson(route('v1.lookups.polyclinics', ['page' => 2]))
        ->assertOk()
        ->assertJsonCount(3, 'data');

    $this->getJson(route('v1.lookups.polyclinics', ['search' => 'Poli Nonaktif']))
        ->assertOk()
        ->assertJsonCount(0, 'data');

    $this->getJson(route('v1.lookups.polyclinics', [
        'search' => 'Poli Nonaktif',
        'ids' => (string) $inactivePoly->id,
    ]))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $inactivePoly->id);
});

it('menyertakan jadwal lama dengan index_hari null saat memfilter berdasarkan day_of_week', function () {
    Auth::signIn($this->staff, menus: [DoctorSchedule::MENU_LINK]);

    $legacyId = DB::table('trx_jadwal_dokter')->insertGetId([
        'id_dokter' => $this->doctorA->id,
        'id_poliklinik' => $this->polyA->id,
        'hari_praktik' => 'Senin',
        'index_hari' => null,
        'jam_mulai' => '08:00:00',
        'jam_selesai' => '11:00:00',
        'status' => ActiveFlag::Active->value,
        'kuota_online' => 10,
        'libur' => 0,
    ]);

    $this->getJson(route('v1.master-data.doctor-schedules.index', ['day_of_week' => 1]))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $legacyId)
        ->assertJsonPath('data.0.day_of_week', 1);

    $this->getJson(route('v1.master-data.doctor-schedules.index', ['day_of_week' => 2]))
        ->assertOk()
        ->assertJsonCount(0, 'data');
});
