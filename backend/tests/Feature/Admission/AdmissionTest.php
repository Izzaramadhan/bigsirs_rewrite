<?php

use App\Enums\ActiveFlag;
use App\Enums\GuarantorType;
use App\Enums\PolyclinicServiceType;
use App\Models\Admission\Admission;
use App\Models\Admission\Queue;
use App\Models\Admission\Visit;
use App\Models\Billing\Billing;
use App\Models\Billing\BillingDetail;
use App\Models\Billing\BillingDetailDiscount;
use App\Models\Billing\BillingPayment;
use App\Models\Billing\BillingVisitState;
use App\Models\Examination\VitalSign;
use App\Models\MasterData\Doctor;
use App\Models\MasterData\DoctorSchedule;
use App\Models\MasterData\Guarantor;
use App\Models\MasterData\MasterPersonIndex;
use App\Models\MasterData\Polyclinic;
use App\Models\MasterData\ReferralSource;
use App\Models\MasterData\Specialization;
use App\Models\Registration\Patient;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\Support\Auth;

beforeEach(function () {
    $this->staff = User::factory()->create();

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
        'jenis_asuransi' => 'Asuransi Nonaktif',
        'pemerintah' => false,
        'type' => GuarantorType::Private,
        'id_inacbg' => '',
        'kode' => 'OFF',
        'status' => 0,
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
    $this->polyEmpty = Polyclinic::create([
        'kode' => 'POLI-KOSONG',
        'nama' => 'Poliklinik Tanpa Dokter',
        'jenis' => PolyclinicServiceType::RawatJalan,
        'tampil' => true,
        'status' => ActiveFlag::Active,
    ]);

    $spec = Specialization::create(['kode' => 'SP-UM', 'nama_spesialisasi' => 'Dokter Umum', 'title' => 'dr.', 'status' => ActiveFlag::Active]);

    $docPersonA = MasterPersonIndex::create([
        'nama' => 'dr. Ahmad Pratama',
        'gender' => 'L',
        'no_hp' => '081200000001',
        'jenis_person' => 'dokter',
        'status' => ActiveFlag::Active,
    ]);
    $this->doctorA = Doctor::create([
        'id_mpi' => $docPersonA->id,
        'id_spesialisasi' => $spec->id,
        'no_str' => 'STR-001',
        'sip' => 'SIP-001',
        'kode_dpjp' => 'DPJP01',
        'status' => ActiveFlag::Active,
    ]);

    $docPersonB = MasterPersonIndex::create([
        'nama' => 'dr. Sinta Dewi',
        'gender' => 'P',
        'no_hp' => '081200000002',
        'jenis_person' => 'dokter',
        'status' => ActiveFlag::Active,
    ]);
    $this->doctorB = Doctor::create([
        'id_mpi' => $docPersonB->id,
        'id_spesialisasi' => $spec->id,
        'no_str' => 'STR-002',
        'sip' => 'SIP-002',
        'kode_dpjp' => 'DPJP02',
        'status' => ActiveFlag::Active,
    ]);

    // 2026-12-14 is Monday (index_hari = 1), 2026-12-15 is Tuesday (index_hari = 2)
    DoctorSchedule::create([
        'id_dokter' => $this->doctorA->id,
        'id_poliklinik' => $this->polyUmum->id,
        'hari_praktik' => 'Senin',
        'index_hari' => 1,
        'jam_mulai' => '08:00:00',
        'jam_selesai' => '12:00:00',
        'libur' => false,
        'status' => ActiveFlag::Active,
    ]);
    DoctorSchedule::create([
        'id_dokter' => $this->doctorB->id,
        'id_poliklinik' => $this->polyGigi->id,
        'hari_praktik' => 'Selasa',
        'index_hari' => 2,
        'jam_mulai' => '09:00:00',
        'jam_selesai' => '14:00:00',
        'libur' => false,
        'status' => ActiveFlag::Active,
    ]);

    $this->refDs = ReferralSource::create(['kode' => 'DS', 'nama' => 'Datang Sendiri', 'status' => 1]);
    $this->refFktp = ReferralSource::create(['kode' => 'FKTP', 'nama' => 'FKT Primer', 'status' => 1, 'is_inacbg' => 1, 'kode_inacbg' => 'gp']);

    $patientPersonA = MasterPersonIndex::create([
        'no_ktp' => '3471011205860001',
        'nama' => 'Bambang Setyadi',
        'tgl_lahir' => '1986-05-12',
        'gender' => 'L',
        'alamat' => 'Jl. Malioboro No. 12',
        'no_hp' => '081227788991',
        'nama_keluarga_dekat' => 'Sri Wahyuni',
        'hubungan_keluarga_dekat' => 'Istri',
        'nohp_keluarga_dekat' => '081227788992',
        'alamat_keluarga_dekat' => 'Jl. Malioboro No. 12',
        'jenis_person' => 'pasien',
        'status' => ActiveFlag::Active,
    ]);
    $this->patientA = Patient::create([
        'id_mpi' => $patientPersonA->id,
        'no_rm' => '000001',
        'id_jenis_asuransi' => $this->bpjs->id,
        'no_bpjs' => '0001234567890',
        'status' => ActiveFlag::Active,
    ]);

    $patientPersonB = MasterPersonIndex::create([
        'no_ktp' => '3471011205860002',
        'nama' => 'Dewi Lestari',
        'tgl_lahir' => '1992-09-18',
        'gender' => 'P',
        'alamat' => 'Jl. Kaliurang Km 7',
        'no_hp' => '081390011223',
        'jenis_person' => 'pasien',
        'status' => ActiveFlag::Active,
    ]);
    $this->patientB = Patient::create([
        'id_mpi' => $patientPersonB->id,
        'no_rm' => '000002',
        'id_jenis_asuransi' => $this->umum->id,
        'no_bpjs' => '',
        'status' => ActiveFlag::Active,
    ]);
});

function admissionPayload(array $overrides = []): array
{
    return array_replace_recursive([
        'visit_type' => 'rawat-jalan',
        'case_type' => 'pemeriksaan kasus baru',
        'admission_date' => '2026-12-14',
        'admission_time' => '08:30:00',
        'notes' => 'Keluhan demam dan batuk',
        'kode_booking' => 'BK20261214001',
        'emergency_contact' => [
            'name' => 'Sri Wahyuni',
            'relationship' => 'Istri',
            'phone' => '081227788992',
            'address' => 'Jl. Malioboro No. 12',
        ],
    ], $overrides);
}

it('melindungi endpoint admisi dan membatasi izin lookup hanya untuk menu pemakai sah tanpa membuka CRUD master data', function () {
    $this->getJson(route('v1.admissions.index'))->assertUnauthorized();
    $this->postJson(route('v1.admissions.store'), [])->assertUnauthorized();
    $this->getJson(route('v1.lookups.referral-sources'))->assertUnauthorized();

    Auth::signIn($this->staff, menus: ['masterdata/poliklinik/']);
    $this->getJson(route('v1.admissions.index'))->assertForbidden();
    $this->getJson(route('v1.lookups.referral-sources'))->assertForbidden();

    Auth::signIn($this->staff, menus: [Admission::MENU_LINK]);
    $this->getJson(route('v1.admissions.index'))->assertOk();
    $this->getJson(route('v1.patients.search', ['q' => 'Bambang']))->assertOk();
    $this->getJson(route('v1.patients.show', ['patient' => $this->patientA->id]))->assertOk();
    $this->getJson(route('v1.lookups.polyclinics'))->assertOk();
    $this->getJson(route('v1.lookups.doctors', ['polyclinic_id' => $this->polyUmum->id, 'date' => '2026-12-14']))->assertOk();
    $this->getJson(route('v1.lookups.guarantors'))->assertOk();
    $this->getJson(route('v1.lookups.referral-sources'))->assertOk();

    // Izin admisi/ tidak memberi hak membuat pasien maupun CRUD master data
    $this->getJson(route('v1.patients.index'))->assertForbidden();
    $this->postJson(route('v1.patients.store'), [])->assertForbidden();
    $this->getJson(route('v1.master-data.polyclinics.index'))->assertForbidden();
    $this->postJson(route('v1.master-data.doctors.store'), [])->assertForbidden();
    $this->postJson(route('v1.master-data.guarantors.store'), [])->assertForbidden();
});

it('menyaring lookup dokter per poliklinik dan hari praktik serta membedakan kondisi A dan B', function () {
    Auth::signIn($this->staff, menus: [Admission::MENU_LINK]);

    // Kondisi A: poliklinik tanpa dokter terdaftar
    $this->getJson(route('v1.lookups.doctors', ['polyclinic_id' => $this->polyEmpty->id, 'date' => '2026-12-14']))
        ->assertOk()
        ->assertJsonCount(0, 'data')
        ->assertJsonPath('meta.has_assigned_doctors', false)
        ->assertJsonPath('meta.total_assigned_doctors', 0);

    // Kondisi B: ada dokter di poli umum (Senin), tetapi tanggal Selasa tidak ada praktik
    $this->getJson(route('v1.lookups.doctors', ['polyclinic_id' => $this->polyUmum->id, 'date' => '2026-12-15']))
        ->assertOk()
        ->assertJsonCount(0, 'data')
        ->assertJsonPath('meta.has_assigned_doctors', true)
        ->assertJsonPath('meta.available_on_schedule', 0);

    // Jadwal sesuai (Poli Umum pada Senin 2026-12-14)
    $this->getJson(route('v1.lookups.doctors', ['polyclinic_id' => $this->polyUmum->id, 'date' => '14-12-2026']))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $this->doctorA->id)
        ->assertJsonPath('meta.available_on_schedule', 1);
});

it('membuat trx_admisi, trx_visit, dan trx_antrian atomik, mengatur ruang lingkup nomor antrean, dan mencegah duplikasi saat retry', function () {
    Auth::signIn($this->staff, menus: [Admission::MENU_LINK]);

    $payload = admissionPayload([
        'patient_id' => $this->patientA->id,
        'polyclinic_id' => $this->polyUmum->id,
        'doctor_id' => $this->doctorA->id,
        'guarantor_id' => $this->bpjs->id,
        'insurance_number' => '0001234567890',
        'referral_source_id' => $this->refFktp->id,
        'referral_name' => 'Puskesmas Jetis',
        'idempotency_key' => 'idem-adm-001',
    ]);

    $first = $this->postJson(route('v1.admissions.store'), $payload)
        ->assertCreated()
        ->assertJsonPath('data.queue_number', '001')
        ->assertJsonPath('data.patient_id', $this->patientA->id)
        ->assertJsonPath('data.polyclinic_id', $this->polyUmum->id)
        ->assertJsonPath('data.doctor_id', $this->doctorA->id)
        ->assertJsonPath('data.referral_name', 'Puskesmas Jetis');

    $admId = (int) $first->json('data.id');
    $visitId = (int) $first->json('data.visit_id');
    expect($admId)->toBeGreaterThan(0)
        ->and($visitId)->toBeGreaterThan(0);

    // Retry dengan idempotency key dan payload sama mengembalikan admisi yang sama (200) tanpa menambah visit/antrian
    $this->postJson(route('v1.admissions.store'), $payload)
        ->assertOk()
        ->assertJsonPath('data.id', $admId)
        ->assertJsonPath('data.visit_id', $visitId)
        ->assertJsonPath('data.queue_number', '001');

    // Payload berbeda memakai kunci yang sama ditolak 422
    $this->postJson(route('v1.admissions.store'), array_replace($payload, ['notes' => 'Berbeda']))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['idempotency_key']);

    // Pasien kedua di poli & tanggal yang sama mendapat antrian 002 (guarantor UMUM membersihkan no_bpjs & DS membersihkan asal_rujukan)
    $second = $this->postJson(route('v1.admissions.store'), admissionPayload([
        'patient_id' => $this->patientB->id,
        'polyclinic_id' => $this->polyUmum->id,
        'doctor_id' => $this->doctorA->id,
        'guarantor_id' => $this->umum->id,
        'insurance_number' => '0009999999',
        'referral_source_id' => $this->refDs->id,
        'referral_name' => 'Seharusnya dibersihkan',
    ]))->assertCreated()
        ->assertJsonPath('data.queue_number', '002')
        ->assertJsonPath('data.insurance_number', null)
        ->assertJsonPath('data.referral_name', null);

    // Cek audit id_user tercatat di ketiga tabel
    $this->assertDatabaseHas('trx_admisi', ['id' => $admId, 'id_user' => $this->staff->id]);
    $this->assertDatabaseHas('trx_visit', ['id' => $visitId, 'id_admisi' => $admId, 'id_user' => $this->staff->id]);
    $this->assertDatabaseHas('trx_antrian', ['id_admisi' => $admId, 'id_visit' => $visitId, 'no_antrian' => '001', 'id_user' => $this->staff->id]);

    // Rollback atomik jika penulisan antrian gagal
    Queue::creating(static function (): void {
        throw new RuntimeException('Simulated queue failure');
    });

    $personC = MasterPersonIndex::create([
        'no_ktp' => '3471011205860099',
        'nama' => 'Rollback Test',
        'gender' => 'L',
        'no_hp' => '081200000099',
        'jenis_person' => 'pasien',
        'status' => ActiveFlag::Active,
    ]);
    $patientC = Patient::create([
        'id_mpi' => $personC->id,
        'no_rm' => '000099',
        'id_jenis_asuransi' => $this->umum->id,
        'status' => ActiveFlag::Active,
    ]);

    try {
        $this->withoutExceptionHandling()
            ->postJson(route('v1.admissions.store'), admissionPayload([
                'patient_id' => $patientC->id,
                'polyclinic_id' => $this->polyUmum->id,
                'doctor_id' => $this->doctorA->id,
                'guarantor_id' => $this->umum->id,
            ]));
        $this->fail('Seharusnya gagal membuat antrian');
    } catch (RuntimeException) {
        // expected
    } finally {
        Queue::flushEventListeners();
    }

    expect(Admission::query()->count())->toBe(2)
        ->and(Visit::query()->count())->toBe(2)
        ->and(Queue::query()->count())->toBe(2);

    // Endpoint preview next-queue mencerminkan nomor selanjutnya ('003')
    $this->getJson(route('v1.admissions.next-queue', ['polyclinic_id' => $this->polyUmum->id, 'date' => '2026-12-14']))
        ->assertOk()
        ->assertJsonPath('data.next_queue_number', '003');
});

it('mencegah kunjungan ganda aktif, tagihan belum lunas, dokter di luar jadwal, serta mengembalikan 404 untuk ID admisi tidak valid', function () {
    Auth::signIn($this->staff, menus: [Admission::MENU_LINK]);

    // Dokter bukan jadwal pada tanggal tsb ditolak 422
    $this->postJson(route('v1.admissions.store'), admissionPayload([
        'patient_id' => $this->patientA->id,
        'polyclinic_id' => $this->polyUmum->id,
        'doctor_id' => $this->doctorB->id,
        'guarantor_id' => $this->umum->id,
        'admission_date' => '2026-12-14',
    ]))->assertUnprocessable()->assertJsonValidationErrors(['doctor_id']);

    // Buat admisi pertama untuk patientA (belum ada tagihan / 0 trx_billing)
    $created = $this->postJson(route('v1.admissions.store'), admissionPayload([
        'patient_id' => $this->patientA->id,
        'polyclinic_id' => $this->polyUmum->id,
        'doctor_id' => $this->doctorA->id,
        'guarantor_id' => $this->umum->id,
    ]))->assertCreated();

    $visit1Id = (int) $created->json('data.visit_id');

    // Dengan 0 tagihan, patientA tidak dianggap menunggak dan dapat mendaftar ke poli lain pada hari yang sama
    $this->getJson(route('v1.patients.show', ['patient' => $this->patientA->id]))
        ->assertOk()
        ->assertJsonPath('data.has_unpaid_bills', false);

    DoctorSchedule::create([
        'id_dokter' => $this->doctorB->id,
        'id_poliklinik' => $this->polyGigi->id,
        'hari_praktik' => 'Senin',
        'index_hari' => 1,
        'jam_mulai' => '08:00:00',
        'jam_selesai' => '12:00:00',
        'libur' => false,
        'status' => ActiveFlag::Active,
    ]);

    $this->postJson(route('v1.admissions.store'), admissionPayload([
        'patient_id' => $this->patientA->id,
        'polyclinic_id' => $this->polyGigi->id,
        'doctor_id' => $this->doctorB->id,
        'guarantor_id' => $this->umum->id,
        'admission_date' => '2026-12-14',
        'admission_time' => '09:30:00',
    ]))->assertCreated();

    // Kunjungan ganda pada poli & tanggal yang sama tetap ditolak 422
    $this->postJson(route('v1.admissions.store'), admissionPayload([
        'patient_id' => $this->patientA->id,
        'polyclinic_id' => $this->polyUmum->id,
        'doctor_id' => $this->doctorA->id,
        'guarantor_id' => $this->umum->id,
    ]))->assertUnprocessable()->assertJsonValidationErrors(['polyclinic_id']);

    // Begitu kunjungan pertama memiliki tagihan aktif belum lunas -> has_unpaid_bills = true & admisi baru hari berikut ditolak 422
    $unpaidBill = Billing::create([
        'id_admisi' => (int) $created->json('data.id'),
        'id_visit' => $visit1Id,
        'no_invoice' => 'INV-UNPAID-01',
        'status_lunas' => 'belum bayar',
        'status' => '1',
        'created_at' => now('Asia/Jakarta'),
    ]);
    BillingDetail::create([
        'id_billing' => $unpaidBill->id,
        'id_visit' => $visit1Id,
        'jenis' => 'TDK',
        'kode' => 'TDK-01',
        'nama' => 'Konsultasi Dokter',
        'harga' => 50000,
        'jumlah_item' => 1,
        'total' => 50000,
        'diskon' => 0,
        'sub_total' => 50000,
        'status_lunas' => 'belum bayar',
        'status' => 1,
        'created_at' => now('Asia/Jakarta'),
    ]);

    $this->getJson(route('v1.patients.show', ['patient' => $this->patientA->id]))
        ->assertOk()
        ->assertJsonPath('data.has_unpaid_bills', true);

    $this->postJson(route('v1.admissions.store'), admissionPayload([
        'patient_id' => $this->patientA->id,
        'polyclinic_id' => $this->polyGigi->id,
        'doctor_id' => $this->doctorB->id,
        'guarantor_id' => $this->umum->id,
        'admission_date' => '2026-12-15',
        'admission_time' => '09:30:00',
    ]))->assertUnprocessable()->assertJsonValidationErrors(['patient_id']);

    // Setelah tagihan pertama dilunasi, pendaftaran berikutnya diperbolehkan
    $unpaidBill->update(['status_lunas' => 'sudah bayar']);
    DB::table('trx_visit')
        ->where('id', $visit1Id)
        ->update(['cek_lunas_visit' => 'sudah bayar']);

    $this->postJson(route('v1.admissions.store'), admissionPayload([
        'patient_id' => $this->patientA->id,
        'polyclinic_id' => $this->polyGigi->id,
        'doctor_id' => $this->doctorB->id,
        'guarantor_id' => $this->umum->id,
        'admission_date' => '2026-12-15',
        'admission_time' => '09:30:00',
    ]))->assertCreated();

    // Detail dengan ID salah harus 404 (tidak fallback ke data lain)
    $this->getJson(route('v1.admissions.show', ['admission' => 999999]))->assertNotFound();
});

it('membuka riwayat admisi tanpa mengaktifkan kembali pasien yang diarsipkan', function () {
    Auth::signIn($this->staff, menus: [Admission::MENU_LINK]);
    $id = $this->postJson(route('v1.admissions.store'), admissionPayload([
        'patient_id' => $this->patientA->id,
        'polyclinic_id' => $this->polyUmum->id,
        'doctor_id' => $this->doctorA->id,
        'guarantor_id' => $this->umum->id,
        'admission_date' => '2026-12-14',
    ]))->assertCreated()->json('data.id');

    $this->patientA->delete();
    $this->getJson(route('v1.admissions.show', ['admission' => $id]))
        ->assertOk()->assertJsonPath('data.patient_id', $this->patientA->id);
    expect(Patient::find($this->patientA->id))->toBeNull();
});

it('memperbarui admisi dan visit yang sama tanpa membuat kunjungan baru serta menerapkan kunci pelayanan dan pembatalan', function () {
    Auth::signIn($this->staff, menus: [Admission::MENU_LINK]);

    $created = $this->postJson(route('v1.admissions.store'), admissionPayload([
        'patient_id' => $this->patientA->id,
        'polyclinic_id' => $this->polyUmum->id,
        'doctor_id' => $this->doctorA->id,
        'guarantor_id' => $this->umum->id,
        'admission_date' => '2026-12-14',
    ]))->assertCreated();

    $admId = (int) $created->json('data.id');
    $visitId = (int) $created->json('data.visit_id');

    // Admisi di luar jam praktik dokter ditolak 422 (jadwal dokter A: 08:00-12:00)
    $this->postJson(route('v1.admissions.store'), admissionPayload([
        'patient_id' => $this->patientB->id,
        'polyclinic_id' => $this->polyUmum->id,
        'doctor_id' => $this->doctorA->id,
        'guarantor_id' => $this->umum->id,
        'admission_date' => '2026-12-14',
        'admission_time' => '18:30:00',
    ]))->assertUnprocessable()->assertJsonValidationErrors(['doctor_id']);

    // Pindah poliklinik tanpa alasan (BR-12) ditolak 422
    $this->putJson(route('v1.admissions.update', ['admission' => $admId]), admissionPayload([
        'visit_id' => $visitId,
        'polyclinic_id' => $this->polyGigi->id,
        'doctor_id' => $this->doctorB->id,
        'guarantor_id' => $this->bpjs->id,
        'insurance_number' => '0009998887771',
        'admission_date' => '2026-12-15',
        'admission_time' => '09:30:00',
    ]))->assertUnprocessable()->assertJsonValidationErrors(['reason']);

    // Edit ke Poli Gigi + Dokter B pada Selasa 2026-12-15 memperbarui visit yang sama dan memberi antrian baru di poli tujuan
    $updated = $this->putJson(route('v1.admissions.update', ['admission' => $admId]), admissionPayload([
        'visit_id' => $visitId,
        'polyclinic_id' => $this->polyGigi->id,
        'doctor_id' => $this->doctorB->id,
        'guarantor_id' => $this->bpjs->id,
        'insurance_number' => '0009998887771',
        'referral_source_id' => $this->refFktp->id,
        'referral_name' => 'Klinik Harapan',
        'admission_date' => '2026-12-15',
        'admission_time' => '09:30:00',
        'reason' => 'Pasien dialihkan ke poli gigi sesuai keluhan',
        'notes' => 'Diubah ke poli gigi',
    ]))->assertOk()
        ->assertJsonPath('data.id', $admId)
        ->assertJsonPath('data.visit_id', $visitId)
        ->assertJsonPath('data.polyclinic_id', $this->polyGigi->id)
        ->assertJsonPath('data.doctor_id', $this->doctorB->id)
        ->assertJsonPath('data.queue_number', '001');

    expect(Visit::query()->where('id_admisi', $admId)->count())->toBe(1)
        ->and($updated->json('data.visit_id'))->toBe($visitId);
    $this->assertDatabaseHas('trx_admisi_audit_logs', [
        'id_admisi' => $admId,
        'action' => 'clinic_transfer',
        'reason' => 'Pasien dialihkan ke poli gigi sesuai keluhan',
    ]);

    // Simulasi visit sudah masuk pelayanan ('Proses') -> ganti poliklinik ditolak 422
    DB::table('trx_visit')->where('id', $visitId)->update(['status_dilayani' => 'Proses']);

    $this->putJson(route('v1.admissions.update', ['admission' => $admId]), admissionPayload([
        'visit_id' => $visitId,
        'polyclinic_id' => $this->polyUmum->id,
        'doctor_id' => $this->doctorA->id,
        'guarantor_id' => $this->bpjs->id,
        'admission_date' => '2026-12-14',
        'reason' => 'Pindah balik',
    ]))->assertUnprocessable()->assertJsonValidationErrors(['polyclinic_id']);

    // Kunjungan yang sudah selesai/terkunci mengunci penjamin dan waktu admisi
    DB::table('trx_visit')->where('id', $visitId)->update([
        'status_dilayani' => 'Ya',
        'waktu_selesai_periksa' => '2026-12-15 11:00:00',
    ]);
    $this->putJson(route('v1.admissions.update', ['admission' => $admId]), admissionPayload([
        'visit_id' => $visitId,
        'polyclinic_id' => $this->polyGigi->id,
        'doctor_id' => $this->doctorB->id,
        'guarantor_id' => $this->umum->id,
        'admission_date' => '2026-12-15',
        'admission_time' => '09:30:00',
    ]))->assertUnprocessable()->assertJsonValidationErrors(['guarantor_id']);

    $this->putJson(route('v1.admissions.update', ['admission' => $admId]), admissionPayload([
        'visit_id' => $visitId,
        'polyclinic_id' => $this->polyGigi->id,
        'doctor_id' => $this->doctorB->id,
        'guarantor_id' => $this->bpjs->id,
        'insurance_number' => '0009998887771',
        'admission_date' => '2026-12-16',
        'admission_time' => '10:00:00',
    ]))->assertUnprocessable()->assertJsonValidationErrors(['admission_datetime']);

    // Pembatalan juga ditolak saat visit sudah Proses/Ya
    $this->postJson(route('v1.admissions.cancel', ['admission' => $admId]), ['reason' => 'Batal'])
        ->assertUnprocessable();

    // Kembalikan status ke 'Tidak' lalu uji pembatalan tanpa alasan (422) vs dengan alasan (204)
    DB::table('trx_visit')->where('id', $visitId)->update([
        'status_dilayani' => 'Tidak',
        'waktu_selesai_periksa' => null,
    ]);
    $this->deleteJson(route('v1.admissions.destroy', ['admission' => $admId]), ['reason' => ''])
        ->assertUnprocessable()->assertJsonValidationErrors(['reason']);

    $this->deleteJson(route('v1.admissions.destroy', ['admission' => $admId]), ['reason' => 'Pasien batal datang'])
        ->assertNoContent();

    $this->getJson(route('v1.admissions.show', ['admission' => $admId]))->assertNotFound();
    $this->assertDatabaseHas('trx_admisi', ['id' => $admId, 'status' => '0', 'alasan_aps' => 'Pasien batal datang']);
    $this->assertDatabaseHas('trx_admisi_audit_logs', [
        'id_admisi' => $admId,
        'action' => 'cancel',
        'reason' => 'Pasien batal datang',
    ]);
    $this->assertDatabaseHas('trx_visit', ['id' => $visitId, 'status' => 0]);

    // Setelah dibatalkan, pasien dapat didaftarkan ulang tanpa terblokir kunjungan/tagihan lama
    $recreated = $this->postJson(route('v1.admissions.store'), admissionPayload([
        'patient_id' => $this->patientA->id,
        'polyclinic_id' => $this->polyGigi->id,
        'doctor_id' => $this->doctorB->id,
        'guarantor_id' => $this->umum->id,
        'admission_date' => '2026-12-15',
        'admission_time' => '09:30:00',
    ]))->assertCreated();

    // Antrian tidak mendaur ulang nomor antrian yang pernah dibatalkan pada tanggal & poli sama ('002')
    $recreated->assertJsonPath('data.queue_number', '002');
});

it('mengunci perubahan penjamin dan waktu admisi bersama ketika ada kunjungan lain dalam admisi yang sama sudah terkunci', function () {
    Auth::signIn($this->staff, menus: [Admission::MENU_LINK]);

    $created = $this->postJson(route('v1.admissions.store'), admissionPayload([
        'patient_id' => $this->patientB->id,
        'polyclinic_id' => $this->polyUmum->id,
        'doctor_id' => $this->doctorA->id,
        'guarantor_id' => $this->umum->id,
        'admission_date' => '2026-12-14',
        'admission_time' => '08:30:00',
    ]))->assertCreated();

    $admId = (int) $created->json('data.id');
    $lockedVisitId = (int) $created->json('data.visit_id');

    DB::table('trx_visit')->where('id', $lockedVisitId)->update([
        'status_dilayani' => 'Ya',
        'waktu_selesai_periksa' => '2026-12-14 10:00:00',
    ]);

    // Tambah kunjungan kedua yang masih terbuka (status_dilayani = 'Tidak') di admisi yang sama
    $openVisit = Visit::create([
        'id_admisi' => $admId,
        'id_poliklinik' => $this->polyGigi->id,
        'id_dokter' => $this->doctorB->id,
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
        'created_at' => '2026-12-14 08:35:00',
    ]);

    // Mengedit kunjungan terbuka tidak boleh mengubah penjamin bersama atau menggeser waktu admisi melewati waktu selesai kunjungan terkunci
    $this->putJson(route('v1.admissions.update', ['admission' => $admId]), admissionPayload([
        'visit_id' => $openVisit->id,
        'polyclinic_id' => $this->polyGigi->id,
        'doctor_id' => $this->doctorB->id,
        'guarantor_id' => $this->bpjs->id,
        'insurance_number' => '0001234567890',
        'admission_date' => '2026-12-14',
        'admission_time' => '08:30:00',
    ]))->assertUnprocessable()->assertJsonValidationErrors(['guarantor_id']);

    $this->putJson(route('v1.admissions.update', ['admission' => $admId]), admissionPayload([
        'visit_id' => $openVisit->id,
        'polyclinic_id' => $this->polyGigi->id,
        'doctor_id' => $this->doctorB->id,
        'guarantor_id' => $this->umum->id,
        'admission_date' => '2026-12-14',
        'admission_time' => '11:00:00',
    ]))->assertUnprocessable()->assertJsonValidationErrors(['admission_datetime']);

    expect(Admission::findOrFail($admId)->id_jenis_asuransi)->toBe($this->umum->id)
        ->and(Admission::findOrFail($admId)->waktu_admisi?->format('Y-m-d H:i:s'))->toBe('2026-12-14 08:30:00');
});

it('mensinkronkan tanggal dan penjamin ke seluruh antrean kunjungan terbuka saat admisi memiliki dua kunjungan', function () {
    DoctorSchedule::create([
        'id_dokter' => $this->doctorB->id,
        'id_poliklinik' => $this->polyGigi->id,
        'hari_praktik' => 'Senin',
        'index_hari' => 1,
        'jam_mulai' => '08:00:00',
        'jam_selesai' => '12:00:00',
        'libur' => false,
        'status' => ActiveFlag::Active,
    ]);

    Auth::signIn($this->staff, menus: [Admission::MENU_LINK]);

    // Kunjungan pertama pada 14 Desember (Senin, jadwal Dokter A 08:00-12:00)
    $created = $this->postJson(route('v1.admissions.store'), admissionPayload([
        'patient_id' => $this->patientB->id,
        'polyclinic_id' => $this->polyUmum->id,
        'doctor_id' => $this->doctorA->id,
        'guarantor_id' => $this->umum->id,
        'admission_date' => '2026-12-14',
        'admission_time' => '08:30:00',
    ]))->assertCreated();

    $admId = (int) $created->json('data.id');
    $firstVisitId = (int) $created->json('data.visit_id');

    // Tambah kunjungan kedua terbuka pada admisi sama beserta antrean aktifnya
    $secondVisit = Visit::create([
        'id_admisi' => $admId,
        'id_poliklinik' => $this->polyGigi->id,
        'id_dokter' => $this->doctorB->id,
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
        'created_at' => '2026-12-14 08:40:00',
    ]);
    $secondQueue = Queue::create([
        'id_poliklinik' => $this->polyGigi->id,
        'no_rm' => $this->patientB->no_rm,
        'id_dokter' => $this->doctorB->id,
        'no_antrian' => '001',
        'tanggal' => '2026-12-14',
        'id_admisi' => $admId,
        'id_visit' => $secondVisit->id,
        'dilayani' => '0',
        'status_panggil' => '0',
        'status' => ActiveFlag::Active,
        'is_jkn' => 0,
        'id_pasien' => $this->patientB->id,
        'jenis_asuransi' => 'umum',
        'jenis_antrian' => 'Onsite',
        'no_bpjs' => '',
        'created_at' => '2026-12-14 08:40:00',
    ]);

    // Ubah header admisi dari 14 -> 21 Desember (Senin) dan Umum -> BPJS melalui kunjungan pertama
    $this->putJson(route('v1.admissions.update', ['admission' => $admId]), admissionPayload([
        'visit_id' => $firstVisitId,
        'polyclinic_id' => $this->polyUmum->id,
        'doctor_id' => $this->doctorA->id,
        'guarantor_id' => $this->bpjs->id,
        'insurance_number' => '0005556667778',
        'admission_date' => '2026-12-21',
        'admission_time' => '09:00:00',
    ]))->assertOk();

    $firstQueue = Queue::query()->where('id_visit', $firstVisitId)->firstOrFail();
    $secondQueueFresh = $secondQueue->fresh();

    expect($firstQueue->tanggal->format('Y-m-d'))->toBe('2026-12-21')
        ->and($firstQueue->jenis_asuransi)->toBe('bpjs')
        ->and((int) $firstQueue->is_jkn)->toBe(1)
        ->and($secondQueueFresh->tanggal->format('Y-m-d'))->toBe('2026-12-21')
        ->and($secondQueueFresh->jenis_asuransi)->toBe('bpjs')
        ->and((int) $secondQueueFresh->is_jkn)->toBe(1)
        ->and($secondQueueFresh->no_bpjs)->toBe('0005556667778');
});

it('menolak perubahan tanggal admisi jika dokter kunjungan lain tidak memiliki jadwal pada tanggal tujuan', function () {
    // Tambahkan jadwal Selasa untuk doctorA agar doctorA (Selasa+Senin) dan doctorB (Selasa saja) valid pada 2026-12-15
    DoctorSchedule::create([
        'id_dokter' => $this->doctorA->id,
        'id_poliklinik' => $this->polyUmum->id,
        'hari_praktik' => 'Selasa',
        'index_hari' => 2,
        'jam_mulai' => '09:00:00',
        'jam_selesai' => '14:00:00',
        'libur' => false,
        'status' => ActiveFlag::Active,
    ]);

    Auth::signIn($this->staff, menus: [Admission::MENU_LINK]);

    // Buat admisi hari Selasa 2026-12-15 untuk kunjungan pertama (doctorA)
    $created = $this->postJson(route('v1.admissions.store'), admissionPayload([
        'patient_id' => $this->patientB->id,
        'polyclinic_id' => $this->polyUmum->id,
        'doctor_id' => $this->doctorA->id,
        'guarantor_id' => $this->umum->id,
        'admission_date' => '2026-12-15',
        'admission_time' => '09:30:00',
    ]))->assertCreated();

    $admId = (int) $created->json('data.id');
    $firstVisitId = (int) $created->json('data.visit_id');

    $secondVisit = Visit::create([
        'id_admisi' => $admId,
        'id_poliklinik' => $this->polyGigi->id,
        'id_dokter' => $this->doctorB->id,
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
        'created_at' => '2026-12-15 09:35:00',
    ]);
    $secondQueue = Queue::create([
        'id_poliklinik' => $this->polyGigi->id,
        'no_rm' => $this->patientB->no_rm,
        'id_dokter' => $this->doctorB->id,
        'no_antrian' => '001',
        'tanggal' => '2026-12-15',
        'id_admisi' => $admId,
        'id_visit' => $secondVisit->id,
        'dilayani' => '0',
        'status_panggil' => '0',
        'status' => ActiveFlag::Active,
        'is_jkn' => 0,
        'id_pasien' => $this->patientB->id,
        'jenis_asuransi' => 'umum',
        'jenis_antrian' => 'Onsite',
        'no_bpjs' => '',
        'created_at' => '2026-12-15 09:35:00',
    ]);

    // Pindah admisi dari Selasa -> Senin (2026-12-14): doctorA praktik Senin, tetapi doctorB tidak praktik Senin -> harus ditolak 422
    $this->putJson(route('v1.admissions.update', ['admission' => $admId]), admissionPayload([
        'visit_id' => $firstVisitId,
        'polyclinic_id' => $this->polyUmum->id,
        'doctor_id' => $this->doctorA->id,
        'guarantor_id' => $this->umum->id,
        'admission_date' => '2026-12-14',
        'admission_time' => '09:30:00',
    ]))->assertUnprocessable()
        ->assertJsonValidationErrors(['admission_datetime']);

    expect(Admission::findOrFail($admId)->waktu_admisi?->format('Y-m-d'))->toBe('2026-12-15')
        ->and($secondQueue->fresh()->tanggal->format('Y-m-d'))->toBe('2026-12-15');
});

it('mengecualikan tagihan dibatalkan dan klaim penjamin terverifikasi dari blokir admisi serta menolak pembatalan jika ada data klinis', function () {
    Auth::signIn($this->staff, menus: [Admission::MENU_LINK]);

    // 1. Admisi dengan TTV aktif tidak boleh bisa dibatalkan (mencegah orphan clinical data)
    $admClinical = $this->postJson(route('v1.admissions.store'), admissionPayload([
        'patient_id' => $this->patientA->id,
        'polyclinic_id' => $this->polyUmum->id,
        'doctor_id' => $this->doctorA->id,
        'guarantor_id' => $this->umum->id,
        'admission_date' => '2026-12-14',
        'admission_time' => '08:30:00',
    ]))->assertCreated();

    $admClinicalId = (int) $admClinical->json('data.id');
    $visitClinicalId = (int) $admClinical->json('data.visit_id');

    VitalSign::create([
        'id_visit' => $visitClinicalId,
        'sistole' => 120,
        'diastole' => 80,
        'status' => 1,
        'created_at' => '2026-12-14 08:35:00',
    ]);

    $this->postJson(route('v1.admissions.cancel', ['admission' => $admClinicalId]), [
        'reason' => 'Uji pembatalan saat TTV aktif',
    ])->assertUnprocessable();

    $this->assertDatabaseHas('trx_admisi', ['id' => $admClinicalId, 'status' => '1']);

    // 2. Jika kunjungan memiliki tagihan dengan klaim BPJS verified -> pasien TIDAK diblokir dari admisi baru
    BillingVisitState::create([
        'id_visit' => $visitClinicalId,
        'bill_status' => BillingVisitState::STATUS_CONFIRMED,
        'guarantor_claim_status' => BillingVisitState::CLAIM_VERIFIED,
        'version' => 1,
        'created_at' => now('Asia/Jakarta'),
        'updated_at' => now('Asia/Jakarta'),
    ]);

    $this->getJson(route('v1.patients.show', ['patient' => $this->patientA->id]))
        ->assertOk()
        ->assertJsonPath('data.has_unpaid_bills', false);

    $admBpjsNext = $this->postJson(route('v1.admissions.store'), admissionPayload([
        'patient_id' => $this->patientA->id,
        'polyclinic_id' => $this->polyGigi->id,
        'doctor_id' => $this->doctorB->id,
        'guarantor_id' => $this->bpjs->id,
        'insurance_number' => '0001234567890',
        'admission_date' => '2026-12-15',
        'admission_time' => '09:30:00',
    ]))->assertCreated();

    // 3. Jika tagihan kunjungan kedua berstatus cancelled (meski cek_lunas_visit masih 'belum bayar') -> TIDAK memblokir admisi baru
    BillingVisitState::create([
        'id_visit' => (int) $admBpjsNext->json('data.visit_id'),
        'bill_status' => BillingVisitState::STATUS_CANCELLED,
        'guarantor_claim_status' => BillingVisitState::CLAIM_NOT_REQUIRED,
        'version' => 1,
        'created_at' => now('Asia/Jakarta'),
        'updated_at' => now('Asia/Jakarta'),
    ]);

    DoctorSchedule::create([
        'id_dokter' => $this->doctorA->id,
        'id_poliklinik' => $this->polyUmum->id,
        'hari_praktik' => 'Rabu',
        'index_hari' => 3,
        'jam_mulai' => '08:00:00',
        'jam_selesai' => '12:00:00',
        'libur' => false,
        'status' => ActiveFlag::Active,
    ]);

    $this->postJson(route('v1.admissions.store'), admissionPayload([
        'patient_id' => $this->patientA->id,
        'polyclinic_id' => $this->polyUmum->id,
        'doctor_id' => $this->doctorA->id,
        'guarantor_id' => $this->umum->id,
        'admission_date' => '2026-12-16',
        'admission_time' => '09:00:00',
    ]))->assertCreated();

    // 4. Header tagihan lama aktif yang hanya tertaut via id_admisi (id_visit NULL) wajib memblokir pembatalan admisi (P0-07)
    $admLegacyBill = $this->postJson(route('v1.admissions.store'), admissionPayload([
        'patient_id' => $this->patientB->id,
        'polyclinic_id' => $this->polyUmum->id,
        'doctor_id' => $this->doctorA->id,
        'guarantor_id' => $this->umum->id,
        'admission_date' => '2026-12-16',
        'admission_time' => '09:00:00',
    ]))->assertCreated();

    $admLegacyBillId = (int) $admLegacyBill->json('data.id');
    $legacyAdmBill = Billing::create([
        'id_admisi' => $admLegacyBillId,
        'id_visit' => null,
        'no_invoice' => 'INV-LGC-ONLY-ADM',
        'status_lunas' => 'belum bayar',
        'status' => '1',
        'created_at' => now('Asia/Jakarta'),
    ]);
    BillingDetail::create([
        'id_billing' => $legacyAdmBill->id,
        'id_visit' => null,
        'jenis' => 'TDK',
        'kode' => 'TDK-LGC',
        'nama' => 'Konsultasi Legacy',
        'harga' => 100000,
        'jumlah_item' => 1,
        'total' => 100000,
        'diskon' => 0,
        'sub_total' => 100000,
        'status_lunas' => 'belum bayar',
        'status' => 1,
        'created_at' => now('Asia/Jakarta'),
    ]);

    $this->postJson(route('v1.admissions.cancel', ['admission' => $admLegacyBillId]), [
        'reason' => 'Uji batal admisi dengan tagihan id_admisi saja',
    ])->assertUnprocessable();

    $this->assertDatabaseHas('trx_admisi', ['id' => $admLegacyBillId, 'status' => '1']);

    // 5. Tagihan aktif dengan klaim penjamin masih pending (status_lunas = 'menunggu bayar') tetap memblokir admisi baru
    $visitLegacyBill = Visit::query()->where('id_admisi', $admLegacyBillId)->firstOrFail();
    Billing::where('id_admisi', $admLegacyBillId)->update([
        'id_visit' => $visitLegacyBill->id,
        'status_lunas' => 'menunggu bayar',
    ]);
    BillingVisitState::create([
        'id_visit' => $visitLegacyBill->id,
        'bill_status' => BillingVisitState::STATUS_CONFIRMED,
        'guarantor_claim_status' => BillingVisitState::CLAIM_PENDING,
        'version' => 1,
        'created_at' => now('Asia/Jakarta'),
        'updated_at' => now('Asia/Jakarta'),
    ]);

    DoctorSchedule::create([
        'id_dokter' => $this->doctorB->id,
        'id_poliklinik' => $this->polyGigi->id,
        'hari_praktik' => 'Rabu',
        'index_hari' => 3,
        'jam_mulai' => '08:00:00',
        'jam_selesai' => '12:00:00',
        'libur' => false,
        'status' => ActiveFlag::Active,
    ]);

    $this->getJson(route('v1.patients.show', ['patient' => $this->patientB->id]))
        ->assertOk()
        ->assertJsonPath('data.has_unpaid_bills', true);

    $this->postJson(route('v1.admissions.store'), admissionPayload([
        'patient_id' => $this->patientB->id,
        'polyclinic_id' => $this->polyGigi->id,
        'doctor_id' => $this->doctorB->id,
        'guarantor_id' => $this->bpjs->id,
        'insurance_number' => '0009998887776',
        'admission_date' => '2026-12-16',
        'admission_time' => '10:00:00',
    ]))->assertUnprocessable();

    // Setelah klaim berubah ke verified barulah admisi baru diperbolehkan
    BillingVisitState::where('id_visit', $visitLegacyBill->id)->update([
        'guarantor_claim_status' => BillingVisitState::CLAIM_VERIFIED,
    ]);

    $this->getJson(route('v1.patients.show', ['patient' => $this->patientB->id]))
        ->assertOk()
        ->assertJsonPath('data.has_unpaid_bills', false);

    $emptyVisitAdm = $this->postJson(route('v1.admissions.store'), admissionPayload([
        'patient_id' => $this->patientB->id,
        'polyclinic_id' => $this->polyGigi->id,
        'doctor_id' => $this->doctorB->id,
        'guarantor_id' => $this->bpjs->id,
        'insurance_number' => '0009998887776',
        'admission_date' => '2026-12-16',
        'admission_time' => '10:00:00',
    ]))->assertCreated();

    // 6. Tagihan kosong hasil pembentukan ulang (0 item, total Rp0) dan tagihan diskon 100% (Rp0) TIDAK memblokir admisi baru
    $emptyVisitId = (int) $emptyVisitAdm->json('data.visit_id');
    $emptyBill = Billing::create([
        'id_admisi' => (int) $emptyVisitAdm->json('data.id'),
        'id_visit' => $emptyVisitId,
        'no_invoice' => 'INV-EMPTY-REOPEN',
        'status_lunas' => 'belum bayar',
        'status' => '1',
        'bayar' => 0,
        'diskon' => 0,
        'created_at' => now('Asia/Jakarta'),
    ]);
    BillingVisitState::create([
        'id_visit' => $emptyVisitId,
        'id_billing' => $emptyBill->id,
        'bill_status' => BillingVisitState::STATUS_OPEN,
        'guarantor_claim_status' => BillingVisitState::CLAIM_NOT_REQUIRED,
        'version' => 1,
        'created_at' => now('Asia/Jakarta'),
        'updated_at' => now('Asia/Jakarta'),
    ]);

    DoctorSchedule::create([
        'id_dokter' => $this->doctorA->id,
        'id_poliklinik' => $this->polyUmum->id,
        'hari_praktik' => 'Kamis',
        'index_hari' => 4,
        'jam_mulai' => '08:00:00',
        'jam_selesai' => '12:00:00',
        'libur' => false,
        'status' => ActiveFlag::Active,
    ]);

    $this->getJson(route('v1.patients.show', ['patient' => $this->patientB->id]))
        ->assertOk()
        ->assertJsonPath('data.has_unpaid_bills', false);

    // 7. Tagihan dengan diskon historis 100% pada trx_billing_detail_diskon (meski trx_billing.diskon = 0) TIDAK memblokir admisi baru
    BillingDetail::create([
        'id_billing' => $emptyBill->id,
        'id_visit' => $emptyVisitId,
        'jenis' => 'TDK',
        'kode' => 'TDK-DISC-100',
        'nama' => 'Tindakan Diskon Penuh Historis',
        'harga' => 100000,
        'jumlah_item' => 1,
        'total' => 100000,
        'diskon' => 0,
        'sub_total' => 100000,
        'status_lunas' => 'belum bayar',
        'status' => 1,
        'created_at' => now('Asia/Jakarta'),
    ]);
    BillingDetailDiscount::create([
        'id_billing' => $emptyBill->id,
        'diskon_total' => 100000,
        'harga_total' => 100000,
        'total_bayar' => 0,
        'sisa_bayar' => 0,
        'status' => '1',
        'checklist_ke' => 1,
        'no_invoice' => 'INV-EMPTY-REOPEN',
        'created_at' => now('Asia/Jakarta'),
    ]);

    $this->getJson(route('v1.patients.show', ['patient' => $this->patientB->id]))
        ->assertOk()
        ->assertJsonPath('data.has_unpaid_bills', false);

    // 8. Multi-header dengan diskon 100% ditempatkan pada header utama (status open, sisa Rp0) TIDAK memblokir admisi
    $mhSecondHeader = Billing::create([
        'id_admisi' => (int) $emptyVisitAdm->json('data.id'),
        'id_visit' => $emptyVisitId,
        'no_invoice' => 'INV-MH-DISC-ZERO',
        'status_lunas' => 'belum bayar',
        'diskon' => 150000,
        'status' => '1',
        'created_at' => now('Asia/Jakarta'),
    ]);
    BillingDetail::create([
        'id_billing' => $mhSecondHeader->id,
        'id_visit' => $emptyVisitId,
        'jenis' => 'TDK',
        'kode' => 'TDK-DISC-50',
        'nama' => 'Tindakan Tambahan Multi Header',
        'harga' => 50000,
        'jumlah_item' => 1,
        'total' => 50000,
        'diskon' => 0,
        'sub_total' => 50000,
        'status_lunas' => 'belum bayar',
        'status' => 1,
        'created_at' => now('Asia/Jakarta'),
    ]);
    BillingDetailDiscount::where('id_billing', $emptyBill->id)->update(['status' => '0', 'deleted_at' => now('Asia/Jakarta')]);

    $this->getJson(route('v1.patients.show', ['patient' => $this->patientB->id]))
        ->assertOk()
        ->assertJsonPath('data.has_unpaid_bills', false);

    $latestAdm = $this->postJson(route('v1.admissions.store'), admissionPayload([
        'patient_id' => $this->patientB->id,
        'polyclinic_id' => $this->polyUmum->id,
        'doctor_id' => $this->doctorA->id,
        'guarantor_id' => $this->umum->id,
        'admission_date' => '2026-12-17',
        'admission_time' => '09:00:00',
    ]))->assertCreated();

    // 9. Detail dengan sub_total lama tidak sesuai (30.000) sementara harga*qty=100.000 dan bayar=40.000 tetap memblokir admisi (sisa Rp60.000)
    $latestVisitId = (int) $latestAdm->json('data.visit_id');
    $staleBill = Billing::create([
        'id_admisi' => (int) $latestAdm->json('data.id'),
        'id_visit' => $latestVisitId,
        'no_invoice' => 'INV-STALE-SUBTOTAL',
        'status_lunas' => 'kurang bayar',
        'bayar' => 40000,
        'total_bayar' => 40000,
        'kembali' => 0,
        'diskon' => 0,
        'status' => '1',
        'created_at' => now('Asia/Jakarta'),
    ]);
    $staleDetail = BillingDetail::create([
        'id_billing' => $staleBill->id,
        'id_visit' => $latestVisitId,
        'jenis' => 'TDK',
        'kode' => 'TDK-STALE',
        'nama' => 'Tindakan Subtotal Usang',
        'harga' => 100000,
        'jumlah_item' => 1,
        'total' => 100000,
        'diskon' => 0,
        'sub_total' => 30000,
        'status_lunas' => 'kurang bayar',
        'status' => 1,
        'created_at' => now('Asia/Jakarta'),
    ]);

    DoctorSchedule::create([
        'id_dokter' => $this->doctorA->id,
        'id_poliklinik' => $this->polyUmum->id,
        'hari_praktik' => 'Jumat',
        'index_hari' => 5,
        'jam_mulai' => '08:00:00',
        'jam_selesai' => '12:00:00',
        'libur' => false,
        'status' => ActiveFlag::Active,
    ]);

    $this->getJson(route('v1.patients.show', ['patient' => $this->patientB->id]))
        ->assertOk()
        ->assertJsonPath('data.has_unpaid_bills', true);

    $this->postJson(route('v1.admissions.store'), admissionPayload([
        'patient_id' => $this->patientB->id,
        'polyclinic_id' => $this->polyUmum->id,
        'doctor_id' => $this->doctorA->id,
        'guarantor_id' => $this->umum->id,
        'admission_date' => '2026-12-18',
        'admission_time' => '09:00:00',
    ]))->assertUnprocessable();

    // 10. Rincian historis tanpa header (id_billing = null, terhubung via id_visit) sebesar Rp60.000 tetap dihitung sebagai tunggakan
    $staleDetail->update(['harga' => 40000, 'total' => 40000, 'sub_total' => 40000]);
    BillingDetail::create([
        'id_billing' => null,
        'id_visit' => $latestVisitId,
        'jenis' => 'TDK',
        'kode' => 'TDK-ORPHAN-60K',
        'nama' => 'Tindakan Historis Tanpa Header',
        'harga' => 60000,
        'jumlah_item' => 1,
        'total' => 60000,
        'diskon' => 0,
        'sub_total' => 60000,
        'status_lunas' => 'belum bayar',
        'status' => 1,
        'created_at' => now('Asia/Jakarta'),
    ]);

    $this->getJson(route('v1.patients.show', ['patient' => $this->patientB->id]))
        ->assertOk()
        ->assertJsonPath('data.has_unpaid_bills', true);

    $this->postJson(route('v1.admissions.store'), admissionPayload([
        'patient_id' => $this->patientB->id,
        'polyclinic_id' => $this->polyUmum->id,
        'doctor_id' => $this->doctorA->id,
        'guarantor_id' => $this->umum->id,
        'admission_date' => '2026-12-18',
        'admission_time' => '09:00:00',
    ]))->assertUnprocessable();

    // 11. Kunjungan dengan 0 header trx_billing sama sekali dan hanya rincian historis orphan (id_billing = null) tetap memblokir admisi
    BillingDetail::where('id_visit', $latestVisitId)->update(['status' => 0]);
    $staleBill->update(['status' => '0']);

    $orphanOnlyAdm = Admission::create([
        'id_pasien' => $this->patientB->id,
        'id_jenis_asuransi' => $this->umum->id,
        'waktu_admisi' => '2026-12-17 10:00:00',
        'cara_masuk' => 'poliklinik',
        'status' => ActiveFlag::Active,
        'created_at' => now('Asia/Jakarta'),
    ]);
    $orphanOnlyVisit = Visit::create([
        'id_admisi' => $orphanOnlyAdm->id,
        'id_poliklinik' => $this->polyUmum->id,
        'id_dokter' => $this->doctorA->id,
        'order_visum' => 'tidak',
        'rujukan_internal' => '',
        'id_poliklinik_previous' => 0,
        'id_perawat' => 0,
        'id_user_triase' => 0,
        'id_dpjp_residen' => 0,
        'status_dilayani' => 'Ya',
        'cek_farmasi' => 'Tidak',
        'cek_lunas_visit' => 'belum bayar',
        'status' => 1,
        'created_at' => now('Asia/Jakarta'),
    ]);
    $orphanOnlyDetail = BillingDetail::create([
        'id_billing' => null,
        'id_visit' => $orphanOnlyVisit->id,
        'jenis' => 'TDK',
        'kode' => 'TDK-ZERO-HDR-ORPHAN',
        'nama' => 'Tindakan Orphan Tanpa Header',
        'harga' => 60000,
        'jumlah_item' => 1,
        'total' => 60000,
        'diskon' => 0,
        'sub_total' => 60000,
        'status_lunas' => 'belum bayar',
        'status' => 1,
        'created_at' => now('Asia/Jakarta'),
    ]);

    $this->getJson(route('v1.patients.show', ['patient' => $this->patientB->id]))
        ->assertOk()
        ->assertJsonPath('data.has_unpaid_bills', true);

    $this->postJson(route('v1.admissions.store'), admissionPayload([
        'patient_id' => $this->patientB->id,
        'polyclinic_id' => $this->polyUmum->id,
        'doctor_id' => $this->doctorA->id,
        'guarantor_id' => $this->umum->id,
        'admission_date' => '2026-12-18',
        'admission_time' => '09:00:00',
    ]))->assertUnprocessable();

    // 12. Buku kasir (billing_payments) mencatat Rp40.000 meski kolom bayar header terisi Rp100.000 -> tetap memblokir admisi (sisa Rp60.000)
    $orphanOnlyDetail->update(['status' => 0]);
    $mismatchedHeader = Billing::create([
        'id_admisi' => $orphanOnlyAdm->id,
        'id_visit' => $orphanOnlyVisit->id,
        'no_invoice' => 'INV-LEDGER-40K-HDR-100K',
        'status_lunas' => 'kurang bayar',
        'bayar' => 100000,
        'total_bayar' => 100000,
        'kembali' => 0,
        'diskon' => 0,
        'status' => '1',
        'created_at' => now('Asia/Jakarta'),
    ]);
    BillingDetail::create([
        'id_billing' => $mismatchedHeader->id,
        'id_visit' => $orphanOnlyVisit->id,
        'jenis' => 'TDK',
        'kode' => 'TDK-LEDGER-100K',
        'nama' => 'Tindakan Buku Kasir Rp40rb',
        'harga' => 100000,
        'jumlah_item' => 1,
        'total' => 100000,
        'diskon' => 0,
        'sub_total' => 100000,
        'status_lunas' => 'kurang bayar',
        'status' => 1,
        'created_at' => now('Asia/Jakarta'),
    ]);
    BillingPayment::create([
        'id_visit' => $orphanOnlyVisit->id,
        'id_billing' => $mismatchedHeader->id,
        'payment_number' => 'PAY-MISMATCH-40K',
        'receipt_number' => 'KWT-MISMATCH-40K',
        'payment_method' => 'Tunai',
        'payment_method_code' => 1,
        'bill_total_snapshot' => 100000,
        'remaining_before' => 100000,
        'amount' => 40000,
        'tendered_amount' => 40000,
        'change_amount' => 0,
        'remaining_after' => 60000,
        'payment_date' => now('Asia/Jakarta'),
        'status' => BillingPayment::STATUS_POSTED,
        'id_user' => $this->staff->id,
        'cashier_name' => 'Kasir Test',
        'created_at' => now('Asia/Jakarta'),
        'updated_at' => now('Asia/Jakarta'),
    ]);

    $this->getJson(route('v1.patients.show', ['patient' => $this->patientB->id]))
        ->assertOk()
        ->assertJsonPath('data.has_unpaid_bills', true);

    $this->postJson(route('v1.admissions.store'), admissionPayload([
        'patient_id' => $this->patientB->id,
        'polyclinic_id' => $this->polyUmum->id,
        'doctor_id' => $this->doctorA->id,
        'guarantor_id' => $this->umum->id,
        'admission_date' => '2026-12-18',
        'admission_time' => '09:00:00',
    ]))->assertUnprocessable();

    // 13. Seluruh pembayaran pada buku kasir dibalik (reversed), walau total_bayar header masih menyimpan nominal lama Rp100.000 -> tetap memblokir admisi
    BillingPayment::query()->where('id_billing', $mismatchedHeader->id)->update([
        'status' => BillingPayment::STATUS_REVERSED,
        'reversed_at' => now('Asia/Jakarta'),
        'reversed_by' => $this->staff->id,
        'reversal_reason' => 'Seluruh pembayaran dibalikkan',
    ]);
    $mismatchedHeader->update([
        'bayar' => 0,
        'total_bayar' => 100000,
        'kembali' => 0,
        'status_lunas' => 'belum bayar',
    ]);

    $this->getJson(route('v1.patients.show', ['patient' => $this->patientB->id]))
        ->assertOk()
        ->assertJsonPath('data.has_unpaid_bills', true);

    $this->postJson(route('v1.admissions.store'), admissionPayload([
        'patient_id' => $this->patientB->id,
        'polyclinic_id' => $this->polyUmum->id,
        'doctor_id' => $this->doctorA->id,
        'guarantor_id' => $this->umum->id,
        'admission_date' => '2026-12-18',
        'admission_time' => '09:00:00',
    ]))->assertUnprocessable();
});
