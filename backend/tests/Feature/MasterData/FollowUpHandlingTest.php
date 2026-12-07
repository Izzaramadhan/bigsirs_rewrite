<?php

use App\Enums\DeletedMarker;
use App\Models\MasterData\Bed;
use App\Models\MasterData\FollowUpHandling;
use App\Models\User;
use App\Support\Editor;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Support\Auth;

function ensureFollowUpHandlingRefTablesExist(): void
{
    if (! Schema::hasTable('trx_visit')) {
        Schema::create('trx_visit', function (Blueprint $table) {
            $table->integer('id', true);
            $table->integer('id_admisi')->default(1);
            $table->integer('id_poliklinik')->nullable();
            $table->enum('order_visum', ['ya', 'tidak'])->default('tidak');
            $table->string('rujukan_internal', 50)->default('');
            $table->integer('id_poliklinik_previous')->default(0);
            $table->integer('id_dokter')->default(1);
            $table->integer('id_perawat')->default(1);
            $table->integer('id_user_triase')->default(1);
            $table->integer('id_dpjp_residen')->default(0);
            $table->integer('id_penanganan_lanjutan')->nullable();
            $table->integer('status')->default(1);
            $table->dateTime('created_at')->useCurrent();
            $table->dateTime('updated_at');
            $table->dateTime('deleted_at');
        });
    }
}

beforeEach(function () {
    $this->staff = User::factory()->create();
});

it('mengatur izin CRUD Penanganan Lanjutan dan endpoint lookup', function () {
    $handling = Editor::actAs($this->staff->id, fn (): FollowUpHandling => FollowUpHandling::create([
        'nama' => 'Sembuh',
        'status' => 1,
    ]));

    // Tamu -> 401
    $this->getJson(route('v1.master-data.follow-up-handlings.index'))->assertUnauthorized();
    $this->postJson(route('v1.master-data.follow-up-handlings.store'), ['name' => 'Kontrol'])->assertUnauthorized();
    $this->getJson(route('v1.lookups.follow-up-handlings'))->assertUnauthorized();

    // Tanpa izin menu -> 403
    Auth::signIn(User::factory()->create(), [Bed::MENU_LINK]);
    $this->getJson(route('v1.master-data.follow-up-handlings.index'))->assertForbidden();
    $this->getJson(route('v1.master-data.follow-up-handlings.show', $handling))->assertForbidden();
    $this->postJson(route('v1.master-data.follow-up-handlings.store'), ['name' => 'Kontrol'])->assertForbidden();
    $this->putJson(route('v1.master-data.follow-up-handlings.update', $handling), ['name' => 'Sembuh'])->assertForbidden();
    $this->patchJson(route('v1.master-data.follow-up-handlings.status', $handling), ['is_active' => false])->assertForbidden();
    $this->deleteJson(route('v1.master-data.follow-up-handlings.destroy', $handling))->assertForbidden();
    $this->getJson(route('v1.lookups.follow-up-handlings'))->assertForbidden();

    // Dengan menu pemilik -> 200
    Auth::signIn($this->staff, [FollowUpHandling::MENU_LINK]);
    $this->getJson(route('v1.master-data.follow-up-handlings.index'))->assertOk();
    $this->getJson(route('v1.lookups.follow-up-handlings'))->assertOk();
});

it('membuat, menampilkan, memperbarui, mengubah status, dan memelihara kolom integrasi Penanganan Lanjutan', function () {
    Auth::signIn($this->staff, [FollowUpHandling::MENU_LINK]);

    $response = $this->postJson(route('v1.master-data.follow-up-handlings.store'), [
        'name' => '  Rujuk   Eksternal  ',
        'inacbg_code' => 4,
    ]);

    $response->assertCreated()
        ->assertJsonPath('data.name', 'Rujuk Eksternal')
        ->assertJsonPath('data.inacbg_code', 4)
        ->assertJsonPath('data.is_active', true);

    $id = $response->json('data.id');
    $row = DB::table('ref_penanganan_lanjutan')->where('id', $id)->first();
    expect($row)->not->toBeNull()
        ->and($row->nama)->toBe('Rujuk Eksternal')
        ->and((int) $row->kode_inacbg)->toBe(4)
        ->and((int) $row->status)->toBe(1)
        ->and($row->deleted_at)->toStartWith('0000-00-00')
        ->and((int) $row->id_user)->toBe($this->staff->id);

    // PUT hanya mengirim name -> kode_inacbg lama tetap utuh
    $this->putJson(route('v1.master-data.follow-up-handlings.update', $id), [
        'name' => 'Rujuk RS Tipe A',
    ])->assertOk()
        ->assertJsonPath('data.name', 'Rujuk RS Tipe A')
        ->assertJsonPath('data.inacbg_code', 4);

    // PATCH status nonaktifkan tanpa menghapus
    $this->patchJson(route('v1.master-data.follow-up-handlings.status', $id), ['is_active' => false])
        ->assertOk()
        ->assertJsonPath('data.is_active', false)
        ->assertJsonPath('data.status', 0);

    expect(DB::table('ref_penanganan_lanjutan')->where('id', $id)->value('deleted_at'))->toStartWith('0000-00-00');
    $this->getJson(route('v1.master-data.follow-up-handlings.show', $id))->assertOk();
});

it('memvalidasi batas kolom, latin1, integer inacbg, dan keunikan nama Penanganan Lanjutan', function () {
    Auth::signIn($this->staff, [FollowUpHandling::MENU_LINK]);

    $this->postJson(route('v1.master-data.follow-up-handlings.store'), [
        'name' => '',
    ])->assertUnprocessable()->assertJsonValidationErrors(['name']);

    $this->postJson(route('v1.master-data.follow-up-handlings.store'), [
        'name' => str_repeat('N', 251),
        'inacbg_code' => -1,
    ])->assertUnprocessable()->assertJsonValidationErrors(['name', 'inacbg_code']);

    $this->postJson(route('v1.master-data.follow-up-handlings.store'), [
        'name' => 'Kontrol 🏥',
    ])->assertUnprocessable()->assertJsonValidationErrors(['name']);

    $first = Editor::actAs($this->staff->id, fn (): FollowUpHandling => FollowUpHandling::create([
        'nama' => 'Kontrol Rutin',
        'status' => 1,
    ]));

    $this->postJson(route('v1.master-data.follow-up-handlings.store'), [
        'name' => 'kontrol rutin',
    ])->assertUnprocessable()->assertJsonValidationErrors(['name']);

    $this->deleteJson(route('v1.master-data.follow-up-handlings.destroy', $first))->assertNoContent();

    $this->postJson(route('v1.master-data.follow-up-handlings.store'), [
        'name' => 'Kontrol Rutin',
    ])->assertCreated();
});

it('memeriksa dependensi trx_visit sebelum mengarsipkan Penanganan Lanjutan', function () {
    ensureFollowUpHandlingRefTablesExist();
    Auth::signIn($this->staff, [FollowUpHandling::MENU_LINK]);

    $inVisit = Editor::actAs($this->staff->id, fn (): FollowUpHandling => FollowUpHandling::create([
        'nama' => 'Rawat Inap',
        'status' => 1,
    ]));

    $deletable = Editor::actAs($this->staff->id, fn (): FollowUpHandling => FollowUpHandling::create([
        'nama' => 'Pulang Paksa',
        'status' => 1,
    ]));

    DB::table('trx_visit')->insert([
        [
            'id_admisi' => 1,
            'id_poliklinik' => null,
            'order_visum' => 'tidak',
            'rujukan_internal' => '',
            'id_poliklinik_previous' => 0,
            'id_dokter' => 1,
            'id_perawat' => 1,
            'id_user_triase' => 1,
            'id_dpjp_residen' => 0,
            'id_penanganan_lanjutan' => $inVisit->id,
            'status' => 1,
            'updated_at' => now()->format('Y-m-d H:i:s'),
            'deleted_at' => DeletedMarker::ZERO,
        ],
        [
            'id_admisi' => 2,
            'id_poliklinik' => null,
            'order_visum' => 'tidak',
            'rujukan_internal' => '',
            'id_poliklinik_previous' => 0,
            'id_dokter' => 1,
            'id_perawat' => 1,
            'id_user_triase' => 1,
            'id_dpjp_residen' => 0,
            'id_penanganan_lanjutan' => $deletable->id,
            'status' => 1,
            'updated_at' => now()->format('Y-m-d H:i:s'),
            'deleted_at' => now()->format('Y-m-d H:i:s'),
        ],
    ]);

    $this->deleteJson(route('v1.master-data.follow-up-handlings.destroy', $inVisit))->assertUnprocessable();
    $this->deleteJson(route('v1.master-data.follow-up-handlings.destroy', $deletable))->assertNoContent();

    $archived = DB::table('ref_penanganan_lanjutan')->where('id', $deletable->id)->first();
    expect((int) $archived->status)->toBe(0)
        ->and($archived->deleted_at)->not->toStartWith('0000-00-00')
        ->and(FollowUpHandling::query()->whereKey($deletable->id)->exists())->toBeFalse()
        ->and(FollowUpHandling::query()->withDeleted()->whereKey($deletable->id)->exists())->toBeTrue();

    $this->getJson(route('v1.master-data.follow-up-handlings.show', $deletable->id))->assertNotFound();
});

it('mendukung daftar paginasi, pencarian, filter, query konstan, dan lookup Penanganan Lanjutan', function () {
    Auth::signIn($this->staff, [FollowUpHandling::MENU_LINK]);

    $special = Editor::actAs($this->staff->id, fn (): FollowUpHandling => FollowUpHandling::create([
        'nama' => 'Rujukan 100% Khusus',
        'status' => 1,
    ]));

    $inactive = Editor::actAs($this->staff->id, fn (): FollowUpHandling => FollowUpHandling::create([
        'nama' => 'Opsi Nonaktif',
        'status' => 0,
    ]));

    foreach (range(1, 6) as $index) {
        Editor::actAs($this->staff->id, fn (): FollowUpHandling => FollowUpHandling::create([
            'nama' => "Penanganan Contoh {$index}",
            'status' => 1,
        ]));
    }

    $this->getJson(route('v1.master-data.follow-up-handlings.index', ['search' => '100%']))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $special->id);

    $this->getJson(route('v1.master-data.follow-up-handlings.index', ['is_active' => 'false']))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $inactive->id);

    DB::enableQueryLog();
    $this->getJson(route('v1.master-data.follow-up-handlings.index', ['per_page' => 5]))->assertOk();
    $queriesPerPage5 = count(DB::getQueryLog());
    DB::flushQueryLog();
    $this->getJson(route('v1.master-data.follow-up-handlings.index', ['per_page' => 30]))->assertOk();
    $queriesPerPage30 = count(DB::getQueryLog());
    DB::disableQueryLog();
    expect($queriesPerPage30)->toBe($queriesPerPage5);

    $lookupDefault = $this->getJson(route('v1.lookups.follow-up-handlings'))->assertOk();
    $defaultIds = collect($lookupDefault->json('data'))->pluck('id')->all();
    expect($defaultIds)->toContain($special->id)
        ->not->toContain($inactive->id);

    $lookupWithSelected = $this->getJson(route('v1.lookups.follow-up-handlings', [
        'ids' => (string) $inactive->id,
    ]))->assertOk();
    $selectedIds = collect($lookupWithSelected->json('data'))->pluck('id')->all();
    expect($selectedIds)->toContain($inactive->id);
});
