<?php

use App\Enums\ActiveFlag;
use App\Enums\GuarantorType;
use App\Enums\PolyclinicServiceType;
use App\Models\Admission\Admission;
use App\Models\Admission\Queue;
use App\Models\Admission\Visit;
use App\Models\Billing\Billing;
use App\Models\Examination\ClinicalExamination;
use App\Models\Examination\PrescriptionOrder;
use App\Models\Examination\PrescriptionOrderItem;
use App\Models\Logistics\Invoice;
use App\Models\Logistics\InvoiceDetail;
use App\Models\Logistics\StockLog;
use App\Models\MasterData\Doctor;
use App\Models\MasterData\Guarantor;
use App\Models\MasterData\MasterPersonIndex;
use App\Models\MasterData\Medicine;
use App\Models\MasterData\MedicineCategory;
use App\Models\MasterData\MedicineUnit;
use App\Models\MasterData\Polyclinic;
use App\Models\MasterData\Specialization;
use App\Models\MasterData\Supplier;
use App\Models\MasterData\Warehouse;
use App\Models\Registration\Patient;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Tests\Support\Auth;

function createPharmacyFixturePatient(string $name, string $noRm, string $nik, string $gender = 'P', string $birthDate = '1990-05-10'): Patient
{
    $person = MasterPersonIndex::create([
        'nama' => $name,
        'no_ktp' => $nik,
        'gender' => $gender,
        'tgl_lahir' => $birthDate,
        'no_hp' => '08123456789',
        'status' => ActiveFlag::Active,
    ]);

    return Patient::create([
        'id_mpi' => $person->id,
        'no_rm' => $noRm,
        'status' => ActiveFlag::Active,
    ]);
}

function createPharmacyFixtureVisit(
    Patient $patient,
    Polyclinic $polyclinic,
    ?Guarantor $guarantor,
    string $admissionAt,
    ?Doctor $visitDoctor = null,
    ?string $queueNumber = null,
): Visit {
    $admission = Admission::create([
        'id_pasien' => $patient->id,
        'id_jenis_asuransi' => $guarantor?->id,
        'waktu_admisi' => $admissionAt,
        'status' => ActiveFlag::Active,
        'created_at' => $admissionAt,
    ]);

    $visit = Visit::create([
        'id_admisi' => $admission->id,
        'id_poliklinik' => $polyclinic->id,
        'id_dokter' => $visitDoctor?->id ?? 0,
        'id_perawat' => 0,
        'id_user_triase' => 0,
        'id_poliklinik_previous' => 0,
        'id_dpjp_residen' => 0,
        'order_visum' => 'tidak',
        'rujukan_internal' => '',
        'status_dilayani' => 'Proses',
        'status' => 1,
        'created_at' => $admissionAt,
    ]);

    if ($queueNumber !== null) {
        Queue::create([
            'id_poliklinik' => $polyclinic->id,
            'no_rm' => $patient->no_rm,
            'id_dokter' => $visitDoctor?->id,
            'no_antrian' => $queueNumber,
            'tanggal' => substr($admissionAt, 0, 10),
            'id_admisi' => $admission->id,
            'id_visit' => $visit->id,
            'status' => ActiveFlag::Active,
        ]);
    }

    return $visit;
}

beforeEach(function () {
    $this->pharmacist = User::factory()->create();
    $this->clinician = User::factory()->create();

    $this->bpjs = Guarantor::create([
        'jenis_asuransi' => 'BPJS Kesehatan',
        'pemerintah' => true,
        'type' => GuarantorType::Bpjs,
        'id_inacbg' => '3',
        'kode' => 'BPJS',
        'status' => 1,
    ]);

    $this->umum = Guarantor::create([
        'jenis_asuransi' => 'UMUM',
        'pemerintah' => false,
        'type' => GuarantorType::Umum,
        'id_inacbg' => '',
        'kode' => 'UMUM',
        'status' => 1,
    ]);

    $this->polyDalam = Polyclinic::create([
        'kode' => 'POLI-PD',
        'nama' => 'Poliklinik Penyakit Dalam',
        'jenis' => PolyclinicServiceType::RawatJalan,
        'tampil' => true,
        'status' => ActiveFlag::Active,
    ]);

    $this->polyIgd = Polyclinic::create([
        'kode' => 'IGD',
        'nama' => 'Instalasi Gawat Darurat',
        'jenis' => PolyclinicServiceType::Igd,
        'tampil' => true,
        'status' => ActiveFlag::Active,
    ]);

    $spec = Specialization::create([
        'kode' => 'PD',
        'nama_spesialisasi' => 'Penyakit Dalam',
        'status' => ActiveFlag::Active,
    ]);

    $docPersonA = MasterPersonIndex::create([
        'nama' => 'dr. Hendra Wijaya, Sp.PD',
        'no_hp' => '08111111111',
        'status' => ActiveFlag::Active,
    ]);
    $this->doctorA = Doctor::create([
        'id_mpi' => $docPersonA->id,
        'id_spesialisasi' => $spec->id,
        'no_str' => 'STR-A',
        'status' => ActiveFlag::Active,
    ]);

    $docPersonB = MasterPersonIndex::create([
        'nama' => 'dr. Karina Putri, Sp.JP',
        'no_hp' => '08222222222',
        'status' => ActiveFlag::Active,
    ]);
    $this->doctorB = Doctor::create([
        'id_mpi' => $docPersonB->id,
        'id_spesialisasi' => $spec->id,
        'no_str' => 'STR-B',
        'status' => ActiveFlag::Active,
    ]);

    $medCat = MedicineCategory::create(['nama' => 'Generik', 'status' => '1']);
    $medUnit = MedicineUnit::create(['nama' => 'Tablet', 'status' => 1]);
    $this->med = Medicine::create([
        'id_kategori_obat' => $medCat->id,
        'id_satuan_obat' => $medUnit->id,
        'kode' => 'OBT-PCT500',
        'nama' => 'Paracetamol 500 mg',
        'status' => '1',
    ]);
    $supplier = Supplier::create([
        'nama' => 'PT Kimia Farma',
        'telp' => '0215550101',
        'alamat' => 'Jakarta',
        'status' => 1,
    ]);
    $this->warehouse = Warehouse::create([
        'kode' => 'GD-UTAMA',
        'nama' => 'Gudang Utama',
        'deskripsi' => 'Gudang Utama',
        'status' => ActiveFlag::Active,
    ]);
    $invoice = Invoice::create([
        'nomor' => 'FAK-FRM-01',
        'id_supplier' => $supplier->id,
        'tanggal' => '2026-12-01',
        'jumlah' => 50000,
        'diskon' => 0,
        'ppn' => 0,
        'total' => 50000,
        'jatuh_tempo' => '2026-12-31',
        'status' => 1,
    ]);
    $invDetail = InvoiceDetail::create([
        'id_lgs_faktur' => $invoice->id,
        'id_obat' => $this->med->id,
        'qty' => 20,
        'harga_beli' => 500,
        'ed' => '2028-12-31',
        'batch' => 'BATCH-01',
        'status' => 1,
    ]);
    $this->stock = StockLog::create([
        'id_lgs_faktur_detail' => $invDetail->id,
        'id_gudang' => $this->warehouse->id,
        'qty' => 20,
        'tanggal_transaksi' => '2026-12-01 00:00:00',
        'harga_jual' => 1000,
        'status' => 1,
    ]);
});

it('menegakkan auth 401, izin menu farmasi/ 403 vs 200, serta lookup poliklinik lengkap', function () {
    $this->getJson('/api/v1/pharmacies')->assertUnauthorized();
    $this->getJson('/api/v1/lookups/polyclinics')->assertUnauthorized();

    // Punya menu Pemeriksaan dan Billing saja -> tetap 403 untuk endpoint Farmasi
    Auth::signIn($this->clinician, [ClinicalExamination::MENU_LINK, Billing::MENU_LINK]);
    $this->getJson('/api/v1/pharmacies')->assertForbidden();

    // Punya menu farmasi/ -> 200 untuk daftar Farmasi dan lookup poliklinik
    Auth::signIn($this->pharmacist, [PrescriptionOrder::MENU_LINK]);
    $this->getJson('/api/v1/pharmacies')->assertOk();
    $this->getJson('/api/v1/lookups/polyclinics?is_active=true&per_page=100')
        ->assertOk()
        ->assertJsonCount(2, 'data');
});

it('menampilkan resep baru berstatus order dari endpoint Pemeriksaan tanpa mutasi dan menjaga aturan 1 baris per order serta status soft delete', function () {
    $today = CarbonImmutable::now((string) config('app.timezone', 'Asia/Jakarta'))->format('Y-m-d');
    $patient = createPharmacyFixturePatient('Siti Nurhaliza', '00-14-01', '3273014805880001');
    $visit = createPharmacyFixtureVisit($patient, $this->polyDalam, $this->bpjs, "{$today} 08:10:00", $this->doctorA);

    // Beberapa riwayat antrean (nonaktif, dihapus, dan aktif terbaru 007) -> tetap harus 1 baris!
    Queue::create([
        'id_poliklinik' => $this->polyDalam->id,
        'no_rm' => $patient->no_rm,
        'id_dokter' => $this->doctorA->id,
        'no_antrian' => '003',
        'tanggal' => $today,
        'id_admisi' => $visit->id_admisi,
        'id_visit' => $visit->id,
        'status' => ActiveFlag::Inactive,
    ]);
    $deletedQueue = Queue::create([
        'id_poliklinik' => $this->polyDalam->id,
        'no_rm' => $patient->no_rm,
        'id_dokter' => $this->doctorA->id,
        'no_antrian' => '099',
        'tanggal' => $today,
        'id_admisi' => $visit->id_admisi,
        'id_visit' => $visit->id,
        'status' => ActiveFlag::Active,
    ]);
    $deletedQueue->delete();
    Queue::create([
        'id_poliklinik' => $this->polyDalam->id,
        'no_rm' => $patient->no_rm,
        'id_dokter' => $this->doctorA->id,
        'no_antrian' => '007',
        'tanggal' => $today,
        'id_admisi' => $visit->id_admisi,
        'id_visit' => $visit->id,
        'status' => ActiveFlag::Active,
    ]);

    // 1. Buat resep via endpoint Pemeriksaan (status_resep = 'order') berisi satuan + racikan
    Auth::signIn($this->clinician, [ClinicalExamination::MENU_LINK]);
    $resCreated1 = $this->postJson("/api/v1/examinations/{$visit->id}/prescriptions", [
        'warehouse_id' => $this->warehouse->id,
        'doctor_id' => $this->doctorA->id,
        'items' => [
            ['type' => 'satuan', 'stock_log_id' => $this->stock->id, 'qty' => 2, 'signa' => '3 x 1'],
            [
                'type' => 'racikan',
                'name' => 'Puyer Batuk',
                'qty' => 1,
                'signa' => '2 x 1',
                'ingredients' => [
                    ['stock_log_id' => $this->stock->id, 'qty' => 2],
                ],
            ],
        ],
    ])->assertCreated();
    $order1Id = (int) $resCreated1->json('data.id');

    // Hapus satu detail obat pada order1 -> header order1 HARUS tetap tampil di Farmasi
    $firstDetail = PrescriptionOrderItem::query()->where('id_resep', $order1Id)->firstOrFail();
    $firstDetail->status = 0;
    $firstDetail->save();
    $firstDetail->delete();

    // 2. Buat resep kedua pada kunjungan YANG SAMA -> harus tampil sebagai 2 baris terpisah
    $resCreated2 = $this->postJson("/api/v1/examinations/{$visit->id}/prescriptions", [
        'warehouse_id' => $this->warehouse->id,
        'doctor_id' => $this->doctorB->id,
        'items' => [
            ['type' => 'satuan', 'stock_log_id' => $this->stock->id, 'qty' => 1, 'signa' => '1 x 1'],
        ],
    ])->assertCreated();
    $order2Id = (int) $resCreated2->json('data.id');

    // 3. Resep dibatalkan (status = 0) dan resep soft-deleted (deleted_at non-zero) -> TIDAK boleh tampil
    $cancelledOrder = PrescriptionOrder::create([
        'id_visit' => $visit->id,
        'dokter_pengirim' => $this->doctorA->id,
        'status_resep' => 'order',
        'status' => 0,
        'created_at' => "{$today} 10:00:00",
    ]);
    $deletedOrder = PrescriptionOrder::create([
        'id_visit' => $visit->id,
        'dokter_pengirim' => $this->doctorA->id,
        'status_resep' => 'order',
        'status' => 1,
        'created_at' => "{$today} 10:01:00",
    ]);
    $deletedOrder->delete();

    // Resep pada visit nonaktif atau admisi dibatalkan -> TIDAK boleh tampil
    $inactiveVisit = createPharmacyFixtureVisit($patient, $this->polyDalam, $this->umum, "{$today} 08:20:00", $this->doctorA);
    $inactiveVisit->update(['status' => 0]);
    PrescriptionOrder::create([
        'id_visit' => $inactiveVisit->id,
        'status_resep' => 'order',
        'status' => 1,
        'created_at' => "{$today} 10:02:00",
    ]);

    Auth::signIn($this->pharmacist, [PrescriptionOrder::MENU_LINK]);
    $stockBefore = $this->stock->fresh()->qty;
    $billingCountBefore = Billing::query()->count();

    $response = $this->getJson('/api/v1/pharmacies')->assertOk();
    $rows = $response->json('data');

    expect($rows)->toHaveCount(2)
        ->and($response->json('meta.total'))->toBe(2)
        ->and(collect($rows)->pluck('id')->all())->toEqualCanonicalizing([(string) $order1Id, (string) $order2Id])
        ->and(collect($rows)->pluck('id')->all())->not->toContain((string) $cancelledOrder->id, (string) $deletedOrder->id);

    $row1 = collect($rows)->firstWhere('id', (string) $order1Id);
    expect($row1['queue_number'])->toBe('007')
        ->and($row1['medical_record_number'])->toBe('00-14-01')
        ->and($row1['status_code'])->toBe('order')
        ->and($row1['status'])->toBe('Order')
        ->and($row1['dispensing_status'])->toBe('Belum diserahkan')
        ->and($row1['doctor'])->toBe('dr. Hendra Wijaya, Sp.PD')
        ->and($row1)->not->toHaveKey('nik')
        ->and($row1)->not->toHaveKey('address')
        ->and($row1)->not->toHaveKey('items');

    // GET tidak mengubah stok, resep, status visit, ataupun billing
    expect($this->stock->fresh()->qty)->toBe($stockBefore)
        ->and(Billing::query()->count())->toBe($billingCountBefore);
});

it('tetap menampilkan order IGD, dokter pengirim kosong, nomor antrean kosong, semua kombinasi status termasuk status asing', function () {
    $today = CarbonImmutable::now((string) config('app.timezone', 'Asia/Jakarta'))->format('Y-m-d');
    $patient = createPharmacyFixturePatient('Bambang Kurniawan', '00-08-29', '3273041411820007', 'L', '1982-11-14');
    $visitIgd = createPharmacyFixtureVisit($patient, $this->polyIgd, null, "{$today} 07:30:00", null, null);

    $rxOrder = PrescriptionOrder::create([
        'id_visit' => $visitIgd->id,
        'dokter_pengirim' => null,
        'status_resep' => 'proses',
        'penyerahan_obat' => 'Belum',
        'status' => 1,
        'created_at' => "{$today} 09:00:00",
    ]);
    $rxSelesaiBelum = PrescriptionOrder::create([
        'id_visit' => $visitIgd->id,
        'dokter_pengirim' => 0,
        'status_resep' => 'selesai',
        'penyerahan_obat' => 'Belum',
        'status' => 1,
        'created_at' => "{$today} 09:05:00",
    ]);
    $rxSelesaiSudah = PrescriptionOrder::create([
        'id_visit' => $visitIgd->id,
        'dokter_pengirim' => $this->doctorA->id,
        'status_resep' => 'selesai',
        'penyerahan_obat' => 'Sudah',
        'status' => 1,
        'created_at' => "{$today} 09:10:00",
    ]);
    $rxMenungguBayar = PrescriptionOrder::create([
        'id_visit' => $visitIgd->id,
        'dokter_pengirim' => $this->doctorA->id,
        'status_resep' => 'menunggu_bayar',
        'penyerahan_obat' => 'Belum',
        'status' => 1,
        'created_at' => "{$today} 09:15:00",
    ]);
    // Status lama kosong / asing (SQLite mengizinkan langsung lewat DB; MySQL menguji string kosong via null)
    $rxUnknown = PrescriptionOrder::create([
        'id_visit' => $visitIgd->id,
        'dokter_pengirim' => null,
        'status_resep' => null,
        'penyerahan_obat' => 'Belum',
        'status' => 1,
        'created_at' => "{$today} 09:20:00",
    ]);
    DB::table('trx_resep')->where('id', $rxUnknown->id)->update(['status_resep' => null]);

    Auth::signIn($this->pharmacist, [PrescriptionOrder::MENU_LINK]);
    $rows = collect($this->getJson('/api/v1/pharmacies')->assertOk()->json('data'));

    expect($rows)->toHaveCount(5);

    $rowProses = $rows->firstWhere('id', (string) $rxOrder->id);
    expect($rowProses['polyclinic'])->toBe('Instalasi Gawat Darurat')
        ->and($rowProses['doctor'])->toBeNull()
        ->and($rowProses['queue_number'])->toBeNull()
        ->and($rowProses['guarantor'])->toBeNull()
        ->and($rowProses['status'])->toBe('Proses');

    $rowSelBelum = $rows->firstWhere('id', (string) $rxSelesaiBelum->id);
    expect($rowSelBelum['status'])->toBe('Selesai')
        ->and($rowSelBelum['dispensing_status'])->toBe('Belum diserahkan')
        ->and($rowSelBelum['doctor'])->toBeNull();

    $rowSelSudah = $rows->firstWhere('id', (string) $rxSelesaiSudah->id);
    expect($rowSelSudah['status'])->toBe('Selesai')
        ->and($rowSelSudah['dispensing_status'])->toBe('Sudah diserahkan');

    expect($rows->firstWhere('id', (string) $rxMenungguBayar->id)['status'])->toBe('Menunggu Bayar');
    expect($rows->firstWhere('id', (string) $rxUnknown->id)['status'])->toBe('Status belum diketahui');
});

it('mendukung pencarian NIK/RM/nama, filter tanggal admisi batas tengah malam, klinik, status, validasi 422, dan paginasi stabil', function () {
    $patientA = createPharmacyFixturePatient('Rahmat Hidayatullah', '00-01-42', '3273021903790004', 'L', '1979-03-19');
    $patientB = createPharmacyFixturePatient('Dewi Anggraini', '00-09-88', '3273036207950002', 'P', '1995-07-22');

    // Admisi tanggal 2026-12-10 tepat tengah malam awal dan akhir, sedangkan order dibuat 2026-12-11
    $visitBoundaryStart = createPharmacyFixtureVisit($patientA, $this->polyDalam, $this->bpjs, '2026-12-10 00:00:00', $this->doctorA, '001');
    $visitBoundaryEnd = createPharmacyFixtureVisit($patientA, $this->polyIgd, $this->umum, '2026-12-10 23:59:59', $this->doctorB, '002');
    $visitNextDay = createPharmacyFixtureVisit($patientB, $this->polyDalam, $this->bpjs, '2026-12-11 00:00:00', $this->doctorA, '003');

    $rxStart = PrescriptionOrder::create([
        'id_visit' => $visitBoundaryStart->id,
        'dokter_pengirim' => $this->doctorA->id,
        'status_resep' => 'order',
        'status' => 1,
        'created_at' => '2026-12-11 08:00:00',
    ]);
    $rxEnd = PrescriptionOrder::create([
        'id_visit' => $visitBoundaryEnd->id,
        'dokter_pengirim' => $this->doctorB->id,
        'status_resep' => 'selesai',
        'status' => 1,
        'created_at' => '2026-12-11 08:00:00', // waktu order SAMA persis untuk uji tie-breaker!
    ]);
    $rxNext = PrescriptionOrder::create([
        'id_visit' => $visitNextDay->id,
        'dokter_pengirim' => $this->doctorA->id,
        'status_resep' => 'proses',
        'status' => 1,
        'created_at' => '2026-12-11 09:00:00',
    ]);

    Auth::signIn($this->pharmacist, [PrescriptionOrder::MENU_LINK]);

    // 1. Filter tanggal admisi 2026-12-10..2026-12-10 -> menyertakan 00:00:00 & 23:59:59, mengecualikan 2026-12-11 00:00:00
    $dateRes = $this->getJson('/api/v1/pharmacies?date_from=2026-12-10&date_to=2026-12-10')->assertOk();
    expect(collect($dateRes->json('data'))->pluck('id')->all())->toBe([(string) $rxEnd->id, (string) $rxStart->id]);

    // 2. Pencarian NIK, No. RM dengan nol di depan (termasuk tanpa tanda strip), dan nama sebagian tetap tunduk pada filter status/klinik
    $this->getJson('/api/v1/pharmacies?date_from=2026-12-10&date_to=2026-12-11&search=3273021903790004')
        ->assertOk()
        ->assertJsonCount(2, 'data');

    $this->getJson('/api/v1/pharmacies?date_from=2026-12-10&date_to=2026-12-11&search=00-01-42')
        ->assertOk()
        ->assertJsonCount(2, 'data');

    $this->getJson('/api/v1/pharmacies?date_from=2026-12-10&date_to=2026-12-11&search=000142')
        ->assertOk()
        ->assertJsonCount(2, 'data');

    $this->getJson("/api/v1/pharmacies?date_from=2026-12-10&date_to=2026-12-11&search=Hidayat&status=selesai&polyclinic_id={$this->polyIgd->id}")
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', (string) $rxEnd->id);

    // Pencarian OR tidak boleh membocorkan baris luar filter tanggal
    $this->getJson('/api/v1/pharmacies?date_from=2026-12-10&date_to=2026-12-10&search=Dewi')
        ->assertOk()
        ->assertJsonCount(0, 'data');

    // 3. Validasi 422
    $this->getJson('/api/v1/pharmacies?date_from=2026-12-15&date_to=2026-12-10')->assertUnprocessable();
    $this->getJson('/api/v1/pharmacies?sort=kolom_ilegal')->assertUnprocessable();
    $this->getJson('/api/v1/pharmacies?direction=diagonal')->assertUnprocessable();
    $this->getJson('/api/v1/pharmacies?per_page=15')->assertUnprocessable();
    $this->getJson('/api/v1/pharmacies?status=asing')->assertUnprocessable();

    // 4. Paginasi stabil saat beberapa order memiliki waktu order identik
    $sameStamp = '2026-12-12 10:00:00';
    $visitSame = createPharmacyFixtureVisit($patientB, $this->polyDalam, $this->umum, '2026-12-12 08:00:00', $this->doctorA);
    $createdIds = [];
    for ($i = 1; $i <= 12; $i++) {
        $createdIds[] = (string) PrescriptionOrder::create([
            'id_visit' => $visitSame->id,
            'dokter_pengirim' => $this->doctorA->id,
            'status_resep' => 'order',
            'status' => 1,
            'created_at' => $sameStamp,
        ])->id;
    }

    $page1 = $this->getJson('/api/v1/pharmacies?date_from=2026-12-12&date_to=2026-12-12&per_page=10&page=1')->assertOk();
    $page2 = $this->getJson('/api/v1/pharmacies?date_from=2026-12-12&date_to=2026-12-12&per_page=10&page=2')->assertOk();

    $p1Ids = collect($page1->json('data'))->pluck('id')->all();
    $p2Ids = collect($page2->json('data'))->pluck('id')->all();
    expect($p1Ids)->toHaveCount(10)
        ->and($p2Ids)->toHaveCount(2)
        ->and(array_intersect($p1Ids, $p2Ids))->toBe([])
        ->and(array_merge($p1Ids, $p2Ids))->toBe(array_reverse($createdIds));
});
