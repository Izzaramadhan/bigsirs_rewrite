<?php

use App\Enums\ActiveFlag;
use App\Models\MasterData\District;
use App\Models\MasterData\TariffComponent;
use App\Models\User;
use App\Support\Editor;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Support\Auth;

beforeEach(function () {
    $this->staff = User::factory()->create();
});

it('mengatur izin CRUD Komponen dan akses baca lookup bagi pemilik serta modul Jenis Tarif', function () {
    $this->getJson(route('v1.master-data.tariff-components.index'))->assertUnauthorized();
    $this->postJson(route('v1.master-data.tariff-components.store'), [])->assertUnauthorized();
    $this->getJson(route('v1.lookups.tariff-components'))->assertUnauthorized();

    Auth::signIn(User::factory()->create(), menus: [District::MENU_LINK]);
    $this->getJson(route('v1.master-data.tariff-components.index'))->assertForbidden();
    $this->postJson(route('v1.master-data.tariff-components.store'), [])->assertForbidden();
    $this->getJson(route('v1.lookups.tariff-components'))->assertForbidden();

    $component = Editor::actAs($this->staff->id, fn (): TariffComponent => TariffComponent::create([
        'kode' => 'KMP-JMD',
        'nama' => 'Jasa Medis',
        'deskripsi' => 'Imbalan jasa tenaga medis',
        'status' => ActiveFlag::Active,
    ]));

    // Pemilik modul Komponen berhak mengakses CRUD dan lookup
    Auth::signIn($this->staff, menus: [TariffComponent::MENU_LINK]);
    $this->getJson(route('v1.master-data.tariff-components.index'))->assertOk()->assertJsonCount(1, 'data');
    $this->getJson(route('v1.master-data.tariff-components.show', $component))->assertOk();
    $this->getJson(route('v1.lookups.tariff-components'))->assertOk()->assertJsonCount(1, 'data');

    // Modul Jenis Tarif berhak membaca lookup komponen, tetapi ditolak 403 pada CRUD Komponen
    Auth::signIn(User::factory()->create(), menus: ['masterdata/jenis_tarif/']);
    $this->getJson(route('v1.lookups.tariff-components'))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.name', 'Jasa Medis');
    $this->getJson(route('v1.master-data.tariff-components.index'))->assertForbidden();
    $this->getJson(route('v1.master-data.tariff-components.show', $component))->assertForbidden();
    $this->postJson(route('v1.master-data.tariff-components.store'), ['name' => 'Baru'])->assertForbidden();
    $this->putJson(route('v1.master-data.tariff-components.update', $component), ['name' => 'Ubah'])->assertForbidden();
    $this->patchJson(route('v1.master-data.tariff-components.status', $component), ['is_active' => false])->assertForbidden();
    $this->deleteJson(route('v1.master-data.tariff-components.destroy', $component))->assertForbidden();
});

it('menambah, membaca, memperbarui, mempertahankan field pada PATCH parsial, memfilter, dan mengubah status komponen', function () {
    Auth::signIn($this->staff, menus: [TariffComponent::MENU_LINK]);

    $created = $this->postJson(route('v1.master-data.tariff-components.store'), [
        'code' => ' JAS-PEL ',
        'name' => ' Jasa Pelayanan Klinis 🏥 ',
        'description' => ' Imbalan pelayanan tindakan ',
    ])
        ->assertCreated()
        ->assertJsonPath('data.code', 'JAS-PEL')
        ->assertJsonPath('data.name', 'Jasa Pelayanan Klinis 🏥')
        ->assertJsonPath('data.description', 'Imbalan pelayanan tindakan')
        ->assertJsonPath('data.is_active', true);

    $componentId = $created->json('data.id');

    $this->assertDatabaseHas('ref_komponen', [
        'id' => $componentId,
        'kode' => 'JAS-PEL',
        'nama' => 'Jasa Pelayanan Klinis 🏥',
        'deskripsi' => 'Imbalan pelayanan tindakan',
        'status' => ActiveFlag::Active->value,
        'deleted_at' => null,
        'id_user' => $this->staff->id,
    ]);
    expect(DB::table('ref_komponen')->where('id', $componentId)->value('created_at'))
        ->not->toBeNull()
        ->not->toStartWith('0000-00-00');

    $minimalId = $this->postJson(route('v1.master-data.tariff-components.store'), [
        'name' => 'BMHP Dasar',
    ])
        ->assertCreated()
        ->assertJsonPath('data.code', null)
        ->assertJsonPath('data.description', null)
        ->json('data.id');

    // PATCH parsial tidak menghapus kode dan deskripsi lama
    $this->patchJson(route('v1.master-data.tariff-components.update', $componentId), [
        'name' => 'Jasa Pelayanan Utama',
    ])
        ->assertOk()
        ->assertJsonPath('data.code', 'JAS-PEL')
        ->assertJsonPath('data.name', 'Jasa Pelayanan Utama')
        ->assertJsonPath('data.description', 'Imbalan pelayanan tindakan');

    // Toggle status nonaktif tidak menghapus baris
    $this->patchJson(route('v1.master-data.tariff-components.status', $componentId), ['is_active' => false])
        ->assertOk()
        ->assertJsonPath('data.is_active', false);

    $this->getJson(route('v1.master-data.tariff-components.index', ['is_active' => 'false', 'search' => 'JAS-PEL']))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $componentId);

    $this->getJson(route('v1.master-data.tariff-components.index', ['is_active' => 'true']))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $minimalId);
});

it('memvalidasi batas kolom, keunikan nama atau kode, pemakaian ulang setelah arsip, dan lookup berpaginasi', function () {
    Auth::signIn($this->staff, menus: [TariffComponent::MENU_LINK]);

    $this->postJson(route('v1.master-data.tariff-components.store'), [
        'code' => str_repeat('C', 51),
        'name' => str_repeat('N', 256),
        'description' => str_repeat('D', 256),
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['code', 'name', 'description']);

    $first = $this->postJson(route('v1.master-data.tariff-components.store'), [
        'code' => 'JMD',
        'name' => 'Jasa Medis',
        'description' => 'Dokter pelaksana',
    ])->assertCreated();

    $firstId = $first->json('data.id');

    $this->postJson(route('v1.master-data.tariff-components.store'), [
        'code' => 'jmd',
        'name' => 'jasa medis',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['name']);

    $this->postJson(route('v1.master-data.tariff-components.store'), [
        'code' => 'jmd',
        'name' => 'Komponen Beda',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['code']);

    // Kode opsional (null) boleh ganda
    $this->postJson(route('v1.master-data.tariff-components.store'), ['name' => 'Tanpa Kode 1'])->assertCreated();
    $this->postJson(route('v1.master-data.tariff-components.store'), ['name' => 'Tanpa Kode 2'])->assertCreated();

    // Update baris sendiri tanpa mengubah nama/kode tidak kena konflik unik
    $this->putJson(route('v1.master-data.tariff-components.update', $firstId), [
        'code' => 'JMD',
        'name' => 'Jasa Medis',
        'description' => null,
    ])
        ->assertOk()
        ->assertJsonPath('data.description', null);

    // Lookup menyertakan komponen nonaktif lewat ids serta mendukung paginasi & pencarian
    $inactive = TariffComponent::create([
        'kode' => 'OFF',
        'nama' => 'Komponen Nonaktif',
        'deskripsi' => 'Tidak aktif lagi',
        'status' => ActiveFlag::Inactive,
    ]);

    $this->getJson(route('v1.lookups.tariff-components', ['per_page' => 2]))
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('meta.total', 3)
        ->assertJsonPath('meta.last_page', 2);

    $this->getJson(route('v1.lookups.tariff-components', ['is_active' => 'true', 'ids' => (string) $inactive->id]))
        ->assertOk()
        ->assertJsonCount(4, 'data')
        ->assertJsonFragment(['id' => $inactive->id, 'is_active' => false]);

    $this->getJson(route('v1.lookups.tariff-components', ['search' => 'JMD']))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $firstId);

    // Arsip baris pertama -> nama & kode boleh dipakai ulang
    $this->deleteJson(route('v1.master-data.tariff-components.destroy', $firstId))->assertNoContent();
    $this->getJson(route('v1.master-data.tariff-components.show', $firstId))->assertNotFound();

    $this->postJson(route('v1.master-data.tariff-components.store'), [
        'code' => 'JMD',
        'name' => 'Jasa Medis',
    ])->assertCreated();
});

it('menolak arsip komponen jika masih dipakai jenis tarif, menjaga query daftar konstan, dan membolehkan arsip setelah relasi terarsip', function () {
    Auth::signIn($this->staff, menus: [TariffComponent::MENU_LINK]);

    for ($i = 1; $i <= 5; $i++) {
        TariffComponent::create([
            'kode' => sprintf('KMP-%02d', $i),
            'nama' => sprintf('Komponen Uji %02d', $i),
            'deskripsi' => 'Deskripsi uji',
            'status' => ActiveFlag::Active,
        ]);
    }

    $countQueries = function (int $perPage): int {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->getJson(route('v1.master-data.tariff-components.index', ['per_page' => $perPage]))->assertOk();
        $count = count(DB::getQueryLog());
        DB::disableQueryLog();

        return $count;
    };

    expect($countQueries(2))->toBe($countQueries(10));

    $component = TariffComponent::query()->firstOrFail();

    $createdTempTable = ! Schema::hasTable('map_jenis_tarif_komponen');
    if ($createdTempTable) {
        Schema::create('map_jenis_tarif_komponen', function (Blueprint $table): void {
            $table->integer('id', true);
            $table->integer('id_jenis_tarif')->nullable();
            $table->double('persen')->nullable();
            $table->integer('id_komponen')->nullable();
            $table->enum('status', ['0', '1'])->default('1');
            $table->dateTime('created_at')->useCurrent();
            $table->dateTime('updated_at')->nullable();
            $table->dateTime('deleted_at')->nullable();
        });
    }

    $mappingId = DB::table('map_jenis_tarif_komponen')->insertGetId([
        'id_jenis_tarif' => 1,
        'persen' => 50,
        'id_komponen' => $component->id,
        'status' => '1',
        'deleted_at' => null,
    ]);

    try {
        // Relasi aktif maupun nonaktif-belum-diarsip sama-sama menahan penghapusan komponen
        $this->deleteJson(route('v1.master-data.tariff-components.destroy', $component))
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Komponen tindakan masih digunakan oleh jenis tarif. Gunakan fitur nonaktifkan status.');

        DB::table('map_jenis_tarif_komponen')->where('id', $mappingId)->update(['status' => '0']);
        $this->deleteJson(route('v1.master-data.tariff-components.destroy', $component))
            ->assertUnprocessable();

        // Setelah relasi diarsipkan (deleted_at terisi), komponen boleh diarsipkan
        DB::table('map_jenis_tarif_komponen')->where('id', $mappingId)->update(['deleted_at' => now()->format('Y-m-d H:i:s')]);

        $this->deleteJson(route('v1.master-data.tariff-components.destroy', $component))->assertNoContent();
        expect(TariffComponent::query()->find($component->id))->toBeNull()
            ->and(TariffComponent::query()->withDeleted()->find($component->id)?->status)->toBe(ActiveFlag::Inactive);
    } finally {
        if ($createdTempTable) {
            Schema::dropIfExists('map_jenis_tarif_komponen');
        }
    }
});
