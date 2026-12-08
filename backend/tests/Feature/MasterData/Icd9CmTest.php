<?php

use App\Enums\DeletedMarker;
use App\Models\MasterData\Bed;
use App\Models\MasterData\Icd9Cm;
use App\Models\MasterData\MedicalProcedure;
use App\Models\MasterData\ProcedureCategory;
use App\Models\MasterData\TariffType;
use App\Models\User;
use App\Support\Editor;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Support\Auth;

function ensureIcd9RefTablesExist(): void
{
    if (! Schema::hasTable('trx_icd_9')) {
        Schema::create('trx_icd_9', function (Blueprint $table) {
            $table->integer('id', true);
            $table->integer('id_visit');
            $table->integer('id_odontogram');
            $table->integer('id_icd_9');
            $table->enum('group', ['umum', 'gigi']);
            $table->integer('status')->default(1);
            $table->timestamp('created_at')->useCurrent();
            $table->dateTime('updated_at');
            $table->dateTime('deleted_at');
            $table->integer('id_user')->nullable();
        });
    }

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
}

beforeEach(function () {
    $this->staff = User::factory()->create();
});

it('mengatur izin CRUD ICD-9 dan akses lookup bersama sesuai skenario izin', function () {
    $icd9 = Editor::actAs($this->staff->id, fn (): Icd9Cm => Icd9Cm::create([
        'kode' => '89.52',
        'nama' => 'Electrocardiogram',
        'status' => 1,
    ]));

    // Tamu -> 401
    $this->getJson(route('v1.master-data.icd9-cms.index'))->assertUnauthorized();
    $this->postJson(route('v1.master-data.icd9-cms.store'), ['code' => '87.49', 'name' => 'Chest x-ray'])->assertUnauthorized();
    $this->getJson(route('v1.lookups.icd9-cms'))->assertUnauthorized();

    // Grup tanpa izin terkait -> 403
    Auth::signIn(User::factory()->create(), [Bed::MENU_LINK]);
    $this->getJson(route('v1.master-data.icd9-cms.index'))->assertForbidden();
    $this->getJson(route('v1.master-data.icd9-cms.show', $icd9))->assertForbidden();
    $this->postJson(route('v1.master-data.icd9-cms.store'), ['code' => '87.49', 'name' => 'Chest x-ray'])->assertForbidden();
    $this->putJson(route('v1.master-data.icd9-cms.update', $icd9), ['code' => '89.52', 'name' => 'EKG'])->assertForbidden();
    $this->patchJson(route('v1.master-data.icd9-cms.status', $icd9), ['is_active' => false])->assertForbidden();
    $this->deleteJson(route('v1.master-data.icd9-cms.destroy', $icd9))->assertForbidden();
    $this->getJson(route('v1.lookups.icd9-cms'))->assertForbidden();

    // Pemakai lookup (Tindakan) -> 200 di lookup, 403 di CRUD
    Auth::signIn(User::factory()->create(), [MedicalProcedure::MENU_LINK]);
    $this->getJson(route('v1.lookups.icd9-cms'))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.code', '89.52');
    $this->getJson(route('v1.master-data.icd9-cms.index'))->assertForbidden();
    $this->getJson(route('v1.master-data.icd9-cms.show', $icd9))->assertForbidden();
    $this->postJson(route('v1.master-data.icd9-cms.store'), ['code' => '87.49', 'name' => 'Chest x-ray'])->assertForbidden();
    $this->putJson(route('v1.master-data.icd9-cms.update', $icd9), ['code' => '89.52', 'name' => 'EKG'])->assertForbidden();
    $this->patchJson(route('v1.master-data.icd9-cms.status', $icd9), ['is_active' => false])->assertForbidden();
    $this->deleteJson(route('v1.master-data.icd9-cms.destroy', $icd9))->assertForbidden();

    // Pemilik modul ICD-9 -> 200 di CRUD dan lookup
    Auth::signIn($this->staff, [Icd9Cm::MENU_LINK]);
    $this->getJson(route('v1.master-data.icd9-cms.index'))->assertOk();
    $this->getJson(route('v1.lookups.icd9-cms'))->assertOk();
});

it('membuat, menampilkan, memperbarui, menyinkronkan kode pada tindakan, dan mengubah status ICD-9', function () {
    $procedure = Editor::actAs($this->staff->id, function (): MedicalProcedure {
        $cat = ProcedureCategory::create(['kode' => 'KON', 'nama' => 'Konsultasi', 'deskripsi' => 'Konsultasi', 'status' => 1]);
        $tt = TariffType::create(['kode' => 'UMU', 'nama' => 'Umum', 'deskripsi' => 'Umum', 'status' => 1]);

        return MedicalProcedure::create([
            'id_jenis_tarif' => $tt->id,
            'id_kategori' => $cat->id,
            'kode' => 'TDK-01',
            'nama' => 'Rekam EKG',
            'harga' => 50000,
            'status' => '1',
            'icd9_code' => '89.52',
        ]);
    });

    Auth::signIn($this->staff, [Icd9Cm::MENU_LINK]);

    $response = $this->postJson(route('v1.master-data.icd9-cms.store'), [
        'code' => ' 89.52 ',
        'name' => 'Electrocardiogram   12 lead',
        'inacbg_code' => 'U-1-01-I',
        'inacbg_name' => 'Prosedur Diagnostik Kardiologi',
        'class_1_tariff' => 1500000,
        'class_2_tariff' => 1200000,
        'class_3_tariff' => 900000,
    ]);

    $response->assertCreated()
        ->assertJsonPath('data.code', '89.52')
        ->assertJsonPath('data.name', 'Electrocardiogram 12 lead')
        ->assertJsonPath('data.inacbg_code', 'U-1-01-I')
        ->assertJsonPath('data.inacbg_name', 'Prosedur Diagnostik Kardiologi')
        ->assertJsonPath('data.class_1_tariff', 1500000)
        ->assertJsonPath('data.class_2_tariff', 1200000)
        ->assertJsonPath('data.class_3_tariff', 900000)
        ->assertJsonPath('data.is_active', true);

    $id = $response->json('data.id');
    $row = DB::table('ref_icd_9')->where('id', $id)->first();
    expect($row)->not->toBeNull()
        ->and($row->kode)->toBe('89.52')
        ->and($row->nama)->toBe('Electrocardiogram 12 lead')
        ->and((int) $row->status)->toBe(1)
        ->and($row->deleted_at)->toStartWith('0000-00-00')
        ->and((int) $row->id_user)->toBe($this->staff->id);

    DB::table('ref_icd_9')->where('id', $id)->update([
        'tarif_rawat_jalan' => 250000,
    ]);

    $this->getJson(route('v1.master-data.icd9-cms.show', $id))
        ->assertOk()
        ->assertJsonPath('data.outpatient_tariff', 250000);

    $editorTwo = User::factory()->create();
    DB::table('ref_tarif_tindakan')->where('id', $procedure->id)->update([
        'updated_at' => '2020-01-01 08:00:00',
        'id_user' => $this->staff->id,
    ]);

    // Ubah kode ICD-9 oleh user lain dan pastikan icd9_code + audit (id_user, updated_at) di ref_tarif_tindakan ikut diperbarui
    Auth::signIn($editorTwo, [Icd9Cm::MENU_LINK]);
    $this->putJson(route('v1.master-data.icd9-cms.update', $id), [
        'code' => '89.53',
        'name' => 'Vectorcardiogram (with ECG)',
        'inacbg_code' => '',
        'inacbg_name' => '',
        'class_1_tariff' => null,
        'class_2_tariff' => 1100000,
        'class_3_tariff' => '',
    ])->assertOk()
        ->assertJsonPath('data.code', '89.53')
        ->assertJsonPath('data.name', 'Vectorcardiogram (with ECG)')
        ->assertJsonPath('data.inacbg_code', null)
        ->assertJsonPath('data.class_1_tariff', null)
        ->assertJsonPath('data.class_2_tariff', 1100000)
        ->assertJsonPath('data.class_3_tariff', null)
        ->assertJsonPath('data.outpatient_tariff', 250000);

    $syncedProc = $procedure->refresh();
    expect($syncedProc->icd9_code)->toBe('89.53')
        ->and($syncedProc->id_user)->toBe($editorTwo->id)
        ->and($syncedProc->updated_at->format('Y-m-d'))->not->toBe('2020-01-01');

    // PATCH status nonaktifkan tanpa mengarsipkan baris
    $this->patchJson(route('v1.master-data.icd9-cms.status', $id), ['is_active' => false])
        ->assertOk()
        ->assertJsonPath('data.is_active', false)
        ->assertJsonPath('data.status', 0);

    expect(DB::table('ref_icd_9')->where('id', $id)->value('deleted_at'))->toStartWith('0000-00-00');
});

it('memvalidasi batas kolom, latin1, tarif, dan keunikan kode ICD-9', function () {
    Auth::signIn($this->staff, [Icd9Cm::MENU_LINK]);

    $this->postJson(route('v1.master-data.icd9-cms.store'), [
        'code' => '',
        'name' => '',
    ])->assertUnprocessable()->assertJsonValidationErrors(['code', 'name']);

    $this->postJson(route('v1.master-data.icd9-cms.store'), [
        'code' => str_repeat('9', 256),
        'name' => 'Prosedur 😀',
        'inacbg_code' => str_repeat('I', 101),
        'class_1_tariff' => -10,
        'class_2_tariff' => 16777217,
        'class_3_tariff' => 1500001,
    ])->assertUnprocessable()->assertJsonValidationErrors([
        'code',
        'name',
        'inacbg_code',
        'class_1_tariff',
        'class_2_tariff',
        'class_3_tariff',
    ]);

    $first = Editor::actAs($this->staff->id, fn (): Icd9Cm => Icd9Cm::create([
        'kode' => 'ABC-10',
        'nama' => 'Prosedur ABC',
        'status' => 1,
    ]));

    $this->postJson(route('v1.master-data.icd9-cms.store'), [
        'code' => 'abc-10',
        'name' => 'Prosedur Duplikat',
    ])->assertUnprocessable()->assertJsonValidationErrors(['code']);

    $this->deleteJson(route('v1.master-data.icd9-cms.destroy', $first))->assertNoContent();

    $this->postJson(route('v1.master-data.icd9-cms.store'), [
        'code' => 'ABC-10',
        'name' => 'Prosedur Pengganti',
    ])->assertCreated();
});

it('memeriksa dependensi transaksi dan tindakan sebelum menghapus serta mengarsipkan ICD-9', function () {
    ensureIcd9RefTablesExist();
    Auth::signIn($this->staff, [Icd9Cm::MENU_LINK]);

    $inTrxIcd9 = Editor::actAs($this->staff->id, fn (): Icd9Cm => Icd9Cm::create([
        'kode' => '99.18',
        'nama' => 'Infus elektrolit',
        'status' => 1,
    ]));

    $inTrxDiagnosa = Editor::actAs($this->staff->id, fn (): Icd9Cm => Icd9Cm::create([
        'kode' => '87.49',
        'nama' => 'Chest x-ray',
        'status' => 1,
    ]));

    $inProcedure = Editor::actAs($this->staff->id, fn (): Icd9Cm => Icd9Cm::create([
        'kode' => '99.29',
        'nama' => 'Injeksi terapeutik',
        'status' => 1,
    ]));

    $deletable = Editor::actAs($this->staff->id, fn (): Icd9Cm => Icd9Cm::create([
        'kode' => '01.01',
        'nama' => 'Cisternal puncture',
        'status' => 1,
    ]));

    DB::table('trx_icd_9')->insert([
        'id_visit' => 1,
        'id_odontogram' => 1,
        'id_icd_9' => $inTrxIcd9->id,
        'group' => 'umum',
        'status' => 1,
        'updated_at' => now()->format('Y-m-d H:i:s'),
        'deleted_at' => DeletedMarker::ZERO,
        'id_user' => $this->staff->id,
    ]);

    DB::table('trx_diagnosa')->insert([
        'id_visit' => 2,
        'id_diagnosa' => $inTrxDiagnosa->id,
        'kasus' => 'Kasus Baru',
        'group' => 'umum',
        'kategori' => 'Primer',
        'catatan' => '-',
        'status' => 1,
        'updated_at' => now()->format('Y-m-d H:i:s'),
        'deleted_at' => DeletedMarker::ZERO,
        'kodefikasi' => 'icd_9',
    ]);

    Editor::actAs($this->staff->id, function () use ($inProcedure): void {
        $cat = ProcedureCategory::create(['kode' => 'UM', 'nama' => 'Umum', 'deskripsi' => 'Umum', 'status' => 1]);
        $tt = TariffType::create(['kode' => 'UM', 'nama' => 'Umum', 'deskripsi' => 'Umum', 'status' => 1]);

        MedicalProcedure::create([
            'id_jenis_tarif' => $tt->id,
            'id_kategori' => $cat->id,
            'kode' => 'TDK-99',
            'nama' => 'Injeksi',
            'harga' => 25000,
            'status' => '1',
            'icd9_code' => $inProcedure->kode,
        ]);
    });

    // Baris milik icd_10 dengan id sama atau baris yang sudah terhapus tidak memblokir
    DB::table('trx_diagnosa')->insert([
        [
            'id_visit' => 3,
            'id_diagnosa' => $deletable->id,
            'kasus' => 'Kasus Baru',
            'group' => 'umum',
            'kategori' => 'Primer',
            'catatan' => '-',
            'status' => 1,
            'updated_at' => now()->format('Y-m-d H:i:s'),
            'deleted_at' => DeletedMarker::ZERO,
            'kodefikasi' => 'icd_10',
        ],
        [
            'id_visit' => 4,
            'id_diagnosa' => $deletable->id,
            'kasus' => 'Kasus Baru',
            'group' => 'umum',
            'kategori' => 'Primer',
            'catatan' => '-',
            'status' => 1,
            'updated_at' => now()->format('Y-m-d H:i:s'),
            'deleted_at' => now()->format('Y-m-d H:i:s'),
            'kodefikasi' => 'icd_9',
        ],
    ]);

    $this->deleteJson(route('v1.master-data.icd9-cms.destroy', $inTrxIcd9))->assertUnprocessable();
    $this->deleteJson(route('v1.master-data.icd9-cms.destroy', $inTrxDiagnosa))->assertUnprocessable();
    $this->deleteJson(route('v1.master-data.icd9-cms.destroy', $inProcedure))->assertUnprocessable();

    $this->deleteJson(route('v1.master-data.icd9-cms.destroy', $deletable))->assertNoContent();

    $archived = DB::table('ref_icd_9')->where('id', $deletable->id)->first();
    expect((int) $archived->status)->toBe(0)
        ->and($archived->deleted_at)->not->toStartWith('0000-00-00')
        ->and(Icd9Cm::query()->whereKey($deletable->id)->exists())->toBeFalse()
        ->and(Icd9Cm::query()->withDeleted()->whereKey($deletable->id)->exists())->toBeTrue();

    $this->getJson(route('v1.master-data.icd9-cms.show', $deletable->id))->assertNotFound();
});

it('mendukung daftar paginasi, pencarian, filter, query konstan, dan lookup bertahap', function () {
    Auth::signIn($this->staff, [Icd9Cm::MENU_LINK]);

    $special = Editor::actAs($this->staff->id, fn (): Icd9Cm => Icd9Cm::create([
        'kode' => '88.01',
        'nama' => 'Prosedur 100% khusus',
        'status' => 1,
    ]));

    $inactive = Editor::actAs($this->staff->id, fn (): Icd9Cm => Icd9Cm::create([
        'kode' => '99.99',
        'nama' => 'Prosedur nonaktif',
        'status' => 0,
    ]));

    foreach (range(1, 6) as $index) {
        Editor::actAs($this->staff->id, fn (): Icd9Cm => Icd9Cm::create([
            'kode' => sprintf('10.0%d', $index),
            'nama' => "Tindakan Contoh {$index}",
            'status' => 1,
        ]));
    }

    // Wildcard '%' di-escape
    $this->getJson(route('v1.master-data.icd9-cms.index', ['search' => '100%']))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $special->id);

    $this->getJson(route('v1.master-data.icd9-cms.index', ['is_active' => 'false']))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $inactive->id);

    // Query konsisten saat per_page berubah
    DB::enableQueryLog();
    $this->getJson(route('v1.master-data.icd9-cms.index', ['per_page' => 5]))->assertOk();
    $queriesPerPage5 = count(DB::getQueryLog());
    DB::flushQueryLog();
    $this->getJson(route('v1.master-data.icd9-cms.index', ['per_page' => 30]))->assertOk();
    $queriesPerPage30 = count(DB::getQueryLog());
    DB::disableQueryLog();
    expect($queriesPerPage30)->toBe($queriesPerPage5);

    // Lookup default hanya mengembalikan yang aktif dan tetap menyertakan ids terpilih saat edit
    $lookupDefault = $this->getJson(route('v1.lookups.icd9-cms'))->assertOk();
    $defaultIds = collect($lookupDefault->json('data'))->pluck('id')->all();
    expect($defaultIds)->toContain($special->id)
        ->not->toContain($inactive->id);

    $lookupWithSelected = $this->getJson(route('v1.lookups.icd9-cms', [
        'ids' => (string) $inactive->id,
    ]))->assertOk();
    $selectedIds = collect($lookupWithSelected->json('data'))->pluck('id')->all();
    expect($selectedIds)->toContain($inactive->id);
});

it('mengizinkan edit data ICD-9-CM dengan tarif legacy melebihi batas presisi FLOAT selama nominal tarif tersebut tidak diubah', function () {
    Auth::signIn($this->staff, menus: [Icd9Cm::MENU_LINK]);

    $legacyId = Editor::actAs($this->staff->id, fn (): int => Icd9Cm::create([
        'kode' => '99.91',
        'nama' => 'Prosedur Tarif Legacy',
        'tarif_kelas1' => 17000000,
        'tarif_kelas2' => 25000000,
        'status' => 1,
    ])->id);

    // PATCH hanya mengubah nama tetap sukses dan mempertahankan tarif legacy
    $this->patchJson(route('v1.master-data.icd9-cms.update', $legacyId), [
        'name' => 'Prosedur Tarif Legacy Revisi',
    ])
        ->assertOk()
        ->assertJsonPath('data.name', 'Prosedur Tarif Legacy Revisi');

    // PUT dengan seluruh payload lama yang tarifnya tidak diubah tetap sukses 200
    $this->putJson(route('v1.master-data.icd9-cms.update', $legacyId), [
        'code' => '99.91',
        'name' => 'Prosedur Tarif Legacy PUT',
        'class_1_tariff' => 17000000,
        'class_2_tariff' => 25000000,
    ])
        ->assertOk()
        ->assertJsonPath('data.name', 'Prosedur Tarif Legacy PUT');

    expect((float) DB::table('ref_icd_9')->where('id', $legacyId)->value('tarif_kelas1'))->toBe(17000000.0);

    // Mengubah tarif ke nilai baru di luar batas tetap ditolak 422
    $this->patchJson(route('v1.master-data.icd9-cms.update', $legacyId), [
        'class_1_tariff' => 16777217,
    ])->assertUnprocessable()->assertJsonValidationErrors(['class_1_tariff']);

    // Mengubah 1.234.560 menjadi 1.234.561 (selisih kecil > 6 digit signifikan) harus ditolak 422, tidak dianggap sama
    $smallDeltaId = Editor::actAs($this->staff->id, fn (): int => Icd9Cm::create([
        'kode' => '99.92',
        'nama' => 'Prosedur Selisih Kecil',
        'tarif_kelas1' => 1234560,
        'status' => 1,
    ])->id);

    $this->patchJson(route('v1.master-data.icd9-cms.update', $smallDeltaId), [
        'class_1_tariff' => 1234560,
    ])->assertOk();

    $this->patchJson(route('v1.master-data.icd9-cms.update', $smallDeltaId), [
        'class_1_tariff' => 1234561,
    ])->assertUnprocessable()->assertJsonValidationErrors(['class_1_tariff']);
});
