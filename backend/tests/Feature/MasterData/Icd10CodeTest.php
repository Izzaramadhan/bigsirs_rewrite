<?php

use App\Enums\ActiveFlag;
use App\Enums\DeletedMarker;
use App\Models\MasterData\Icd10Code;
use App\Models\User;
use App\Support\Editor;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Support\Auth;

function ensureIcd10RefTablesExist(): void
{
    if (! Schema::hasTable('trx_diagnosa')) {
        Schema::create('trx_diagnosa', function (Blueprint $table) {
            $table->integer('id', true);
            $table->integer('id_visit');
            $table->integer('id_diagnosa');
            $table->integer('id_odontogram')->nullable();
            $table->enum('kasus', ['Kasus Baru', 'Kasus Lama']);
            $table->enum('group', ['umum', 'gigi', 'ranap']);
            $table->enum('kategori', ['Primer', 'Sekunder']);
            $table->text('catatan');
            $table->integer('status')->default(1);
            $table->text('keterangan')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->dateTime('updated_at');
            $table->dateTime('deleted_at');
            $table->integer('id_user')->nullable();
            $table->enum('kodefikasi', ['icd_10', 'icd_9'])->nullable()->default('icd_10');
        });
    }

    if (! Schema::hasTable('trx_diagnosa_surveilans')) {
        Schema::create('trx_diagnosa_surveilans', function (Blueprint $table) {
            $table->integer('id', true);
            $table->integer('id_visit');
            $table->integer('id_diagnosa');
            $table->enum('kasus', ['Kasus Baru', 'Kasus Lama']);
            $table->enum('kategori', ['Primer', 'Sekunder']);
            $table->text('catatan');
            $table->enum('flag', ['Masuk', 'Akhir']);
            $table->integer('status')->default(1);
            $table->timestamp('created_at')->useCurrent();
            $table->dateTime('updated_at');
            $table->dateTime('deleted_at');
            $table->integer('id_user');
        });
    }

    if (! Schema::hasTable('trx_riwayat_penyakit')) {
        Schema::create('trx_riwayat_penyakit', function (Blueprint $table) {
            $table->integer('id', true);
            $table->integer('id_pasien');
            $table->integer('id_diagnosa');
            $table->integer('id_user');
            $table->integer('status')->default(1);
            $table->timestamp('created_at')->useCurrent();
            $table->dateTime('updated_at');
            $table->dateTime('deleted_at');
        });
    }
}

beforeEach(function () {
    $this->staff = User::factory()->create();
});

it('mengatur izin CRUD ICD-10 dan endpoint lookup', function () {
    $icd10 = Editor::actAs($this->staff->id, fn (): Icd10Code => Icd10Code::create([
        'code' => 'A09',
        'nama' => 'Diare akut',
        'status' => ActiveFlag::Active,
    ]));

    // Tamu -> 401
    $this->getJson(route('v1.master-data.icd10.index'))->assertUnauthorized();
    $this->postJson(route('v1.master-data.icd10.store'), ['code' => 'A01', 'name' => 'Tifoid'])->assertUnauthorized();
    $this->getJson(route('v1.lookups.icd10-codes'))->assertUnauthorized();

    // Tanpa menu -> 403
    Auth::signIn($this->staff, []);
    $this->getJson(route('v1.master-data.icd10.index'))->assertForbidden();
    $this->getJson(route('v1.master-data.icd10.show', $icd10))->assertForbidden();
    $this->postJson(route('v1.master-data.icd10.store'), ['code' => 'A01', 'name' => 'Tifoid'])->assertForbidden();
    $this->putJson(route('v1.master-data.icd10.update', $icd10), ['code' => 'A09', 'name' => 'Diare'])->assertForbidden();
    $this->patchJson(route('v1.master-data.icd10.status', $icd10), ['is_active' => false])->assertForbidden();
    $this->deleteJson(route('v1.master-data.icd10.destroy', $icd10))->assertForbidden();
    $this->getJson(route('v1.lookups.icd10-codes'))->assertForbidden();

    // Dengan menu ICD-10 -> 200
    Auth::signIn($this->staff, [Icd10Code::MENU_LINK]);
    $this->getJson(route('v1.master-data.icd10.index'))->assertOk();
    $this->getJson(route('v1.lookups.icd10-codes'))->assertOk();
});

it('membuat, menampilkan, memperbarui, dan mengubah status ICD-10 serta memelihara kolom SIMRS lama', function () {
    Auth::signIn($this->staff, [Icd10Code::MENU_LINK]);

    $response = $this->postJson(route('v1.master-data.icd10.store'), [
        'code' => ' Z94.4 ',
        'name' => 'Diare   dan gastroenteritis',
        'english_name' => 'Diarrhoea and gastroenteritis',
        'description' => 'Infeksi saluran cerna akut',
        'is_medical_history' => true,
        'inacbg_code' => 'K-4-17-I',
        'inacbg_name' => 'Penyakit saluran cerna ringan',
        'class_1_tariff' => 3500000,
        'class_2_tariff' => 2900000,
        'class_3_tariff' => 2400000,
    ]);

    $response->assertCreated()
        ->assertJsonPath('data.code', 'Z94.4')
        ->assertJsonPath('data.code_root', 'Z94')
        ->assertJsonPath('data.name', 'Diare dan gastroenteritis')
        ->assertJsonPath('data.english_name', 'Diarrhoea and gastroenteritis')
        ->assertJsonPath('data.description', 'Infeksi saluran cerna akut')
        ->assertJsonPath('data.is_medical_history', true)
        ->assertJsonPath('data.inacbg_code', 'K-4-17-I')
        ->assertJsonPath('data.inacbg_name', 'Penyakit saluran cerna ringan')
        ->assertJsonPath('data.class_1_tariff', 3500000)
        ->assertJsonPath('data.class_2_tariff', 2900000)
        ->assertJsonPath('data.class_3_tariff', 2400000)
        ->assertJsonPath('data.is_active', true);

    $id = $response->json('data.id');
    $row = DB::table('ref_diagnosa')->where('id', $id)->first();
    expect($row)->not->toBeNull()
        ->and($row->code)->toBe('Z94.4')
        ->and($row->code_root)->toBe('Z94')
        ->and($row->nama)->toBe('Diare dan gastroenteritis')
        ->and($row->riwayat_penyakit)->toBe('1')
        ->and($row->status)->toBe('1')
        ->and($row->deleted_at)->toStartWith('0000-00-00')
        ->and((int) $row->id_user)->toBe($this->staff->id);

    // Simulasikan kolom integrasi/lama yang tidak dikirim oleh UI
    DB::table('ref_diagnosa')->where('id', $id)->update([
        'code_root' => 'Z96',
        'code' => 'Z96.1',
        'ihs_id' => 'ihs-icd10-z961',
        'tarif_rawat_jalan' => 175000,
    ]);

    $this->getJson(route('v1.master-data.icd10.show', $id))
        ->assertOk()
        ->assertJsonPath('data.code', 'Z96.1')
        ->assertJsonPath('data.code_root', 'Z96')
        ->assertJsonPath('data.outpatient_tariff', 175000);

    // Perbarui kode -> code_root ikut turun dari kode baru, sedangkan kolom integrasi lain tetap utuh
    $this->putJson(route('v1.master-data.icd10.update', $id), [
        'code' => 'Z97.1',
        'name' => 'Gastroenteritis akut',
        'english_name' => '',
        'description' => '',
        'is_medical_history' => false,
        'inacbg_code' => '',
        'inacbg_name' => '',
        'class_1_tariff' => null,
        'class_2_tariff' => 2800000,
        'class_3_tariff' => '',
    ])->assertOk()
        ->assertJsonPath('data.code', 'Z97.1')
        ->assertJsonPath('data.code_root', 'Z97')
        ->assertJsonPath('data.name', 'Gastroenteritis akut')
        ->assertJsonPath('data.english_name', null)
        ->assertJsonPath('data.description', null)
        ->assertJsonPath('data.is_medical_history', false)
        ->assertJsonPath('data.inacbg_code', null)
        ->assertJsonPath('data.class_1_tariff', null)
        ->assertJsonPath('data.class_2_tariff', 2800000)
        ->assertJsonPath('data.class_3_tariff', null)
        ->assertJsonPath('data.outpatient_tariff', 175000);

    expect(DB::table('ref_diagnosa')->where('id', $id)->value('ihs_id'))->toBe('ihs-icd10-z961');

    // PATCH status nonaktifkan tanpa mengubah code_root ataupun mengarsipkan baris
    $this->patchJson(route('v1.master-data.icd10.status', $id), ['is_active' => false])
        ->assertOk()
        ->assertJsonPath('data.code_root', 'Z97')
        ->assertJsonPath('data.is_active', false)
        ->assertJsonPath('data.status', '0');

    expect(DB::table('ref_diagnosa')->where('id', $id)->value('deleted_at'))->toStartWith('0000-00-00');
    $this->getJson(route('v1.master-data.icd10.show', $id))->assertOk();
});

it('memvalidasi panjang kolom SIMRS, latin1, angka tarif, dan keunikan kode ICD-10', function () {
    Auth::signIn($this->staff, [Icd10Code::MENU_LINK]);

    // Input kosong -> 422
    $this->postJson(route('v1.master-data.icd10.store'), [
        'code' => '',
        'name' => '',
    ])->assertUnprocessable()->assertJsonValidationErrors(['code', 'name']);

    // Melebihi panjang kolom MySQL dan karakter non-latin1 serta tarif negatif -> 422
    $this->postJson(route('v1.master-data.icd10.store'), [
        'code' => str_repeat('A', 12),
        'name' => str_repeat('N', 51),
        'english_name' => str_repeat('E', 51),
        'description' => str_repeat('D', 101),
        'inacbg_code' => str_repeat('I', 101),
        'class_1_tariff' => -1,
    ])->assertUnprocessable()->assertJsonValidationErrors([
        'code',
        'name',
        'english_name',
        'description',
        'inacbg_code',
        'class_1_tariff',
    ]);

    $this->postJson(route('v1.master-data.icd10.store'), [
        'code' => 'A01',
        'name' => 'Demam 😀',
    ])->assertUnprocessable()->assertJsonValidationErrors(['name']);

    // Nominal tarif melebihi presisi 6 digit signifikan / batas FLOAT (16.777.200) ditolak 422
    $this->postJson(route('v1.master-data.icd10.store'), [
        'code' => 'A02',
        'name' => 'Salmonelosis',
        'class_1_tariff' => 16777217,
        'class_2_tariff' => 16777216,
        'class_3_tariff' => 1500001,
    ])->assertUnprocessable()->assertJsonValidationErrors([
        'class_1_tariff',
        'class_2_tariff',
        'class_3_tariff',
    ]);

    $this->postJson(route('v1.master-data.icd10.store'), [
        'code' => 'A02',
        'name' => 'Salmonelosis',
        'class_1_tariff' => 16777200,
        'class_2_tariff' => 999999,
        'class_3_tariff' => 3500000,
    ])->assertCreated()
        ->assertJsonPath('data.class_1_tariff', 16777200)
        ->assertJsonPath('data.class_2_tariff', 999999)
        ->assertJsonPath('data.class_3_tariff', 3500000);

    // Kode unik case-insensitive pada baris non-arsip
    $first = Editor::actAs($this->staff->id, fn (): Icd10Code => Icd10Code::create([
        'code' => 'J06.9',
        'nama' => 'ISPA akut',
        'status' => ActiveFlag::Active,
    ]));

    $this->postJson(route('v1.master-data.icd10.store'), [
        'code' => 'j06.9',
        'name' => 'ISPA lain',
    ])->assertUnprocessable()->assertJsonValidationErrors(['code']);

    // Arsipkan lalu pakai ulang kode yang sama
    $this->deleteJson(route('v1.master-data.icd10.destroy', $first))->assertNoContent();

    $this->postJson(route('v1.master-data.icd10.store'), [
        'code' => 'J06.9',
        'name' => 'ISPA pengganti',
    ])->assertCreated();
});

it('memeriksa dependensi transaksi sebelum menghapus dan mengarsipkan ICD-10', function () {
    ensureIcd10RefTablesExist();
    Auth::signIn($this->staff, [Icd10Code::MENU_LINK]);

    $inDiagnosis = Editor::actAs($this->staff->id, fn (): Icd10Code => Icd10Code::create([
        'code' => 'E11.9',
        'nama' => 'Diabetes melitus',
        'status' => ActiveFlag::Active,
    ]));

    $inSurveillance = Editor::actAs($this->staff->id, fn (): Icd10Code => Icd10Code::create([
        'code' => 'A91',
        'nama' => 'Demam berdarah dengue',
        'status' => ActiveFlag::Active,
    ]));

    $inHistory = Editor::actAs($this->staff->id, fn (): Icd10Code => Icd10Code::create([
        'code' => 'I10',
        'nama' => 'Hipertensi esensial',
        'status' => ActiveFlag::Active,
    ]));

    $deletableAfterIcd9 = Editor::actAs($this->staff->id, fn (): Icd10Code => Icd10Code::create([
        'code' => 'Z00.0',
        'nama' => 'Pemeriksaan umum',
        'status' => ActiveFlag::Active,
    ]));

    DB::table('trx_diagnosa')->insert([
        'id_visit' => 1,
        'id_diagnosa' => $inDiagnosis->id,
        'kasus' => 'Kasus Baru',
        'group' => 'umum',
        'kategori' => 'Primer',
        'catatan' => '-',
        'status' => 1,
        'updated_at' => now()->format('Y-m-d H:i:s'),
        'deleted_at' => DeletedMarker::ZERO,
        'kodefikasi' => 'icd_10',
    ]);

    DB::table('trx_diagnosa_surveilans')->insert([
        'id_visit' => 2,
        'id_diagnosa' => $inSurveillance->id,
        'kasus' => 'Kasus Baru',
        'kategori' => 'Primer',
        'catatan' => '-',
        'flag' => 'Masuk',
        'status' => 1,
        'updated_at' => now()->format('Y-m-d H:i:s'),
        'deleted_at' => DeletedMarker::ZERO,
        'id_user' => $this->staff->id,
    ]);

    DB::table('trx_riwayat_penyakit')->insert([
        'id_pasien' => 10,
        'id_diagnosa' => $inHistory->id,
        'id_user' => $this->staff->id,
        'status' => 1,
        'updated_at' => now()->format('Y-m-d H:i:s'),
        'deleted_at' => DeletedMarker::ZERO,
    ]);

    // Baris trx_diagnosa milik icd_9 dengan id sama + baris sudah dihapus tidak memblokir
    DB::table('trx_diagnosa')->insert([
        [
            'id_visit' => 3,
            'id_diagnosa' => $deletableAfterIcd9->id,
            'kasus' => 'Kasus Baru',
            'group' => 'umum',
            'kategori' => 'Primer',
            'catatan' => '-',
            'status' => 1,
            'updated_at' => now()->format('Y-m-d H:i:s'),
            'deleted_at' => DeletedMarker::ZERO,
            'kodefikasi' => 'icd_9',
        ],
        [
            'id_visit' => 4,
            'id_diagnosa' => $deletableAfterIcd9->id,
            'kasus' => 'Kasus Baru',
            'group' => 'umum',
            'kategori' => 'Primer',
            'catatan' => '-',
            'status' => 1,
            'updated_at' => now()->format('Y-m-d H:i:s'),
            'deleted_at' => now()->format('Y-m-d H:i:s'),
            'kodefikasi' => 'icd_10',
        ],
    ]);

    $this->deleteJson(route('v1.master-data.icd10.destroy', $inDiagnosis))->assertUnprocessable();
    $this->deleteJson(route('v1.master-data.icd10.destroy', $inSurveillance))->assertUnprocessable();
    $this->deleteJson(route('v1.master-data.icd10.destroy', $inHistory))->assertUnprocessable();

    $this->deleteJson(route('v1.master-data.icd10.destroy', $deletableAfterIcd9))->assertNoContent();

    $archived = DB::table('ref_diagnosa')->where('id', $deletableAfterIcd9->id)->first();
    expect($archived->status)->toBe('0')
        ->and($archived->deleted_at)->not->toStartWith('0000-00-00')
        ->and(Icd10Code::query()->whereKey($deletableAfterIcd9->id)->exists())->toBeFalse()
        ->and(Icd10Code::query()->withArchived()->whereKey($deletableAfterIcd9->id)->exists())->toBeTrue();

    $this->getJson(route('v1.master-data.icd10.show', $deletableAfterIcd9->id))->assertNotFound();
});

it('membaca baris legacy dengan deleted_at timestamp non-nol selama status aktif dan mendukung daftar serta lookup', function () {
    Auth::signIn($this->staff, [Icd10Code::MENU_LINK]);

    $legacyActiveId = DB::table('ref_diagnosa')->insertGetId([
        'code' => 'K35.8',
        'nama' => 'Apendisitis akut 100% lain',
        'nama_en' => 'Acute appendicitis',
        'deskripsi' => 'Baris bawaan SIMRS',
        'riwayat_penyakit' => '0',
        'status' => '1',
        'created_at' => '2024-01-01 08:00:00',
        'updated_at' => '2024-01-01 08:00:00',
        'deleted_at' => '2024-01-01 08:00:00',
        'kode_inacbg' => 'K-1-13-I',
    ]);

    $inactive = Editor::actAs($this->staff->id, fn (): Icd10Code => Icd10Code::create([
        'code' => 'Z99.9',
        'nama' => 'Nonaktif non-arsip',
        'riwayat_penyakit' => ActiveFlag::Active,
        'status' => ActiveFlag::Inactive,
    ]));

    foreach (range(1, 6) as $index) {
        Editor::actAs($this->staff->id, fn (): Icd10Code => Icd10Code::create([
            'code' => sprintf('B0%d', $index),
            'nama' => "Diagnosa Contoh {$index}",
            'status' => ActiveFlag::Active,
        ]));
    }

    // Pencarian mengandung wildcard '%' tidak menjadi wildcard bebas
    $this->getJson(route('v1.master-data.icd10.index', ['search' => '100%']))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $legacyActiveId);

    // Filter is_active dan is_medical_history
    $this->getJson(route('v1.master-data.icd10.index', [
        'is_active' => 'false',
        'is_medical_history' => 'true',
    ]))->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $inactive->id);

    // Jumlah query konsisten saat per_page berubah
    DB::enableQueryLog();
    $this->getJson(route('v1.master-data.icd10.index', ['per_page' => 5]))->assertOk();
    $queriesPerPage5 = count(DB::getQueryLog());
    DB::flushQueryLog();
    $this->getJson(route('v1.master-data.icd10.index', ['per_page' => 30]))->assertOk();
    $queriesPerPage30 = count(DB::getQueryLog());
    DB::disableQueryLog();
    expect($queriesPerPage30)->toBe($queriesPerPage5);

    // Endpoint lookup default hanya mengembalikan yang aktif (termasuk legacy active) dan tetap mengembalikan ids terpilih
    $lookupDefault = $this->getJson(route('v1.lookups.icd10-codes'))->assertOk();
    $defaultIds = collect($lookupDefault->json('data'))->pluck('id')->all();
    expect($defaultIds)->toContain($legacyActiveId)
        ->not->toContain($inactive->id);

    $lookupWithSelected = $this->getJson(route('v1.lookups.icd10-codes', [
        'ids' => (string) $inactive->id,
    ]))->assertOk();
    $selectedIds = collect($lookupWithSelected->json('data'))->pluck('id')->all();
    expect($selectedIds)->toContain($inactive->id);

    // Nonaktifkan baris legacy bertanggal deleted_at tetap terbaca, bisa diaktifkan kembali, dan tetap mencegah duplikat kode
    $this->patchJson(route('v1.master-data.icd10.status', $legacyActiveId), ['is_active' => false])
        ->assertOk()
        ->assertJsonPath('data.is_active', false);

    expect(DB::table('ref_diagnosa')->where('id', $legacyActiveId)->value('deleted_at'))->toStartWith('0000-00-00');

    $this->getJson(route('v1.master-data.icd10.show', $legacyActiveId))
        ->assertOk()
        ->assertJsonPath('data.is_active', false);

    $this->postJson(route('v1.master-data.icd10.store'), [
        'code' => 'K35.8',
        'name' => 'Duplikat kode nonaktif',
    ])->assertUnprocessable()->assertJsonValidationErrors(['code']);

    $this->patchJson(route('v1.master-data.icd10.status', $legacyActiveId), ['is_active' => true])
        ->assertOk()
        ->assertJsonPath('data.is_active', true);
});

it('mengizinkan edit data ICD-10 dengan tarif legacy melebihi batas presisi FLOAT selama nominal tarif tersebut tidak diubah', function () {
    Auth::signIn($this->staff, menus: [Icd10Code::MENU_LINK]);

    $legacyId = DB::table('ref_diagnosa')->insertGetId([
        'code' => 'Z99.1',
        'code_root' => 'Z99',
        'nama' => 'Diagnosa Tarif Legacy',
        'tarif_kelas1' => 17000000,
        'tarif_kelas2' => 25000000,
        'status' => ActiveFlag::Active->value,
    ]);

    // PATCH hanya mengubah nama tetap sukses dan mempertahankan tarif legacy
    $this->patchJson(route('v1.master-data.icd10.update', $legacyId), [
        'name' => 'Diagnosa Tarif Legacy Revisi',
    ])
        ->assertOk()
        ->assertJsonPath('data.name', 'Diagnosa Tarif Legacy Revisi');

    // PUT dengan seluruh payload lama yang tarifnya tidak diubah tetap sukses 200
    $this->putJson(route('v1.master-data.icd10.update', $legacyId), [
        'code' => 'Z99.1',
        'name' => 'Diagnosa Tarif Legacy PUT',
        'class_1_tariff' => 17000000,
        'class_2_tariff' => 25000000,
    ])
        ->assertOk()
        ->assertJsonPath('data.name', 'Diagnosa Tarif Legacy PUT');

    expect((float) DB::table('ref_diagnosa')->where('id', $legacyId)->value('tarif_kelas1'))->toBe(17000000.0);

    // Mengubah tarif ke nilai baru di luar batas tetap ditolak 422
    $this->patchJson(route('v1.master-data.icd10.update', $legacyId), [
        'class_1_tariff' => 16777217,
    ])->assertUnprocessable()->assertJsonValidationErrors(['class_1_tariff']);

    // Mengubah 1.234.560 menjadi 1.234.561 (selisih kecil > 6 digit signifikan) harus ditolak 422, tidak dianggap sama
    $smallDeltaId = DB::table('ref_diagnosa')->insertGetId([
        'code' => 'Z99.2',
        'code_root' => 'Z99',
        'nama' => 'Diagnosa Selisih Kecil',
        'tarif_kelas1' => 1234560,
        'status' => ActiveFlag::Active->value,
    ]);

    $this->patchJson(route('v1.master-data.icd10.update', $smallDeltaId), [
        'class_1_tariff' => 1234560,
    ])->assertOk();

    $this->patchJson(route('v1.master-data.icd10.update', $smallDeltaId), [
        'class_1_tariff' => 1234561,
    ])->assertUnprocessable()->assertJsonValidationErrors(['class_1_tariff']);
});
