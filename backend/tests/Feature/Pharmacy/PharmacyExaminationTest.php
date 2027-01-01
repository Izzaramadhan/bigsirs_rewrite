<?php

use App\Enums\ActiveFlag;
use App\Enums\GuarantorType;
use App\Enums\PolyclinicServiceType;
use App\Models\Admission\Admission;
use App\Models\Admission\Queue;
use App\Models\Admission\Visit;
use App\Models\Billing\Billing;
use App\Models\Billing\BillingVisitState;
use App\Models\Examination\PrescriptionCompound;
use App\Models\Examination\PrescriptionOrder;
use App\Models\Examination\PrescriptionOrderItem;
use App\Models\Logistics\Invoice;
use App\Models\Logistics\InvoiceDetail;
use App\Models\Logistics\StockLog;
use App\Models\MasterData\Doctor;
use App\Models\MasterData\Employee;
use App\Models\MasterData\Guarantor;
use App\Models\MasterData\MasterPersonIndex;
use App\Models\MasterData\MedicationSigna;
use App\Models\MasterData\Medicine;
use App\Models\MasterData\MedicineCategory;
use App\Models\MasterData\MedicineUnit;
use App\Models\MasterData\Polyclinic;
use App\Models\MasterData\Position;
use App\Models\MasterData\Specialization;
use App\Models\MasterData\Supplier;
use App\Models\MasterData\Warehouse;
use App\Models\Pharmacy\PharmacyExaminationState;
use App\Models\Registration\Patient;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\Support\Auth;

function seedPharmacyExamFixtures(): array
{
    $bpjs = Guarantor::create([
        'jenis_asuransi' => 'BPJS Kesehatan',
        'pemerintah' => true,
        'type' => GuarantorType::Bpjs,
        'id_inacbg' => '',
        'kode' => 'JKN',
        'status' => 1,
    ]);

    $polyclinic = Polyclinic::create([
        'kode' => 'POLI-PD',
        'nama' => 'Poliklinik Penyakit Dalam',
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
        'nama' => 'dr. Hendra Wijaya, Sp.PD',
        'no_hp' => '08111111001',
        'status' => ActiveFlag::Active,
    ]);
    $doctor = Doctor::create([
        'id_mpi' => $docPerson->id,
        'id_spesialisasi' => $spec->id,
        'no_str' => 'STR-PHM-001',
        'status' => ActiveFlag::Active,
    ]);

    $posApt = Position::create([
        'kode' => 'JBT-APT',
        'jabatan' => 'Apoteker',
        'deskripsi' => 'Apoteker Penanggung Jawab',
        'status' => ActiveFlag::Active,
    ]);
    $posAa = Position::create([
        'kode' => 'JBT-AA',
        'jabatan' => 'Asisten Apoteker',
        'deskripsi' => 'Tenaga Teknis Kefarmasian',
        'status' => ActiveFlag::Active,
    ]);
    $posNurse = Position::create([
        'kode' => 'JBT-PRW',
        'jabatan' => 'Perawat Pelaksana',
        'deskripsi' => 'Perawat',
        'status' => ActiveFlag::Active,
    ]);

    $aptPerson = MasterPersonIndex::create(['nama' => 'apt. Rina Wulandari, S.Farm.', 'no_hp' => '08111', 'status' => ActiveFlag::Active]);
    $pharmacistEmp = Employee::create([
        'id_mpi' => $aptPerson->id,
        'nip' => 'APT-001',
        'id_jabatan' => $posApt->id,
        'status' => ActiveFlag::Active,
    ]);

    $aaPerson = MasterPersonIndex::create(['nama' => 'Taufik Hidayat, A.Md.Farm.', 'no_hp' => '08112', 'status' => ActiveFlag::Active]);
    $assistantEmp = Employee::create([
        'id_mpi' => $aaPerson->id,
        'nip' => 'AA-001',
        'id_jabatan' => $posAa->id,
        'status' => ActiveFlag::Active,
    ]);

    $nursePerson = MasterPersonIndex::create(['nama' => 'Ns. Sinta Dewi', 'no_hp' => '08113', 'status' => ActiveFlag::Active]);
    $nurseEmp = Employee::create([
        'id_mpi' => $nursePerson->id,
        'nip' => 'PRW-001',
        'id_jabatan' => $posNurse->id,
        'status' => ActiveFlag::Active,
    ]);

    $medCat = MedicineCategory::create(['nama' => 'Tablet', 'deskripsi' => 'Tablet', 'status' => '1']);
    $medUnit = MedicineUnit::create(['nama' => 'Tablet', 'deskripsi' => 'Tablet', 'status' => '1']);
    $medA = Medicine::forceCreate([
        'kode' => 'OBT-PCT',
        'nama' => 'Paracetamol 500 mg Tablet',
        'id_kategori_obat' => $medCat->id,
        'id_satuan_obat' => $medUnit->id,
        'harga_jual' => 500,
        'status' => '1',
    ]);
    $medB = Medicine::forceCreate([
        'kode' => 'OBT-AMX',
        'nama' => 'Amoxicillin 500 mg Kaplet',
        'id_kategori_obat' => $medCat->id,
        'id_satuan_obat' => $medUnit->id,
        'harga_jual' => 1250,
        'status' => '1',
    ]);

    $supplier = Supplier::create(['nama' => 'PBF Uji', 'telp' => '021', 'alamat' => 'Jakarta', 'status' => 1]);
    $warehouse = Warehouse::create([
        'kode' => 'GD-UTAMA',
        'nama' => 'Gudang Utama',
        'deskripsi' => 'Gudang Utama',
        'status' => ActiveFlag::Active,
    ]);
    $invoice = Invoice::create([
        'nomor' => 'FAK-PHM-01',
        'id_supplier' => $supplier->id,
        'tanggal' => '2026-12-01',
        'jumlah' => 50000,
        'diskon' => 0,
        'ppn' => 0,
        'total' => 50000,
        'jatuh_tempo' => '2027-12-31',
        'status' => 1,
    ]);

    $invDetA = InvoiceDetail::create([
        'id_lgs_faktur' => $invoice->id,
        'id_obat' => $medA->id,
        'qty' => 50,
        'harga_beli' => 300,
        'ed' => '2028-12-31',
        'batch' => 'B-PCT-01',
        'status' => 1,
    ]);
    $invDetB = InvoiceDetail::create([
        'id_lgs_faktur' => $invoice->id,
        'id_obat' => $medB->id,
        'qty' => 50,
        'harga_beli' => 900,
        'ed' => '2028-12-31',
        'batch' => 'B-AMX-01',
        'status' => 1,
    ]);
    $invDetExpired = InvoiceDetail::create([
        'id_lgs_faktur' => $invoice->id,
        'id_obat' => $medB->id,
        'qty' => 10,
        'harga_beli' => 900,
        'ed' => '2020-01-01',
        'batch' => 'B-EXP-01',
        'status' => 1,
    ]);

    $stockA = StockLog::create([
        'id_lgs_faktur_detail' => $invDetA->id,
        'id_gudang' => $warehouse->id,
        'qty' => 20,
        'tanggal_transaksi' => '2026-12-01 08:00:00',
        'harga_jual' => 500,
        'status' => 1,
    ]);
    $stockB = StockLog::create([
        'id_lgs_faktur_detail' => $invDetB->id,
        'id_gudang' => $warehouse->id,
        'qty' => 15,
        'tanggal_transaksi' => '2026-12-01 08:00:00',
        'harga_jual' => 1250,
        'status' => 1,
    ]);
    $stockExpired = StockLog::create([
        'id_lgs_faktur_detail' => $invDetExpired->id,
        'id_gudang' => $warehouse->id,
        'qty' => 10,
        'tanggal_transaksi' => '2020-01-01 08:00:00',
        'harga_jual' => 1250,
        'status' => 1,
    ]);

    MedicationSigna::create(['nama' => '3 x 1 sehari', 'status' => '1']);

    $person = MasterPersonIndex::create([
        'no_ktp' => '3273010101900001',
        'nama' => 'Siti Nurhaliza',
        'gender' => 'P',
        'tempat_lahir' => 'Bandung',
        'tgl_lahir' => '1990-05-08',
        'alamat' => 'Jl. Asia Afrika No. 10',
        'no_hp' => '08123456780',
        'alergi_obat' => 'Amoxicillin',
        'status' => ActiveFlag::Active,
    ]);
    $patient = Patient::create([
        'id_mpi' => $person->id,
        'id_jenis_asuransi' => $bpjs->id,
        'no_bpjs' => '0002053694452',
        'no_rm' => '00-14-01',
        'alergi' => 'ada',
        'ket_alergi' => 'Amoxicillin',
        'status' => ActiveFlag::Active,
    ]);

    $admission = Admission::create([
        'id_pasien' => $patient->id,
        'id_jenis_asuransi' => $bpjs->id,
        'no_bpjs' => '0002053694452',
        'waktu_admisi' => '2026-12-31 08:15:00',
        'status' => ActiveFlag::Active,
        'created_at' => '2026-12-31 08:15:00',
    ]);
    $visit = Visit::create([
        'id_admisi' => $admission->id,
        'id_poliklinik' => $polyclinic->id,
        'id_dokter' => $doctor->id,
        'id_perawat' => 0,
        'id_user_triase' => 0,
        'id_poliklinik_previous' => 0,
        'id_dpjp_residen' => 0,
        'order_visum' => 'tidak',
        'rujukan_internal' => '',
        'status_dilayani' => 'Proses',
        'status' => 1,
        'created_at' => '2026-12-31 08:15:00',
    ]);
    Queue::create([
        'id_poliklinik' => $polyclinic->id,
        'no_rm' => $patient->no_rm,
        'id_dokter' => $doctor->id,
        'no_antrian' => '001',
        'tanggal' => '2026-12-31',
        'id_admisi' => $admission->id,
        'id_visit' => $visit->id,
        'status' => ActiveFlag::Active,
    ]);

    return compact(
        'bpjs', 'polyclinic', 'doctor', 'pharmacistEmp', 'assistantEmp', 'nurseEmp',
        'medUnit', 'medA', 'medB', 'warehouse', 'stockA', 'stockB', 'stockExpired',
        'patient', 'admission', 'visit'
    );
}

it('menegakkan 401, 403 izin menu & jabatan tulis, serta lookup aman tanpa hak CRUD', function () {
    $fx = seedPharmacyExamFixtures();

    Auth::signIn(User::factory()->create(), ['pemeriksaan/']);
    $created = $this->postJson("/api/v1/examinations/{$fx['visit']->id}/prescriptions", [
        'doctor_id' => $fx['doctor']->id,
        'items' => [
            ['type' => 'satuan', 'stock_log_id' => $fx['stockA']->id, 'medicine_id' => $fx['medA']->id, 'qty' => 10, 'signa' => '3 x 1 sehari'],
        ],
    ])->assertCreated()->json('data');
    $orderId = (int) $created['id'];

    app('auth')->forgetGuards();
    $this->getJson("/api/v1/pharmacies/{$orderId}/examination")->assertUnauthorized();
    $this->putJson("/api/v1/pharmacies/{$orderId}/examination", [])->assertUnauthorized();

    // User dengan menu pemeriksaan saja -> 403
    Auth::signIn(User::factory()->create(), ['pemeriksaan/']);
    $this->getJson("/api/v1/pharmacies/{$orderId}/examination")->assertForbidden();

    // Perawat dengan menu farmasi/ boleh membaca detail tetapi ditolak 403 untuk menulis/menyelesaikan
    $nurseUser = User::factory()->create(['id_pegawai' => $fx['nurseEmp']->id]);
    Auth::signIn($nurseUser, [PrescriptionOrder::MENU_LINK]);
    $detailRes = $this->getJson("/api/v1/pharmacies/{$orderId}/examination")->assertOk()->json('data');
    expect($detailRes['can_write'])->toBeFalse()
        ->and($detailRes['can_edit'])->toBeFalse();

    $payload = [
        'expected_version' => 1,
        'pharmacist_id' => $fx['pharmacistEmp']->id,
        'items' => [],
        'compounds' => [],
    ];
    $this->putJson("/api/v1/pharmacies/{$orderId}/examination", $payload)->assertForbidden();
    $this->postJson("/api/v1/pharmacies/{$orderId}/complete", $payload)->assertForbidden();

    // Apoteker dengan menu farmasi/ boleh baca, lookup, tapi tidak boleh CRUD Master Data / Pemeriksaan
    $aptUser = User::factory()->create(['id_pegawai' => $fx['pharmacistEmp']->id]);
    Auth::signIn($aptUser, [PrescriptionOrder::MENU_LINK]);

    $this->getJson("/api/v1/pharmacies/{$orderId}/examination")->assertOk();
    $this->getJson('/api/v1/lookups/employees?is_active=1&role=pharmacist')->assertOk();
    $this->getJson('/api/v1/lookups/warehouses')->assertOk();
    $this->getJson('/api/v1/lookups/medication-signas')->assertOk();
    $this->getJson("/api/v1/logistics/warehouse-stocks?warehouse_id={$fx['warehouse']->id}")->assertOk();

    // Pastikan tidak memperoleh CRUD Master Data atau Pemeriksaan dokter
    $this->postJson('/api/v1/master-data/medicines', ['name' => 'Unauthorized'])->assertForbidden();
    $this->postJson("/api/v1/examinations/{$fx['visit']->id}/prescriptions", [])->assertForbidden();
});

it('memuat order resep dari Pemeriksaan secara baca-saja, membedakan alergi, dan mengisolasi riwayat pasien', function () {
    $fx = seedPharmacyExamFixtures();

    Auth::signIn(User::factory()->create(), ['pemeriksaan/']);
    $orderRes = $this->postJson("/api/v1/examinations/{$fx['visit']->id}/prescriptions", [
        'doctor_id' => $fx['doctor']->id,
        'items' => [
            ['type' => 'satuan', 'stock_log_id' => $fx['stockA']->id, 'medicine_id' => $fx['medA']->id, 'qty' => 6, 'signa' => '3 x 1 sehari', 'usage_rule' => 'Sesudah Makan'],
        ],
    ])->assertCreated()->json('data');
    $orderId = (int) $orderRes['id'];

    // Order historis pasien yang sama (visit sebelumnya)
    $histAdm = Admission::create([
        'id_pasien' => $fx['patient']->id,
        'id_jenis_asuransi' => $fx['bpjs']->id,
        'waktu_admisi' => '2026-12-10 09:00:00',
        'status' => ActiveFlag::Active,
        'created_at' => '2026-12-10 09:00:00',
    ]);
    $histVisit = Visit::create([
        'id_admisi' => $histAdm->id,
        'id_poliklinik' => $fx['polyclinic']->id,
        'id_dokter' => $fx['doctor']->id,
        'id_perawat' => 0,
        'id_user_triase' => 0,
        'id_poliklinik_previous' => 0,
        'id_dpjp_residen' => 0,
        'order_visum' => 'tidak',
        'rujukan_internal' => '',
        'status_dilayani' => 'Ya',
        'status' => 1,
        'created_at' => '2026-12-10 09:00:00',
    ]);
    $histOrder = PrescriptionOrder::create([
        'id_visit' => $histVisit->id,
        'dokter_pengirim' => $fx['doctor']->id,
        'status_resep' => 'selesai',
        'created_at' => '2026-12-10 09:30:00',
    ]);
    PrescriptionOrderItem::create([
        'id_resep' => $histOrder->id,
        'id_lgs_log_stok' => $fx['stockB']->id,
        'jml_item' => 4,
        'jml_item_farmasi' => 5,
        'cek_farmasi' => '1',
        'signa' => '2 x 1 sehari',
        'status' => 1,
        'created_at' => '2026-12-10 09:30:00',
    ]);

    // Pasien lain dengan resep -> tidak boleh bocor saat browser mengirim patient_id palsu
    $otherPerson = MasterPersonIndex::create(['nama' => 'Pasien Asing', 'no_hp' => '08199', 'status' => ActiveFlag::Active]);
    $otherPatient = Patient::create(['id_mpi' => $otherPerson->id, 'no_rm' => '99-99-99', 'alergi' => 'unknow', 'status' => ActiveFlag::Active]);
    $otherAdm = Admission::create(['id_pasien' => $otherPatient->id, 'waktu_admisi' => '2026-12-31 09:00:00', 'status' => ActiveFlag::Active, 'created_at' => '2026-12-31 09:00:00']);
    $otherVisit = Visit::create(['id_admisi' => $otherAdm->id, 'id_poliklinik' => $fx['polyclinic']->id, 'id_dokter' => $fx['doctor']->id, 'id_perawat' => 0, 'id_user_triase' => 0, 'id_poliklinik_previous' => 0, 'id_dpjp_residen' => 0, 'order_visum' => 'tidak', 'rujukan_internal' => '', 'status_dilayani' => 'Proses', 'status' => 1, 'created_at' => '2026-12-31 09:00:00']);
    $unknownAllergyOrder = PrescriptionOrder::create([
        'id_visit' => $otherVisit->id,
        'dokter_pengirim' => null,
        'status_resep' => 'order',
        'created_at' => '2026-12-31 09:05:00',
    ]);

    $aptUser = User::factory()->create(['id_pegawai' => $fx['pharmacistEmp']->id]);
    Auth::signIn($aptUser, [PrescriptionOrder::MENU_LINK]);

    // Buka pemeriksaan tidak mengubah status atau stok
    $loaded = $this->getJson("/api/v1/pharmacies/{$orderId}/examination")->assertOk()->json('data');
    expect($loaded['status_code'])->toBe('order')
        ->and($loaded['allergy']['status'])->toBe('recorded')
        ->and($loaded['allergy']['text'])->toBe('Amoxicillin')
        ->and($loaded['can_edit_doctor'])->toBeFalse()
        ->and($loaded['items'][0]['doctor_qty'])->toBe(6)
        ->and($loaded['items'][0]['qty'])->toBe(6)
        ->and(StockLog::query()->find($fx['stockA']->id)->qty)->toBe(20);

    // Riwayat mengabaikan parameter patient_id dari browser & hanya memuat milik pasien order
    $histRes = $this->getJson("/api/v1/pharmacies/{$orderId}/history?patient_id={$otherPatient->id}")->assertOk();
    expect($histRes->json('data'))->toHaveCount(1)
        ->and($histRes->json('data.0.id'))->toBe((string) $histOrder->id)
        ->and($histRes->json('data.0.items.0.qty'))->toBe(5);

    // Alergi unknow tidak diubah menjadi TIDAK ADA; dokter kosong mengizinkan edit dokter
    $unknownLoaded = $this->getJson("/api/v1/pharmacies/{$unknownAllergyOrder->id}/examination")->assertOk()->json('data');
    expect($unknownLoaded['allergy']['status'])->toBe('unknown')
        ->and($unknownLoaded['allergy']['text'])->toBe('')
        ->and($unknownLoaded['can_edit_doctor'])->toBeTrue();
});

it('menjalankan siklus simpan draf, pertahankan jml_item dokter & ID detail, hitung racikan satu kali selaras Billing, dan selesai', function () {
    $fx = seedPharmacyExamFixtures();

    Auth::signIn(User::factory()->create(), ['pemeriksaan/']);
    $orderRes = $this->postJson("/api/v1/examinations/{$fx['visit']->id}/prescriptions", [
        'doctor_id' => $fx['doctor']->id,
        'items' => [
            ['type' => 'satuan', 'stock_log_id' => $fx['stockA']->id, 'medicine_id' => $fx['medA']->id, 'qty' => 10, 'signa' => '3 x 1 sehari', 'usage_rule' => 'Sesudah Makan'],
            ['type' => 'satuan', 'stock_log_id' => $fx['stockB']->id, 'medicine_id' => $fx['medB']->id, 'qty' => 4, 'signa' => '2 x 1 sehari', 'usage_rule' => 'Sebelum Makan'],
        ],
    ])->assertCreated()->json('data');

    $orderId = (int) $orderRes['id'];
    $item1Id = (int) $orderRes['items'][0]['id'];
    $item2Id = (int) $orderRes['items'][1]['id'];

    // Order kedua dalam kunjungan yang sama tidak boleh ikut berubah/terkunci
    $secondOrder = PrescriptionOrder::create([
        'id_visit' => $fx['visit']->id,
        'dokter_pengirim' => $fx['doctor']->id,
        'status_resep' => 'order',
        'created_at' => '2026-12-31 08:45:00',
    ]);

    $aptUser = User::factory()->create(['id_pegawai' => $fx['pharmacistEmp']->id]);
    Auth::signIn($aptUser, [PrescriptionOrder::MENU_LINK]);

    // 1. Simpan Draf: ubah item1 menjadi 8 (0 diizinkan pada draf tanpa jadi 1), soft-delete item2, tambah racikan 10 bungkus, kirim harga palsu Rp 1 dari browser
    $draftPayload = [
        'expected_version' => 1,
        'idempotency_key' => 'save-key-1',
        'doctor_id' => $fx['doctor']->id,
        'pharmacist_id' => $fx['pharmacistEmp']->id,
        'assistant_pharmacist_id' => $fx['assistantEmp']->id,
        'items' => [
            [
                'id' => $item1Id,
                'stock_log_id' => $fx['stockA']->id,
                'qty' => 0, // draf boleh 0
                'signa' => '3 x 1 sehari',
                'usage_rule' => 'Sesudah Makan',
                'notes' => 'Tunda sementara',
                'price' => 1,
                'subtotal' => 1,
            ],
        ],
        'compounds' => [
            [
                'id' => null,
                'name' => 'Racikan Puyer Demam',
                'qty' => 10,
                'signa' => '3 x 1 sehari',
                'usage_rule' => 'Sesudah Makan',
                'notes' => 'Haluskan',
                'total_price' => 1,
                'ingredients' => [
                    ['id' => null, 'stock_log_id' => $fx['stockA']->id, 'qty' => 4], // 4 * 500 = 2.000
                    ['id' => null, 'stock_log_id' => $fx['stockB']->id, 'qty' => 2], // 2 * 1250 = 2.500 -> Total racikan = 4.500 (tidak dikalikan 10 bungkus)
                ],
            ],
        ],
    ];

    $saved = $this->putJson("/api/v1/pharmacies/{$orderId}/examination", $draftPayload)->assertOk()->json('data');
    expect($saved['status_code'])->toBe('proses')
        ->and($saved['version'])->toBe(2)
        ->and($saved['items'][0]['id'])->toBe($item1Id)
        ->and($saved['items'][0]['doctor_qty'])->toBe(10) // Jumlah dokter tetap 10
        ->and($saved['items'][0]['qty'])->toBe(0) // Draf 0 tidak diubah diam-diam jadi 1
        ->and($saved['compounds'][0]['total_price'])->toBe(4500) // Hitung server (abaikan price palsu Rp 1)
        ->and($saved['grand_total'])->toBe(4500);

    // Item2 tetap ada di DB dengan jml_item dokter asli, status=0 (soft delete)
    $deletedItemRow = DB::table('trx_resep_detail')->where('id', $item2Id)->first();
    expect((int) $deletedItemRow->status)->toBe(0)
        ->and($deletedItemRow->deleted_at)->not->toBeNull()
        ->and((int) $deletedItemRow->jml_item)->toBe(4);

    // 2. Selesai langsung dengan perubahan qty item1 -> 8 & edit racikan yang mempertahankan ID compound
    $compoundId = (int) $saved['compounds'][0]['id'];
    $ing1Id = (int) $saved['compounds'][0]['ingredients'][0]['id'];
    $ing2Id = (int) $saved['compounds'][0]['ingredients'][1]['id'];

    $completePayload = [
        'expected_version' => 2,
        'idempotency_key' => 'complete-key-1',
        'pharmacist_id' => $fx['pharmacistEmp']->id,
        'assistant_pharmacist_id' => $fx['assistantEmp']->id,
        'items' => [
            [
                'id' => $item1Id,
                'stock_log_id' => $fx['stockA']->id,
                'qty' => 8, // 8 * 500 = 4.000
                'signa' => '3 x 1 sehari',
                'usage_rule' => 'Sesudah Makan',
                'notes' => 'Verifikasi 8 tablet',
            ],
        ],
        'compounds' => [
            [
                'id' => $compoundId,
                'name' => 'Racikan Puyer Demam',
                'qty' => 10,
                'signa' => '3 x 1 sehari',
                'usage_rule' => 'Sesudah Makan',
                'notes' => 'Haluskan',
                'ingredients' => [
                    ['id' => $ing1Id, 'stock_log_id' => $fx['stockA']->id, 'qty' => 4],
                    ['id' => $ing2Id, 'stock_log_id' => $fx['stockB']->id, 'qty' => 2],
                ],
            ],
        ],
    ];

    $completed = $this->postJson("/api/v1/pharmacies/{$orderId}/complete", $completePayload)->assertOk()->json('data');
    expect($completed['status_code'])->toBe('selesai')
        ->and($completed['is_read_only'])->toBeTrue()
        ->and($completed['dispensing_status_code'])->toBe('Belum') // Penyerahan obat tetap terpisah
        ->and($completed['items'][0]['id'])->toBe($item1Id)
        ->and($completed['compounds'][0]['id'])->toBe($compoundId)
        ->and($completed['grand_total'])->toBe(8500) // 4.000 + 4.500
        ->and(StockLog::query()->find($fx['stockA']->id)->qty)->toBe(20); // Stok belum dipotong pada tahap ini

    // Retry / klik ganda Selesai dengan idempotency_key sama -> replay aman tanpa menggandakan data
    $replay = $this->postJson("/api/v1/pharmacies/{$orderId}/complete", $completePayload)->assertOk()->json('data');
    expect($replay['idempotent_replay'])->toBeTrue()
        ->and($replay['version'])->toBe(3);

    // Order selesai menolak mutasi lanjutan (walau memakai version terbaru)
    $this->putJson("/api/v1/pharmacies/{$orderId}/examination", array_merge($completePayload, [
        'expected_version' => $completed['version'],
        'client_request_id' => 'client-after-complete',
    ]))->assertUnprocessable();

    // Order kedua pada visit yang sama tetap 'order'
    expect(PrescriptionOrder::query()->find($secondOrder->id)->status_resep)->toBe('order');

    // Verifikasi hasil perhitungan Farmasi (Rp 8.500) selaras 100% dengan Billing pada transaksi yang sama
    Auth::signIn(User::factory()->create(), [Billing::MENU_LINK]);
    $billingData = $this->getJson("/api/v1/billings/{$fx['visit']->id}")->assertOk()->json('data');
    expect($billingData['verified_subtotal'])->toBe(8500);
});

it('menolak ID detail lintas order, stok agregat kurang/kedaluwarsa dengan rollback, konflik 409 versi, dan status terkunci', function () {
    $fx = seedPharmacyExamFixtures();

    Auth::signIn(User::factory()->create(), ['pemeriksaan/']);
    $orderA = $this->postJson("/api/v1/examinations/{$fx['visit']->id}/prescriptions", [
        'doctor_id' => $fx['doctor']->id,
        'items' => [
            ['type' => 'satuan', 'stock_log_id' => $fx['stockA']->id, 'medicine_id' => $fx['medA']->id, 'qty' => 5, 'signa' => '3 x 1 sehari'],
        ],
    ])->assertCreated()->json('data');
    $orderB = $this->postJson("/api/v1/examinations/{$fx['visit']->id}/prescriptions", [
        'doctor_id' => $fx['doctor']->id,
        'items' => [
            ['type' => 'satuan', 'stock_log_id' => $fx['stockB']->id, 'medicine_id' => $fx['medB']->id, 'qty' => 5, 'signa' => '2 x 1 sehari'],
        ],
    ])->assertCreated()->json('data');

    $aptA = User::factory()->create(['id_pegawai' => $fx['pharmacistEmp']->id]);
    Auth::signIn($aptA, [PrescriptionOrder::MENU_LINK]);

    // 1. Tolak ID detail milik orderB saat mengedit orderA
    $this->putJson("/api/v1/pharmacies/{$orderA['id']}/examination", [
        'expected_version' => 1,
        'pharmacist_id' => $fx['pharmacistEmp']->id,
        'items' => [
            ['id' => $orderB['items'][0]['id'], 'stock_log_id' => $fx['stockB']->id, 'qty' => 5, 'signa' => '2 x 1 sehari'],
        ],
        'compounds' => [],
    ])->assertUnprocessable();

    // 2. Tolak perubahan dokter pengirim asli & penulisan ke status/stok gagal (agregat stockA > 20 -> rollback penuh)
    $this->putJson("/api/v1/pharmacies/{$orderA['id']}/examination", [
        'expected_version' => 1,
        'pharmacist_id' => $fx['pharmacistEmp']->id,
        'items' => [
            ['id' => $orderA['items'][0]['id'], 'stock_log_id' => $fx['stockA']->id, 'qty' => 15, 'signa' => '3 x 1 sehari'],
        ],
        'compounds' => [
            [
                'name' => 'Racikan Gagal Stok',
                'qty' => 5,
                'signa' => '3 x 1 sehari',
                'ingredients' => [
                    ['stock_log_id' => $fx['stockA']->id, 'qty' => 10], // 15 + 10 = 25 > 20
                ],
            ],
        ],
    ])->assertUnprocessable();

    // Pastikan tidak ada racikan yatim / versi berubah akibat kegagalan di tengah (rollback penuh)
    expect(PrescriptionCompound::query()->count())->toBe(0)
        ->and(PharmacyExaminationState::query()->where('id_resep', $orderA['id'])->first())->toBeNull();

    // 3. Tolak batch kedaluwarsa saat menambahkan obat baru
    $this->putJson("/api/v1/pharmacies/{$orderA['id']}/examination", [
        'expected_version' => 1,
        'pharmacist_id' => $fx['pharmacistEmp']->id,
        'items' => [
            ['stock_log_id' => $fx['stockExpired']->id, 'qty' => 2, 'signa' => '2 x 1 sehari'],
        ],
        'compounds' => [],
    ])->assertUnprocessable();

    // 4. Konflik dua petugas pada detik yang sama -> HTTP 409 Conflict
    $this->putJson("/api/v1/pharmacies/{$orderA['id']}/examination", [
        'expected_version' => 1,
        'pharmacist_id' => $fx['pharmacistEmp']->id,
        'items' => [
            ['id' => $orderA['items'][0]['id'], 'stock_log_id' => $fx['stockA']->id, 'qty' => 5, 'signa' => '3 x 1 sehari'],
        ],
        'compounds' => [],
    ])->assertOk();

    $aptB = User::factory()->create(['id_pegawai' => $fx['pharmacistEmp']->id]);
    Auth::signIn($aptB, [PrescriptionOrder::MENU_LINK]);
    $this->putJson("/api/v1/pharmacies/{$orderA['id']}/examination", [
        'expected_version' => 1, // versi usang
        'pharmacist_id' => $fx['pharmacistEmp']->id,
        'items' => [
            ['id' => $orderA['items'][0]['id'], 'stock_log_id' => $fx['stockA']->id, 'qty' => 9, 'signa' => '3 x 1 sehari'],
        ],
        'compounds' => [],
    ])->assertStatus(409)->assertJsonPath('current_version', 2);

    // 5. Resep dengan penyerahan Sudah, terkunci Billing, atau status tak dikenal tidak bisa diedit
    PrescriptionOrder::query()->whereKey($orderB['id'])->update(['penyerahan_obat' => 'Sudah']);
    $deliveredRead = $this->getJson("/api/v1/pharmacies/{$orderB['id']}/examination")->assertOk()->json('data');
    expect($deliveredRead['can_edit'])->toBeFalse();
    $this->putJson("/api/v1/pharmacies/{$orderB['id']}/examination", [
        'expected_version' => 1,
        'pharmacist_id' => $fx['pharmacistEmp']->id,
        'items' => [],
        'compounds' => [],
    ])->assertUnprocessable();

    $legacyUnknown = PrescriptionOrder::create([
        'id_visit' => $fx['visit']->id,
        'dokter_pengirim' => $fx['doctor']->id,
        'status_resep' => null,
        'created_at' => '2026-12-31 09:00:00',
    ]);
    expect($this->getJson("/api/v1/pharmacies/{$legacyUnknown->id}/examination")->assertOk()->json('data.can_edit'))->toBeFalse();

    // Resep terkunci konfirmasi Billing ditolak
    BillingVisitState::create([
        'id_visit' => $fx['visit']->id,
        'bill_status' => BillingVisitState::STATUS_CONFIRMED,
    ]);
    $this->putJson("/api/v1/pharmacies/{$orderA['id']}/examination", [
        'expected_version' => 2,
        'pharmacist_id' => $fx['pharmacistEmp']->id,
        'items' => [
            ['id' => $orderA['items'][0]['id'], 'stock_log_id' => $fx['stockA']->id, 'qty' => 5, 'signa' => '3 x 1 sehari'],
        ],
        'compounds' => [],
    ])->assertUnprocessable();
});
