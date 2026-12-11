<?php

use App\Enums\ActiveFlag;
use App\Enums\DeletedMarker;
use App\Models\MasterData\District;
use App\Models\MasterData\TariffComponent;
use App\Models\MasterData\TariffType;
use App\Models\MasterData\TariffTypeComponent;
use App\Models\User;
use App\Support\Editor;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Support\Auth;

beforeEach(function () {
    $this->staff = User::factory()->create();
});

it('mengatur izin CRUD Jenis Tarif dan akses baca lookup bagi pemilik serta modul pemakai', function (string $consumerMenu) {
    $this->getJson(route('v1.master-data.tariff-types.index'))->assertUnauthorized();
    $this->postJson(route('v1.master-data.tariff-types.store'), [])->assertUnauthorized();
    $this->getJson(route('v1.lookups.tariff-types'))->assertUnauthorized();

    Auth::signIn(User::factory()->create(), menus: [District::MENU_LINK]);
    $this->getJson(route('v1.master-data.tariff-types.index'))->assertForbidden();
    $this->postJson(route('v1.master-data.tariff-types.store'), [])->assertForbidden();
    $this->getJson(route('v1.lookups.tariff-types'))->assertForbidden();

    $component = Editor::actAs($this->staff->id, fn (): TariffComponent => TariffComponent::create([
        'kode' => 'KMP-JMD',
        'nama' => 'Jasa Medis',
        'status' => ActiveFlag::Active,
    ]));

    $tariffType = Editor::actAs($this->staff->id, function () use ($component): TariffType {
        $type = TariffType::create([
            'kode' => 'UMU',
            'nama' => 'Umum',
            'deskripsi' => 'Pelayanan Umum',
            'status' => 1,
        ]);
        TariffTypeComponent::create([
            'id_jenis_tarif' => $type->id,
            'id_komponen' => $component->id,
            'persen' => 100,
            'status' => ActiveFlag::Active,
        ]);

        return $type;
    });

    Auth::signIn($this->staff, menus: [TariffType::MENU_LINK]);
    $this->getJson(route('v1.master-data.tariff-types.index'))->assertOk()->assertJsonCount(1, 'data');
    $this->getJson(route('v1.master-data.tariff-types.show', $tariffType))->assertOk()
        ->assertJsonPath('data.components.0.component.name', 'Jasa Medis');
    $this->getJson(route('v1.lookups.tariff-types'))->assertOk()->assertJsonCount(1, 'data');

    Auth::signIn(User::factory()->create(), menus: [$consumerMenu]);
    $this->getJson(route('v1.lookups.tariff-types'))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.name', 'Umum')
        ->assertJsonPath('data.0.components.0.component.name', 'Jasa Medis');
    $this->getJson(route('v1.master-data.tariff-types.index'))->assertForbidden();
    $this->getJson(route('v1.master-data.tariff-types.show', $tariffType))->assertForbidden();
    $this->postJson(route('v1.master-data.tariff-types.store'), [])->assertForbidden();
    $this->putJson(route('v1.master-data.tariff-types.update', $tariffType), [])->assertForbidden();
    $this->patchJson(route('v1.master-data.tariff-types.status', $tariffType), ['is_active' => false])->assertForbidden();
    $this->deleteJson(route('v1.master-data.tariff-types.destroy', $tariffType))->assertForbidden();
})->with(['masterdata/tindakan/', 'masterdata/paket_tindakan/']);

it('menambah, membaca, memperbarui komponen pivot, mempertahankan field pada PATCH parsial, memfilter, dan mengubah status jenis tarif', function () {
    Auth::signIn($this->staff, menus: [TariffType::MENU_LINK]);

    $jmd = TariffComponent::create(['kode' => 'JMD', 'nama' => 'Jasa Medis', 'status' => ActiveFlag::Active]);
    $srp = TariffComponent::create(['kode' => 'SRP', 'nama' => 'Sarana Prasarana', 'status' => ActiveFlag::Active]);
    $bhp = TariffComponent::create(['kode' => 'BHP', 'nama' => 'Bahan Habis Pakai', 'status' => ActiveFlag::Active]);

    $created = $this->postJson(route('v1.master-data.tariff-types.store'), [
        'code' => ' umu ',
        'name' => ' Tarif Umum ',
        'description' => ' Pelayanan Umum ',
        'components' => [
            ['tariff_component_id' => $jmd->id, 'percentage' => 60],
            ['tariff_component_id' => $srp->id, 'percentage' => 40],
        ],
    ])
        ->assertCreated()
        ->assertJsonPath('data.code', 'UMU')
        ->assertJsonPath('data.name', 'Tarif Umum')
        ->assertJsonPath('data.description', 'Pelayanan Umum')
        ->assertJsonPath('data.is_active', true)
        ->assertJsonCount(2, 'data.components');

    $typeId = $created->json('data.id');
    $firstPivotId = $created->json('data.components.0.id');
    $secondPivotId = $created->json('data.components.1.id');

    $this->assertDatabaseHas('ref_jenis_tarif', [
        'id' => $typeId,
        'kode' => 'UMU',
        'nama' => 'Tarif Umum',
        'deskripsi' => 'Pelayanan Umum',
        'status' => 1,
        'deleted_at' => DeletedMarker::ZERO,
        'id_user' => $this->staff->id,
    ]);
    $this->assertDatabaseHas('map_jenis_tarif_komponen', [
        'id' => $firstPivotId,
        'id_jenis_tarif' => $typeId,
        'id_komponen' => $jmd->id,
        'persen' => 60,
        'status' => ActiveFlag::Active->value,
        'deleted_at' => null,
        'id_user' => $this->staff->id,
    ]);
    expect(DB::table('ref_jenis_tarif')->where('id', $typeId)->value('created_at'))
        ->not->toBeNull()
        ->not->toStartWith('0000-00-00');

    // POST tanpa description & tanpa code tetap mengisi deskripsi '' agar NOT NULL terpenuhi
    $minimalId = $this->postJson(route('v1.master-data.tariff-types.store'), [
        'name' => 'Tarif Minimal',
        'components' => [
            ['tariff_component_id' => $jmd->id, 'percentage' => 100],
        ],
    ])
        ->assertCreated()
        ->assertJsonPath('data.code', null)
        ->assertJsonPath('data.description', null)
        ->json('data.id');

    $this->assertDatabaseHas('ref_jenis_tarif', [
        'id' => $minimalId,
        'kode' => null,
        'deskripsi' => '',
        'status' => 1,
        'deleted_at' => DeletedMarker::ZERO,
    ]);

    // PATCH parsial tanpa code, description, maupun components menjaga seluruh data & komponen lama
    $this->patchJson(route('v1.master-data.tariff-types.update', $typeId), [
        'name' => 'Tarif Umum Revisi',
    ])
        ->assertOk()
        ->assertJsonPath('data.code', 'UMU')
        ->assertJsonPath('data.name', 'Tarif Umum Revisi')
        ->assertJsonPath('data.description', 'Pelayanan Umum')
        ->assertJsonCount(2, 'data.components');

    // Update: pertahankan komponen pertama dengan persentase baru, ganti komponen kedua dengan BHP (soft delete pivot kedua)
    $this->putJson(route('v1.master-data.tariff-types.update', $typeId), [
        'code' => 'UMU',
        'name' => 'Tarif Umum Revisi',
        'description' => null,
        'components' => [
            ['id' => $firstPivotId, 'tariff_component_id' => $jmd->id, 'percentage' => 75],
            ['tariff_component_id' => $bhp->id, 'percentage' => 25],
        ],
    ])
        ->assertOk()
        ->assertJsonPath('data.description', null)
        ->assertJsonCount(2, 'data.components')
        ->assertJsonPath('data.components.0.percentage', 75)
        ->assertJsonPath('data.components.1.component.id', $bhp->id);

    expect(TariffTypeComponent::query()->find($secondPivotId))->toBeNull()
        ->and(TariffTypeComponent::query()->withDeleted()->find($secondPivotId)?->status)->toBe(ActiveFlag::Inactive);

    // Toggle status nonaktif tidak menghapus baris
    $this->patchJson(route('v1.master-data.tariff-types.status', $typeId), ['is_active' => false])
        ->assertOk()
        ->assertJsonPath('data.is_active', false);

    $this->getJson(route('v1.master-data.tariff-types.index', ['is_active' => 'false', 'search' => 'UMU']))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $typeId);

    $this->getJson(route('v1.master-data.tariff-types.index', ['is_active' => 'true']))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $minimalId);
});

it('memvalidasi batas kolom, karakter latin1, keunikan kode atau nama, komponen tidak aktif, serta lookup berpaginasi', function () {
    Auth::signIn($this->staff, menus: [TariffType::MENU_LINK]);

    $activeComp = TariffComponent::create(['kode' => 'AKT', 'nama' => 'Komponen Aktif', 'status' => ActiveFlag::Active]);
    $inactiveComp = TariffComponent::create(['kode' => 'OFF', 'nama' => 'Komponen Nonaktif', 'status' => ActiveFlag::Inactive]);
    $otherComp = TariffComponent::create(['kode' => 'OTH', 'nama' => 'Komponen Lain', 'status' => ActiveFlag::Active]);

    $this->postJson(route('v1.master-data.tariff-types.store'), [
        'code' => str_repeat('K', 11),
        'name' => str_repeat('N', 256),
        'description' => 'Emoji 🏥',
        'components' => [],
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['code', 'name', 'description', 'components']);

    // Komponen duplikat & komponen nonaktif ditolak
    $this->postJson(route('v1.master-data.tariff-types.store'), [
        'code' => 'DUP',
        'name' => 'Duplikat Komponen',
        'components' => [
            ['tariff_component_id' => $activeComp->id, 'percentage' => 50],
            ['tariff_component_id' => $activeComp->id, 'percentage' => 50],
        ],
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['components.1.tariff_component_id']);

    $this->postJson(route('v1.master-data.tariff-types.store'), [
        'code' => 'OFF',
        'name' => 'Komponen Mati',
        'components' => [
            ['tariff_component_id' => $inactiveComp->id, 'percentage' => 100],
        ],
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['components.0.tariff_component_id']);

    $first = $this->postJson(route('v1.master-data.tariff-types.store'), [
        'code' => 'JKN',
        'name' => 'BPJS Kesehatan',
        'components' => [
            ['tariff_component_id' => $activeComp->id, 'percentage' => 100],
        ],
    ])->assertCreated();
    $firstId = $first->json('data.id');
    $firstPivotId = $first->json('data.components.0.id');

    $second = $this->postJson(route('v1.master-data.tariff-types.store'), [
        'code' => 'IGD',
        'name' => 'Pelayanan IGD',
        'components' => [
            ['tariff_component_id' => $otherComp->id, 'percentage' => 100],
        ],
    ])->assertCreated();
    $secondPivotId = $second->json('data.components.0.id');

    // Mengirim pivot id milik jenis tarif lain ditolak 422
    $this->putJson(route('v1.master-data.tariff-types.update', $firstId), [
        'code' => 'JKN',
        'name' => 'BPJS Kesehatan',
        'components' => [
            ['id' => $secondPivotId, 'tariff_component_id' => $otherComp->id, 'percentage' => 100],
        ],
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['components.0.id']);

    $this->putJson(route('v1.master-data.tariff-types.update', $firstId), [
        'code' => 'JKN',
        'name' => 'Perubahan dengan persentase tidak lengkap',
        'components' => [
            ['id' => $firstPivotId, 'tariff_component_id' => $activeComp->id, 'percentage' => 80],
        ],
    ])->assertUnprocessable()->assertJsonValidationErrors(['components_total']);

    $this->assertDatabaseHas('ref_jenis_tarif', ['id' => $firstId, 'nama' => 'BPJS Kesehatan']);

    // Komponen yang sudah terpasang tetap dapat dipertahankan saat update meski status master komponen belakangan dinonaktifkan
    $activeComp->update(['status' => ActiveFlag::Inactive]);
    $this->putJson(route('v1.master-data.tariff-types.update', $firstId), [
        'code' => 'JKN',
        'name' => 'BPJS Kesehatan',
        'components' => [
            ['id' => $firstPivotId, 'tariff_component_id' => $activeComp->id, 'percentage' => 100],
        ],
    ])->assertOk()->assertJsonPath('data.components.0.percentage', 100);

    // Keunikan kode dan nama case-insensitive
    $this->postJson(route('v1.master-data.tariff-types.store'), [
        'code' => 'jkn',
        'name' => 'bpjs kesehatan',
        'components' => [
            ['tariff_component_id' => $otherComp->id, 'percentage' => 100],
        ],
    ])->assertUnprocessable()->assertJsonValidationErrors(['name']);

    $this->postJson(route('v1.master-data.tariff-types.store'), [
        'code' => 'jkn',
        'name' => 'Nama Beda',
        'components' => [
            ['tariff_component_id' => $otherComp->id, 'percentage' => 100],
        ],
    ])->assertUnprocessable()->assertJsonValidationErrors(['code']);

    // Lookup options: paginasi, pencarian, dan ids nonaktif
    $inactiveType = TariffType::create(['kode' => 'MATI', 'nama' => 'Tarif Nonaktif', 'deskripsi' => '', 'status' => 0]);

    $this->getJson(route('v1.lookups.tariff-types', ['per_page' => 1]))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('meta.total', 2)
        ->assertJsonPath('meta.last_page', 2);

    $this->getJson(route('v1.lookups.tariff-types', ['is_active' => 'true', 'ids' => (string) $inactiveType->id]))
        ->assertOk()
        ->assertJsonCount(3, 'data')
        ->assertJsonFragment(['id' => $inactiveType->id, 'is_active' => false]);

    $this->getJson(route('v1.lookups.tariff-types', ['search' => 'JKN']))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $firstId);

    // Arsip jenis tarif pertama -> kode dan nama boleh dipakai ulang
    $this->deleteJson(route('v1.master-data.tariff-types.destroy', $firstId))->assertNoContent();
    expect(TariffTypeComponent::query()->find($firstPivotId))->toBeNull();

    $this->postJson(route('v1.master-data.tariff-types.store'), [
        'code' => 'JKN',
        'name' => 'BPJS Kesehatan',
        'components' => [
            ['tariff_component_id' => $otherComp->id, 'percentage' => 100],
        ],
    ])->assertCreated();
});

it('menjaga jumlah query daftar konstan, menolak penghapusan pivot atau jenis tarif yang masih dipakai, dan mengarsipkan bersih setelah bebas', function () {
    Auth::signIn($this->staff, menus: [TariffType::MENU_LINK]);

    $compA = TariffComponent::create(['kode' => 'C1', 'nama' => 'Komp 1', 'status' => ActiveFlag::Active]);
    $compB = TariffComponent::create(['kode' => 'C2', 'nama' => 'Komp 2', 'status' => ActiveFlag::Active]);

    for ($i = 1; $i <= 5; $i++) {
        $type = TariffType::create([
            'kode' => sprintf('T%02d', $i),
            'nama' => sprintf('Tarif Uji %02d', $i),
            'deskripsi' => 'Uji',
            'status' => 1,
        ]);
        TariffTypeComponent::create([
            'id_jenis_tarif' => $type->id,
            'id_komponen' => $compA->id,
            'persen' => 60,
            'status' => ActiveFlag::Active,
        ]);
        TariffTypeComponent::create([
            'id_jenis_tarif' => $type->id,
            'id_komponen' => $compB->id,
            'persen' => 40,
            'status' => ActiveFlag::Active,
        ]);
    }

    $countQueries = function (string $routeName, int $perPage): int {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->getJson(route($routeName, ['per_page' => $perPage]))->assertOk();
        $count = count(DB::getQueryLog());
        DB::disableQueryLog();

        return $count;
    };

    expect($countQueries('v1.master-data.tariff-types.index', 2))
        ->toBe($countQueries('v1.master-data.tariff-types.index', 5))
        ->and($countQueries('v1.lookups.tariff-types', 2))
        ->toBe($countQueries('v1.lookups.tariff-types', 5));

    $targetType = TariffType::query()->with('components')->firstOrFail();
    $pivotToKeep = $targetType->components->first();
    $pivotToDrop = $targetType->components->last();

    $createdBreakdownTable = ! Schema::hasTable('map_tarif_tindakan_komponen');
    if ($createdBreakdownTable) {
        Schema::create('map_tarif_tindakan_komponen', function (Blueprint $table): void {
            $table->integer('id', true);
            $table->integer('id_tarif_tindakan')->nullable();
            $table->integer('id_map_jenis_tarif_komponen')->nullable();
            $table->integer('harga')->nullable();
            $table->enum('status', ['0', '1'])->default('1');
            $table->dateTime('created_at')->useCurrent();
            $table->dateTime('updated_at')->nullable();
            $table->dateTime('deleted_at')->nullable();
        });
    }

    $createdTariffTable = ! Schema::hasTable('ref_tarif_tindakan');
    if ($createdTariffTable) {
        Schema::create('ref_tarif_tindakan', function (Blueprint $table): void {
            $table->integer('id', true);
            $table->integer('id_jenis_tarif')->nullable();
            $table->integer('id_kategori')->nullable();
            $table->string('nama')->nullable();
            $table->enum('status', ['0', '1', '2'])->default('1');
            $table->dateTime('created_at')->useCurrent();
            $table->dateTime('updated_at');
            $table->dateTime('deleted_at');
        });
    }

    $now = now()->format('Y-m-d H:i:s');
    $breakdownId = DB::table('map_tarif_tindakan_komponen')->insertGetId([
        'id_tarif_tindakan' => 1,
        'id_map_jenis_tarif_komponen' => $pivotToDrop->id,
        'harga' => 25000,
        'status' => '1',
        'deleted_at' => null,
    ]);

    try {
        // Menghapus komponen pivot yang masih dipakai rincian tarif ditolak 422
        $this->putJson(route('v1.master-data.tariff-types.update', $targetType), [
            'code' => $targetType->kode,
            'name' => $targetType->nama,
            'components' => [
                ['id' => $pivotToKeep->id, 'tariff_component_id' => $compA->id, 'percentage' => 100],
            ],
        ])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Komponen yang dihapus masih digunakan pada rincian tarif tindakan.');

        // Mengganti referensi komponen pada pivot yang masih dipakai rincian tarif juga ditolak 422
        $compExtra = Editor::actAs($this->staff->id, fn (): TariffComponent => TariffComponent::create([
            'kode' => 'KMP-EXT',
            'nama' => 'Komponen Pengganti',
            'status' => ActiveFlag::Active,
        ]));

        $this->putJson(route('v1.master-data.tariff-types.update', $targetType), [
            'code' => $targetType->kode,
            'name' => $targetType->nama,
            'components' => [
                ['id' => $pivotToKeep->id, 'tariff_component_id' => $compA->id, 'percentage' => 60],
                ['id' => $pivotToDrop->id, 'tariff_component_id' => $compExtra->id, 'percentage' => 40],
            ],
        ])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Komponen yang masih digunakan pada rincian tarif tindakan tidak dapat diganti.');

        expect(TariffTypeComponent::query()->findOrFail($pivotToDrop->id)->id_komponen)->toBe($compB->id);

        DB::table('map_tarif_tindakan_komponen')->where('id', $breakdownId)->update(['deleted_at' => $now]);

        // Cek penolakan hapus jenis tarif bila dipakai ref_tarif_tindakan
        $tariffId = DB::table('ref_tarif_tindakan')->insertGetId([
            'id_jenis_tarif' => $targetType->id,
            'nama' => 'Tindakan Uji',
            'status' => '1',
            'created_at' => $now,
            'updated_at' => $now,
            'deleted_at' => DeletedMarker::ZERO,
        ]);

        $this->deleteJson(route('v1.master-data.tariff-types.destroy', $targetType))
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Jenis tarif masih digunakan oleh data tindakan atau tarif lain. Gunakan fitur nonaktifkan status.');

        DB::table('ref_tarif_tindakan')->where('id', $tariffId)->update(['deleted_at' => $now]);

        $this->deleteJson(route('v1.master-data.tariff-types.destroy', $targetType))->assertNoContent();
        expect(TariffType::query()->find($targetType->id))->toBeNull()
            ->and(TariffType::query()->withDeleted()->find($targetType->id)?->status)->toBe(0)
            ->and(TariffTypeComponent::query()->find($pivotToKeep->id))->toBeNull();
    } finally {
        if ($createdBreakdownTable) {
            Schema::dropIfExists('map_tarif_tindakan_komponen');
        }
        if ($createdTariffTable) {
            Schema::dropIfExists('ref_tarif_tindakan');
        }
    }
});
