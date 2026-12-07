<?php

use App\Enums\DeletedMarker;
use App\Models\MasterData\District;
use App\Models\MasterData\MedicationSigna;
use App\Models\User;
use App\Support\Editor;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Support\Auth;

beforeEach(function () {
    $this->staff = User::factory()->create();
});

it('mengatur izin CRUD Signa Obat dan endpoint lookup berdasarkan izin menu', function () {
    $this->getJson(route('v1.master-data.medication-signas.index'))->assertUnauthorized();
    $this->postJson(route('v1.master-data.medication-signas.store'), [])->assertUnauthorized();
    $this->getJson(route('v1.lookups.medication-signas'))->assertUnauthorized();

    Auth::signIn(User::factory()->create(), menus: [District::MENU_LINK]);
    $this->getJson(route('v1.master-data.medication-signas.index'))->assertForbidden();
    $this->postJson(route('v1.master-data.medication-signas.store'), [])->assertForbidden();
    $this->getJson(route('v1.lookups.medication-signas'))->assertForbidden();

    $signa = Editor::actAs($this->staff->id, fn (): MedicationSigna => MedicationSigna::create([
        'nama' => '3x sehari 1 Tablet/Kapsul',
        'status' => 1,
    ]));

    Auth::signIn($this->staff, menus: [MedicationSigna::MENU_LINK]);
    $this->getJson(route('v1.master-data.medication-signas.index'))->assertOk()->assertJsonCount(1, 'data');
    $this->getJson(route('v1.master-data.medication-signas.show', $signa))
        ->assertOk()
        ->assertJsonPath('data.name', '3x sehari 1 Tablet/Kapsul')
        ->assertJsonPath('data.is_active', true)
        ->assertJsonPath('data.status', 1);
    $this->getJson(route('v1.lookups.medication-signas'))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.name', '3x sehari 1 Tablet/Kapsul');
});

it('menambah, membaca, memperbarui, menangani penanda data lama, memfilter, dan mempaginasi lookup signa obat', function () {
    Auth::signIn($this->staff, menus: [MedicationSigna::MENU_LINK]);

    $created = $this->postJson(route('v1.master-data.medication-signas.store'), [
        'name' => ' 3 x 1 sehari sesudah makan ',
    ])
        ->assertCreated()
        ->assertJsonPath('data.name', '3 x 1 sehari sesudah makan')
        ->assertJsonPath('data.is_active', true)
        ->assertJsonPath('data.status', 1);

    $signaId = $created->json('data.id');

    $this->assertDatabaseHas('ref_signa', [
        'id' => $signaId,
        'nama' => '3 x 1 sehari sesudah makan',
        'status' => 1,
        'deleted_at' => DeletedMarker::ZERO,
        'id_user' => $this->staff->id,
    ]);

    // Data historis dump lama: deleted_at NULL, updated_at '', status NULL tetap terbaca aman
    $legacyNullId = DB::table('ref_signa')->insertGetId([
        'nama' => 'Inap',
        'status' => null,
        'created_at' => null,
        'updated_at' => '',
        'deleted_at' => null,
        'id_user' => $this->staff->id,
    ]);

    $this->getJson(route('v1.master-data.medication-signas.show', $legacyNullId))
        ->assertOk()
        ->assertJsonPath('data.name', 'Inap')
        ->assertJsonPath('data.is_active', false)
        ->assertJsonPath('data.updated_at', null);

    // Tambah dengan status Nonaktif + PATCH parsial nama / status
    $minimalId = $this->postJson(route('v1.master-data.medication-signas.store'), [
        'name' => 'Signa Arsip',
        'is_active' => false,
    ])
        ->assertCreated()
        ->assertJsonPath('data.is_active', false)
        ->assertJsonPath('data.status', 0)
        ->json('data.id');

    $this->patchJson(route('v1.master-data.medication-signas.update', $signaId), [
        'name' => '3 x 1 sehari sebelum makan',
    ])
        ->assertOk()
        ->assertJsonPath('data.name', '3 x 1 sehari sebelum makan')
        ->assertJsonPath('data.is_active', true);

    $this->patchJson(route('v1.master-data.medication-signas.status', $signaId), ['is_active' => false])
        ->assertOk()
        ->assertJsonPath('data.is_active', false)
        ->assertJsonPath('data.status', 0);

    $this->patchJson(route('v1.master-data.medication-signas.status', $signaId), ['is_active' => true])
        ->assertOk()
        ->assertJsonPath('data.is_active', true)
        ->assertJsonPath('data.status', 1);

    // Pencarian literal wildcard '%' & filter is_active
    $percentId = $this->postJson(route('v1.master-data.medication-signas.store'), [
        'name' => 'Kumur larutan 100%',
    ])->assertCreated()->json('data.id');

    $this->getJson(route('v1.master-data.medication-signas.index', ['search' => '%']))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $percentId);

    $this->getJson(route('v1.master-data.medication-signas.index', ['is_active' => 'false']))
        ->assertOk()
        ->assertJsonCount(2, 'data');

    // Lookup paginasi & inklusi ID nonaktif yang sedang terpilih
    Editor::actAs($this->staff->id, fn (): MedicationSigna => MedicationSigna::create(['nama' => '1 x 1 malam', 'status' => 1]));

    $this->getJson(route('v1.lookups.medication-signas', ['per_page' => 2]))
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('meta.total', 3)
        ->assertJsonPath('meta.last_page', 2);

    $this->getJson(route('v1.lookups.medication-signas', ['is_active' => 'true', 'ids' => (string) $minimalId]))
        ->assertOk()
        ->assertJsonCount(4, 'data')
        ->assertJsonFragment(['id' => $minimalId, 'is_active' => false]);
});

it('memvalidasi batas panjang, karakter BMP utf8, keunikan nama, dan pemakaian ulang setelah arsip', function () {
    Auth::signIn($this->staff, menus: [MedicationSigna::MENU_LINK]);

    $this->postJson(route('v1.master-data.medication-signas.store'), [
        'name' => str_repeat('a', 256),
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['name']);

    // Karakter non-BMP (4-byte UTF-8) ditolak pada tabel CHARSET=utf8
    $this->postJson(route('v1.master-data.medication-signas.store'), [
        'name' => '3x1 💊',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['name']);

    // Karakter BMP UTF-8 diterima
    $firstId = $this->postJson(route('v1.master-data.medication-signas.store'), [
        'name' => '3x sehari ≥ 1 sendok takar',
    ])->assertCreated()->json('data.id');

    // Duplikasi case-insensitive ditolak
    $this->postJson(route('v1.master-data.medication-signas.store'), [
        'name' => '3X SEHARI ≥ 1 SENDOK TAKAR',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['name']);

    // Update baris sendiri diterima
    $this->putJson(route('v1.master-data.medication-signas.update', $firstId), [
        'name' => '3x sehari >= 1 sendok takar',
        'is_active' => true,
    ])
        ->assertOk()
        ->assertJsonPath('data.name', '3x sehari >= 1 sendok takar');

    // Setelah arsip, nama dapat dipakai ulang
    $this->deleteJson(route('v1.master-data.medication-signas.destroy', $firstId))->assertNoContent();
    $this->getJson(route('v1.master-data.medication-signas.show', $firstId))->assertNotFound();

    $this->postJson(route('v1.master-data.medication-signas.store'), [
        'name' => '3x sehari >= 1 sendok takar',
    ])->assertCreated();
});

it('menjaga query daftar konstan dan menolak arsip jika signa masih dipakai pada resep aktif', function () {
    Auth::signIn($this->staff, menus: [MedicationSigna::MENU_LINK]);

    for ($i = 1; $i <= 5; $i++) {
        Editor::actAs($this->staff->id, fn (): MedicationSigna => MedicationSigna::create([
            'nama' => sprintf('%dx1 sehari', $i),
            'status' => 1,
        ]));
    }

    $countQueries = function (int $perPage): int {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->getJson(route('v1.master-data.medication-signas.index', ['per_page' => $perPage]))->assertOk();
        $count = count(DB::getQueryLog());
        DB::disableQueryLog();

        return $count;
    };

    expect($countQueries(2))->toBe($countQueries(10));

    $signa = MedicationSigna::query()->orderBy('id')->firstOrFail();

    $createdRacikan = ! Schema::hasTable('trx_racikan');
    if ($createdRacikan) {
        Schema::create('trx_racikan', function (Blueprint $table): void {
            $table->integer('id', true);
            $table->string('name', 255);
            $table->string('signa', 100)->nullable();
            $table->text('catatan');
            $table->text('keterangan');
            $table->dateTime('deleted_at')->nullable();
        });
    }

    $createdResepDetail = ! Schema::hasTable('trx_resep_detail');
    if ($createdResepDetail) {
        Schema::create('trx_resep_detail', function (Blueprint $table): void {
            $table->integer('id', true);
            $table->integer('id_resep');
            $table->integer('id_lgs_log_stok');
            $table->string('signa', 100)->nullable();
            $table->text('catatan');
            $table->text('keterangan');
            $table->dateTime('deleted_at')->nullable();
        });
    }

    $createdSurveilans = ! Schema::hasTable('trx_resep_surveilans');
    if ($createdSurveilans) {
        Schema::create('trx_resep_surveilans', function (Blueprint $table): void {
            $table->integer('id', true);
            $table->integer('no_rm')->default(1);
            $table->integer('id_visit')->default(1);
            $table->integer('id_obat');
            $table->decimal('jml_item', 10, 0)->default(1);
            $table->decimal('jml_item_farmasi', 10, 0)->default(1);
            $table->string('signa', 100)->default('3x1');
            $table->text('catatan');
            $table->enum('cek_farmasi', ['0', '1'])->default('0');
            $table->date('tgl_mulai_pemberian')->default('2026-01-01');
            $table->date('tgl_selesai_pemberian')->default('2026-01-02');
            $table->string('dosis_obat', 100)->default('500mg');
            $table->dateTime('updated_at')->default(DeletedMarker::ZERO);
            $table->dateTime('deleted_at')->default(DeletedMarker::ZERO);
            $table->integer('id_user')->default(1);
        });
    }

    $now = now()->format('Y-m-d H:i:s');

    try {
        $racikanId = DB::table('trx_racikan')->insertGetId([
            'name' => 'Racikan Demo',
            'signa' => strtoupper((string) $signa->nama),
            'catatan' => '-',
            'keterangan' => '-',
            'deleted_at' => null,
        ]);

        $this->deleteJson(route('v1.master-data.medication-signas.destroy', $signa))
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Signa obat tidak dapat dihapus karena sedang digunakan dalam resep aktif.');

        DB::table('trx_racikan')->where('id', $racikanId)->update(['deleted_at' => $now]);

        $resepDetailId = DB::table('trx_resep_detail')->insertGetId([
            'id_resep' => 1,
            'id_lgs_log_stok' => 1,
            'signa' => ' '.strtolower((string) $signa->nama).' ',
            'catatan' => '-',
            'keterangan' => '-',
            'deleted_at' => null,
        ]);

        $this->deleteJson(route('v1.master-data.medication-signas.destroy', $signa))
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Signa obat tidak dapat dihapus karena sedang digunakan dalam resep aktif.');

        DB::table('trx_resep_detail')->where('id', $resepDetailId)->update(['deleted_at' => $now]);

        $surveilansId = DB::table('trx_resep_surveilans')->insertGetId([
            'no_rm' => 1,
            'id_visit' => 1,
            'id_obat' => 1,
            'jml_item' => 1,
            'jml_item_farmasi' => 1,
            'signa' => (string) $signa->nama,
            'catatan' => '-',
            'cek_farmasi' => '0',
            'tgl_mulai_pemberian' => '2026-01-01',
            'tgl_selesai_pemberian' => '2026-01-02',
            'dosis_obat' => '500mg',
            'updated_at' => $now,
            'deleted_at' => DeletedMarker::ZERO,
            'id_user' => $this->staff->id,
        ]);

        $this->deleteJson(route('v1.master-data.medication-signas.destroy', $signa))
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Signa obat tidak dapat dihapus karena sedang digunakan dalam resep aktif.');

        DB::table('trx_resep_surveilans')->where('id', $surveilansId)->update(['deleted_at' => $now]);

        $this->deleteJson(route('v1.master-data.medication-signas.destroy', $signa))->assertNoContent();
        expect(MedicationSigna::query()->find($signa->id))->toBeNull()
            ->and(MedicationSigna::query()->withDeleted()->find($signa->id)?->status)->toBe(0);
    } finally {
        if ($createdSurveilans) {
            Schema::dropIfExists('trx_resep_surveilans');
        }
        if ($createdResepDetail) {
            Schema::dropIfExists('trx_resep_detail');
        }
        if ($createdRacikan) {
            Schema::dropIfExists('trx_racikan');
        }
    }
});
