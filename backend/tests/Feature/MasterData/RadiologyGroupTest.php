<?php

use App\Enums\ActiveFlag;
use App\Enums\DeletedMarker;
use App\Models\MasterData\ActivityType;
use App\Models\MasterData\District;
use App\Models\MasterData\RadiologyCategory;
use App\Models\MasterData\RadiologyGroup;
use App\Models\MasterData\RadiologyGroupItemGroup;
use App\Models\MasterData\RadiologyItemGroup;
use App\Models\MasterData\RadiologyType;
use App\Models\User;
use App\Support\Editor;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Support\Auth;

beforeEach(function () {
    $this->staff = User::factory()->create();
    $this->category = Editor::actAs($this->staff->id, fn (): RadiologyCategory => RadiologyCategory::create([
        'nama' => 'Radiografi Konvensional',
        'status' => '1',
    ]));
    $this->type = Editor::actAs($this->staff->id, fn (): RadiologyType => RadiologyType::create([
        'nama' => 'Foto Polos',
        'status' => 1,
    ]));
    $this->activityType = Editor::actAs($this->staff->id, fn (): ActivityType => ActivityType::create([
        'nama' => 'Radiodiagnostik',
        'status' => true,
    ]));
    $this->itemGroupA = Editor::actAs($this->staff->id, fn (): RadiologyItemGroup => RadiologyItemGroup::create([
        'nama' => 'Thorax & Paru',
        'status' => '1',
    ]));
    $this->itemGroupB = Editor::actAs($this->staff->id, fn (): RadiologyItemGroup => RadiologyItemGroup::create([
        'nama' => 'Kepala & Leher',
        'status' => '1',
    ]));
});

it('mengatur izin CRUD Grup Rad, rangkaian lookup induknya, dan penolakan CRUD lintas modul', function () {
    $this->getJson(route('v1.master-data.radiology-groups.index'))->assertUnauthorized();
    $this->postJson(route('v1.master-data.radiology-groups.store'), [])->assertUnauthorized();
    $this->getJson(route('v1.lookups.radiology-groups'))->assertUnauthorized();

    Auth::signIn(User::factory()->create(), menus: [District::MENU_LINK]);
    $this->getJson(route('v1.master-data.radiology-groups.index'))->assertForbidden();
    $this->postJson(route('v1.master-data.radiology-groups.store'), [])->assertForbidden();
    $this->getJson(route('v1.lookups.radiology-groups'))->assertForbidden();

    $group = Editor::actAs($this->staff->id, fn (): RadiologyGroup => RadiologyGroup::create([
        'nama' => 'Rontgen Thorax Standar',
        'id_kategori_rad' => $this->category->id,
        'id_tipe_rad' => $this->type->id,
        'id_ref_jenis_kegiatan' => $this->activityType->id,
        'harga' => 150000,
        'harga_interpretasi' => 50000,
        'status' => 1,
    ]));

    // Pemilik menu Grup Rad dapat membaca ke-4 lookup induk tetapi mendapat 403 untuk CRUD induk
    Auth::signIn($this->staff, menus: [RadiologyGroup::MENU_LINK]);
    $this->getJson(route('v1.master-data.radiology-groups.index'))->assertOk()->assertJsonCount(1, 'data');
    $this->getJson(route('v1.master-data.radiology-groups.show', $group))->assertOk();
    $this->getJson(route('v1.lookups.radiology-groups'))->assertOk()->assertJsonCount(1, 'data');

    $this->getJson(route('v1.lookups.radiology-categories'))->assertOk()->assertJsonPath('data.0.id', $this->category->id);
    $this->getJson(route('v1.lookups.radiology-types'))->assertOk()->assertJsonPath('data.0.id', $this->type->id);
    $this->getJson(route('v1.master-data.activity-types.lookup'))->assertOk()->assertJsonPath('data.0.id', $this->activityType->id);
    $this->getJson(route('v1.lookups.radiology-item-groups'))->assertOk()->assertJsonFragment(['id' => $this->itemGroupA->id]);

    $this->postJson(route('v1.master-data.radiology-categories.store'), ['name' => 'Ilegal'])->assertForbidden();
    $this->postJson(route('v1.master-data.radiology-types.store'), ['name' => 'Ilegal'])->assertForbidden();
    $this->postJson(route('v1.master-data.activity-types.store'), ['name' => 'Ilegal'])->assertForbidden();
    $this->postJson(route('v1.master-data.radiology-item-groups.store'), ['name' => 'Ilegal'])->assertForbidden();

    // Pemilik menu induk saja tetap ditolak mengakses CRUD dan lookup Grup Rad
    Auth::signIn(User::factory()->create(), menus: [RadiologyCategory::MENU_LINK]);
    $this->getJson(route('v1.master-data.radiology-groups.index'))->assertForbidden();
    $this->getJson(route('v1.lookups.radiology-groups'))->assertForbidden();
});

it('menambah, memperbarui dengan sinkronisasi pivot, menjaga pivot pada PATCH parsial, memfilter, mengurutkan, dan mengubah status', function () {
    $secondCategory = Editor::actAs($this->staff->id, fn (): RadiologyCategory => RadiologyCategory::create([
        'nama' => 'CT Scan',
        'status' => '1',
    ]));

    Auth::signIn($this->staff, menus: [RadiologyGroup::MENU_LINK]);

    $created = $this->postJson(route('v1.master-data.radiology-groups.store'), [
        'name' => ' Rontgen Thorax Standar ',
        'radiology_category_id' => $this->category->id,
        'radiology_type_id' => $this->type->id,
        'activity_type_id' => $this->activityType->id,
        'radiology_item_group_ids' => [$this->itemGroupA->id, $this->itemGroupB->id],
        'price' => 150000,
        'interpretation_price' => 50000,
        'description' => ' Pemeriksaan dada standar ',
        'loinc_code' => ' 24606-6 ',
        'loinc_url' => ' https://loinc.org/24606-6/ ',
    ])
        ->assertCreated()
        ->assertJsonPath('data.name', 'Rontgen Thorax Standar')
        ->assertJsonPath('data.price', 150000)
        ->assertJsonPath('data.interpretation_price', 50000)
        ->assertJsonPath('data.description', 'Pemeriksaan dada standar')
        ->assertJsonPath('data.loinc_code', '24606-6')
        ->assertJsonPath('data.radiology_item_group_ids', [$this->itemGroupA->id, $this->itemGroupB->id])
        ->assertJsonPath('data.category.name', 'Radiografi Konvensional')
        ->assertJsonPath('data.type.name', 'Foto Polos')
        ->assertJsonPath('data.activity_type.name', 'Radiodiagnostik');

    $groupId = $created->json('data.id');

    $this->assertDatabaseHas('ref_grup_rad', [
        'id' => $groupId,
        'nama' => 'Rontgen Thorax Standar',
        'status' => 1,
        'id_user' => $this->staff->id,
    ]);
    $this->assertDatabaseHas('map_grup_kelompok_rad', [
        'id_grup_rad' => $groupId,
        'id_kelompok_rad' => $this->itemGroupA->id,
        'status' => ActiveFlag::Active->value,
        'deleted_at' => DeletedMarker::ZERO,
        'id_user' => $this->staff->id,
    ]);

    // Tambah minimal tanpa item group (radiology_item_group_ids = []) dan Nonaktif
    $minimalId = $this->postJson(route('v1.master-data.radiology-groups.store'), [
        'name' => 'USG Abdomen Khusus',
        'radiology_category_id' => $secondCategory->id,
        'radiology_type_id' => $this->type->id,
        'activity_type_id' => $this->activityType->id,
        'radiology_item_group_ids' => [],
        'price' => 0,
        'interpretation_price' => 0,
        'is_active' => false,
    ])
        ->assertCreated()
        ->assertJsonPath('data.radiology_item_group_ids', [])
        ->assertJsonPath('data.is_active', false)
        ->json('data.id');

    // PATCH parsial hanya nama tidak boleh menghapus pivot map_grup_kelompok_rad
    $this->patchJson(route('v1.master-data.radiology-groups.update', $groupId), [
        'name' => 'Rontgen Thorax Revisi',
    ])
        ->assertOk()
        ->assertJsonPath('data.name', 'Rontgen Thorax Revisi')
        ->assertJsonPath('data.radiology_item_group_ids', [$this->itemGroupA->id, $this->itemGroupB->id]);

    // PUT dengan hanya itemGroupB mengarsipkan pivot itemGroupA dengan tanggal non-nol & status Inactive
    $this->putJson(route('v1.master-data.radiology-groups.update', $groupId), [
        'name' => 'Rontgen Thorax Revisi',
        'radiology_category_id' => $secondCategory->id,
        'radiology_type_id' => $this->type->id,
        'activity_type_id' => $this->activityType->id,
        'radiology_item_group_ids' => [$this->itemGroupB->id],
        'price' => 175000,
        'interpretation_price' => 60000,
        'is_active' => true,
        'loinc_code' => null,
        'loinc_url' => null,
    ])
        ->assertOk()
        ->assertJsonPath('data.radiology_item_group_ids', [$this->itemGroupB->id])
        ->assertJsonPath('data.category.id', $secondCategory->id)
        ->assertJsonPath('data.loinc_code', null);

    expect(
        RadiologyGroupItemGroup::query()
            ->withDeleted()
            ->where('id_grup_rad', $groupId)
            ->where('id_kelompok_rad', $this->itemGroupA->id)
            ->firstOrFail()
            ->status,
    )->toBe(ActiveFlag::Inactive);

    // Toggle status via endpoint status tidak menghapus pivot
    $this->patchJson(route('v1.master-data.radiology-groups.status', $groupId), ['is_active' => false])
        ->assertOk()
        ->assertJsonPath('data.is_active', false)
        ->assertJsonPath('data.radiology_item_group_ids', [$this->itemGroupB->id]);

    $this->patchJson(route('v1.master-data.radiology-groups.status', $groupId), ['is_active' => true])
        ->assertOk()
        ->assertJsonPath('data.is_active', true);

    // Filter search wildcard '%', category_id, dan is_active
    $percentId = $this->postJson(route('v1.master-data.radiology-groups.store'), [
        'name' => '100% Kontras Kepala',
        'radiology_category_id' => $this->category->id,
        'radiology_type_id' => $this->type->id,
        'activity_type_id' => $this->activityType->id,
        'price' => 250000,
        'interpretation_price' => 80000,
    ])->assertCreated()->json('data.id');

    $this->getJson(route('v1.master-data.radiology-groups.index', ['search' => '100%']))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $percentId);

    $this->getJson(route('v1.master-data.radiology-groups.index', [
        'category_id' => $secondCategory->id,
        'is_active' => 'false',
    ]))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $minimalId);
});

it('memvalidasi relasi induk aktif, mempertahankan induk/item lama nonaktif saat edit, latin1, keunikan, dan lookup berpaginasi', function () {
    $inactiveCategory = Editor::actAs($this->staff->id, fn (): RadiologyCategory => RadiologyCategory::create([
        'nama' => 'Kategori Nonaktif',
        'status' => '0',
    ]));
    $inactiveType = Editor::actAs($this->staff->id, fn (): RadiologyType => RadiologyType::create([
        'nama' => 'Tipe Nonaktif',
        'status' => 0,
    ]));
    $inactiveActivity = Editor::actAs($this->staff->id, fn (): ActivityType => ActivityType::create([
        'nama' => 'Kegiatan Nonaktif',
        'status' => false,
    ]));
    $inactiveItemGroup = Editor::actAs($this->staff->id, fn (): RadiologyItemGroup => RadiologyItemGroup::create([
        'nama' => 'Kelompok Item Nonaktif',
        'status' => '0',
    ]));

    Auth::signIn($this->staff, menus: [RadiologyGroup::MENU_LINK]);

    // Menolak karakter non-latin1, harga negatif, dan URL LOINC tidak valid di FormRequest
    $this->postJson(route('v1.master-data.radiology-groups.store'), [
        'name' => 'Grup Emoji 🩻',
        'radiology_category_id' => $this->category->id,
        'radiology_type_id' => $this->type->id,
        'activity_type_id' => $this->activityType->id,
        'price' => -1,
        'interpretation_price' => 0,
        'loinc_url' => 'bukan-url',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['name', 'price', 'loinc_url']);

    // Menolak create jika kategori / tipe / kegiatan / kelompok item tidak aktif di Action
    $this->postJson(route('v1.master-data.radiology-groups.store'), [
        'name' => 'Grup Kategori Nonaktif',
        'radiology_category_id' => $inactiveCategory->id,
        'radiology_type_id' => $this->type->id,
        'activity_type_id' => $this->activityType->id,
        'price' => 1000,
        'interpretation_price' => 500,
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['radiology_category_id']);

    $this->postJson(route('v1.master-data.radiology-groups.store'), [
        'name' => 'Grup Item Nonaktif',
        'radiology_category_id' => $this->category->id,
        'radiology_type_id' => $inactiveType->id,
        'activity_type_id' => $this->activityType->id,
        'price' => 1000,
        'interpretation_price' => 500,
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['radiology_type_id']);

    $this->postJson(route('v1.master-data.radiology-groups.store'), [
        'name' => 'Grup Kegiatan Nonaktif',
        'radiology_category_id' => $this->category->id,
        'radiology_type_id' => $this->type->id,
        'activity_type_id' => $inactiveActivity->id,
        'price' => 1000,
        'interpretation_price' => 500,
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['activity_type_id']);

    $this->postJson(route('v1.master-data.radiology-groups.store'), [
        'name' => 'Grup Pivot Nonaktif',
        'radiology_category_id' => $this->category->id,
        'radiology_type_id' => $this->type->id,
        'activity_type_id' => $this->activityType->id,
        'radiology_item_group_ids' => [$inactiveItemGroup->id],
        'price' => 1000,
        'interpretation_price' => 500,
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['radiology_item_group_ids']);

    // Edit mempertahankan semua induk & item group yang sudah dinonaktifkan setelah sebelumnya terhubung
    $legacy = Editor::actAs($this->staff->id, fn (): RadiologyGroup => RadiologyGroup::create([
        'nama' => 'Grup Warisan Lama',
        'id_kategori_rad' => $inactiveCategory->id,
        'id_tipe_rad' => $inactiveType->id,
        'id_ref_jenis_kegiatan' => $inactiveActivity->id,
        'harga' => 120000,
        'harga_interpretasi' => 30000,
        'status' => 1,
    ]));
    Editor::actAs($this->staff->id, fn (): RadiologyGroupItemGroup => RadiologyGroupItemGroup::create([
        'id_grup_rad' => $legacy->id,
        'id_kelompok_rad' => $inactiveItemGroup->id,
        'status' => ActiveFlag::Active,
    ]));

    $this->putJson(route('v1.master-data.radiology-groups.update', $legacy->id), [
        'name' => 'Grup Warisan Lama Diperbarui',
        'radiology_category_id' => $inactiveCategory->id,
        'radiology_type_id' => $inactiveType->id,
        'activity_type_id' => $inactiveActivity->id,
        'radiology_item_group_ids' => [$inactiveItemGroup->id],
        'price' => 130000,
        'interpretation_price' => 35000,
        'is_active' => true,
    ])
        ->assertOk()
        ->assertJsonPath('data.name', 'Grup Warisan Lama Diperbarui')
        ->assertJsonPath('data.radiology_item_group_ids', [$inactiveItemGroup->id]);

    // Keunikan nama & lookup berpaginasi
    $this->postJson(route('v1.master-data.radiology-groups.store'), [
        'name' => 'grup warisan lama diperbarui',
        'radiology_category_id' => $this->category->id,
        'radiology_type_id' => $this->type->id,
        'activity_type_id' => $this->activityType->id,
        'price' => 1000,
        'interpretation_price' => 500,
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['name']);

    $active2 = Editor::actAs($this->staff->id, fn (): RadiologyGroup => RadiologyGroup::create([
        'nama' => 'CT Scan Thorax',
        'id_kategori_rad' => $this->category->id,
        'id_tipe_rad' => $this->type->id,
        'id_ref_jenis_kegiatan' => $this->activityType->id,
        'harga' => 450000,
        'harga_interpretasi' => 100000,
        'status' => 1,
    ]));
    $inactiveGroup = Editor::actAs($this->staff->id, fn (): RadiologyGroup => RadiologyGroup::create([
        'nama' => 'Grup Nonaktif Lookup',
        'id_kategori_rad' => $this->category->id,
        'id_tipe_rad' => $this->type->id,
        'id_ref_jenis_kegiatan' => $this->activityType->id,
        'harga' => 10000,
        'harga_interpretasi' => 5000,
        'status' => 0,
    ]));

    $this->getJson(route('v1.lookups.radiology-groups', ['per_page' => 1]))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('meta.total', 2)
        ->assertJsonPath('meta.last_page', 2);

    $this->getJson(route('v1.lookups.radiology-groups', [
        'is_active' => 'true',
        'ids' => (string) $inactiveGroup->id,
    ]))
        ->assertOk()
        ->assertJsonCount(3, 'data')
        ->assertJsonFragment(['id' => $inactiveGroup->id, 'is_active' => false]);

    // Setelah arsip, nama boleh dipakai ulang
    $this->deleteJson(route('v1.master-data.radiology-groups.destroy', $active2->id))->assertNoContent();
    $this->getJson(route('v1.master-data.radiology-groups.show', $active2->id))->assertNotFound();

    $this->postJson(route('v1.master-data.radiology-groups.store'), [
        'name' => 'CT Scan Thorax',
        'radiology_category_id' => $this->category->id,
        'radiology_type_id' => $this->type->id,
        'activity_type_id' => $this->activityType->id,
        'price' => 450000,
        'interpretation_price' => 100000,
    ])->assertCreated();
});

it('menjaga query daftar konstan dan menolak arsip jika masih dipakai transaksi radiologi', function () {
    Auth::signIn($this->staff, menus: [RadiologyGroup::MENU_LINK]);

    for ($i = 1; $i <= 5; $i++) {
        $g = Editor::actAs($this->staff->id, fn (): RadiologyGroup => RadiologyGroup::create([
            'nama' => sprintf('Grup Rad %02d', $i),
            'id_kategori_rad' => $this->category->id,
            'id_tipe_rad' => $this->type->id,
            'id_ref_jenis_kegiatan' => $this->activityType->id,
            'harga' => 100000 * $i,
            'harga_interpretasi' => 25000 * $i,
            'status' => 1,
        ]));
        Editor::actAs($this->staff->id, fn (): RadiologyGroupItemGroup => RadiologyGroupItemGroup::create([
            'id_grup_rad' => $g->id,
            'id_kelompok_rad' => $this->itemGroupA->id,
            'status' => ActiveFlag::Active,
        ]));
    }

    $countQueries = function (int $perPage): int {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->getJson(route('v1.master-data.radiology-groups.index', ['per_page' => $perPage]))->assertOk();
        $count = count(DB::getQueryLog());
        DB::disableQueryLog();

        return $count;
    };

    expect($countQueries(2))->toBe($countQueries(10));

    $group = RadiologyGroup::query()->firstOrFail();

    $createdDetailTable = ! Schema::hasTable('trx_rad_detail');
    if ($createdDetailTable) {
        Schema::create('trx_rad_detail', function (Blueprint $table): void {
            $table->integer('id', true);
            $table->integer('id_grup_rad')->nullable();
            $table->dateTime('created_at')->useCurrent();
            $table->dateTime('updated_at');
            $table->dateTime('deleted_at');
        });
    }

    $createdImageTable = ! Schema::hasTable('trx_rad_detail_image');
    if ($createdImageTable) {
        Schema::create('trx_rad_detail_image', function (Blueprint $table): void {
            $table->integer('id', true);
            $table->integer('id_group_rad')->nullable();
            $table->dateTime('deleted_at')->nullable();
        });
    }

    $createdCheckTable = ! Schema::hasTable('trx_rad_detail_pemeriksaan');
    if ($createdCheckTable) {
        Schema::create('trx_rad_detail_pemeriksaan', function (Blueprint $table): void {
            $table->integer('id', true);
            $table->integer('id_grup_rad')->nullable();
            $table->dateTime('created_at')->useCurrent();
            $table->dateTime('updated_at');
            $table->dateTime('deleted_at');
        });
    }

    $now = now()->format('Y-m-d H:i:s');
    $detailId = DB::table('trx_rad_detail')->insertGetId([
        'id_grup_rad' => $group->id,
        'created_at' => $now,
        'updated_at' => $now,
        'deleted_at' => DeletedMarker::ZERO,
    ]);
    $imageId = DB::table('trx_rad_detail_image')->insertGetId([
        'id_group_rad' => $group->id,
        'deleted_at' => null,
    ]);
    $checkId = DB::table('trx_rad_detail_pemeriksaan')->insertGetId([
        'id_grup_rad' => $group->id,
        'created_at' => $now,
        'updated_at' => $now,
        'deleted_at' => DeletedMarker::ZERO,
    ]);

    try {
        // 1. Tertahan trx_rad_detail
        $this->deleteJson(route('v1.master-data.radiology-groups.destroy', $group))
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Grup radiologi masih digunakan oleh transaksi pemeriksaan radiologi. Gunakan fitur nonaktifkan status.');

        // 2. Setelah trx_rad_detail terarsip, masih tertahan trx_rad_detail_image (id_group_rad)
        DB::table('trx_rad_detail')->where('id', $detailId)->update(['deleted_at' => $now]);
        $this->deleteJson(route('v1.master-data.radiology-groups.destroy', $group))
            ->assertUnprocessable();

        // 3. Setelah trx_rad_detail_image terarsip, masih tertahan trx_rad_detail_pemeriksaan
        DB::table('trx_rad_detail_image')->where('id', $imageId)->update(['deleted_at' => $now]);
        $this->deleteJson(route('v1.master-data.radiology-groups.destroy', $group))
            ->assertUnprocessable();

        // 4. Tagihan RAD aktif masih memblokir arsip meskipun detail pemeriksaan sudah diarsipkan
        DB::table('trx_rad_detail_pemeriksaan')->where('id', $checkId)->update(['deleted_at' => $now]);

        $createdBilling = ! Schema::hasTable('trx_billing_detail');
        if ($createdBilling) {
            Schema::create('trx_billing_detail', function (Blueprint $table): void {
                $table->integer('id', true);
                $table->integer('id_billing')->nullable();
                $table->string('jenis', 10)->nullable();
                $table->integer('ref_id')->nullable();
                $table->string('nama')->nullable();
                $table->float('harga')->nullable();
                $table->integer('jumlah_item')->nullable();
                $table->float('total')->nullable();
                $table->integer('diskon')->nullable();
                $table->integer('sub_total')->default(0);
                $table->bigInteger('harga_jaspel')->nullable();
                $table->smallInteger('status')->default(1);
                $table->smallInteger('id_user')->nullable();
                $table->dateTime('created_at')->useCurrent();
                $table->dateTime('updated_at')->nullable();
                $table->dateTime('deleted_at')->nullable();
            });
        }

        // Hidupkan kembali detail sementara agar tagihan historis RAD mengambil jasa interpretasi dari grup aktif
        DB::table('trx_rad_detail')->where('id', $detailId)->update(['deleted_at' => DeletedMarker::ZERO]);
        $groupPrice = (int) ($group->harga ?? 0);
        $expectedJaspel = (int) ($group->harga_interpretasi ?? 0);
        $historicalBillingId = DB::table('trx_billing_detail')->insertGetId([
            'id_billing' => 999991,
            'jenis' => 'RAD',
            'ref_id' => $detailId,
            'nama' => $group->nama,
            'harga' => $groupPrice,
            'jumlah_item' => 1,
            'total' => $groupPrice,
            'diskon' => 0,
            'sub_total' => $groupPrice,
            'harga_jaspel' => DB::connection()->getDriverName() === 'mysql' ? 0 : $expectedJaspel,
            'status' => 1,
            'id_user' => $this->staff->id,
            'created_at' => $now,
            'updated_at' => $now,
            'deleted_at' => null,
        ]);

        if (DB::connection()->getDriverName() === 'mysql') {
            expect((int) DB::table('trx_billing_detail')->where('id', $historicalBillingId)->value('harga_jaspel'))
                ->toBe($expectedJaspel);
        }

        DB::table('trx_rad_detail')->where('id', $detailId)->update(['deleted_at' => $now]);

        // Tagihan RAD aktif memblokir arsip walaupun trx_rad_detail telah diarsipkan
        $this->deleteJson(route('v1.master-data.radiology-groups.destroy', $group))
            ->assertUnprocessable();

        // Arsipkan tagihan historis -> grup boleh diarsipkan tanpa mengubah nominal historis
        DB::table('trx_billing_detail')->where('id', $historicalBillingId)->update(['deleted_at' => $now]);

        $this->deleteJson(route('v1.master-data.radiology-groups.destroy', $group))->assertNoContent();
        expect(RadiologyGroup::query()->find($group->id))->toBeNull()
            ->and(RadiologyGroup::query()->withDeleted()->find($group->id)?->status)->toBe(0)
            ->and(RadiologyGroupItemGroup::query()->where('id_grup_rad', $group->id)->count())->toBe(0);

        if (DB::connection()->getDriverName() === 'mysql') {
            expect((int) DB::table('trx_billing_detail')->where('id', $historicalBillingId)->value('harga_jaspel'))
                ->toBe($expectedJaspel);

            // Trigger asli tetap membaca tarif dari detail transaksi dan grup yang diarsipkan.
            $newBillingId = DB::table('trx_billing_detail')->insertGetId([
                'id_billing' => 999990,
                'jenis' => 'RAD',
                'ref_id' => $detailId,
                'nama' => $group->nama,
                'harga' => $groupPrice,
                'jumlah_item' => 1,
                'total' => $groupPrice,
                'diskon' => 0,
                'sub_total' => $groupPrice,
                'harga_jaspel' => 0,
                'status' => 1,
                'id_user' => $this->staff->id,
                'created_at' => $now,
                'updated_at' => $now,
                'deleted_at' => null,
            ]);

            expect((int) DB::table('trx_billing_detail')->where('id', $newBillingId)->value('harga_jaspel'))
                ->toBe($expectedJaspel);

            // Detail baru yang masih merujuk grup tersebut mengikuti aturan yang sama.
            $orphanDetailId = DB::table('trx_rad_detail')->insertGetId([
                'id_grup_rad' => $group->id,
                'created_at' => $now,
                'updated_at' => $now,
                'deleted_at' => DeletedMarker::ZERO,
            ]);
            $orphanBillingId = DB::table('trx_billing_detail')->insertGetId([
                'id_billing' => 999989,
                'jenis' => 'RAD',
                'ref_id' => $orphanDetailId,
                'nama' => $group->nama,
                'harga' => $groupPrice,
                'jumlah_item' => 1,
                'total' => $groupPrice,
                'diskon' => 0,
                'sub_total' => $groupPrice,
                'harga_jaspel' => 0,
                'status' => 1,
                'id_user' => $this->staff->id,
                'created_at' => $now,
                'updated_at' => $now,
                'deleted_at' => null,
            ]);

            expect((int) DB::table('trx_billing_detail')->where('id', $orphanBillingId)->value('harga_jaspel'))
                ->toBe($expectedJaspel);
        }
    } finally {
        if (isset($createdBilling) && $createdBilling) {
            Schema::dropIfExists('trx_billing_detail');
        }
        if ($createdDetailTable) {
            Schema::dropIfExists('trx_rad_detail');
        }
        if ($createdImageTable) {
            Schema::dropIfExists('trx_rad_detail_image');
        }
        if ($createdCheckTable) {
            Schema::dropIfExists('trx_rad_detail_pemeriksaan');
        }
    }
});

it('mempertahankan tarif NULL dan status pemetaan kelompok item nonaktif saat edit atribut grup', function () {
    Auth::signIn($this->staff, menus: [RadiologyGroup::MENU_LINK]);

    $group = Editor::actAs($this->staff->id, fn (): RadiologyGroup => RadiologyGroup::create([
        'nama' => 'Grup Tarif Null',
        'id_kategori_rad' => $this->category->id,
        'id_tipe_rad' => $this->type->id,
        'id_ref_jenis_kegiatan' => $this->activityType->id,
        'harga' => null,
        'harga_interpretasi' => null,
        'status' => 1,
    ]));

    Editor::actAs($this->staff->id, fn (): RadiologyGroupItemGroup => RadiologyGroupItemGroup::create([
        'id_grup_rad' => $group->id,
        'id_kelompok_rad' => $this->itemGroupA->id,
        'status' => ActiveFlag::Active,
    ]));
    Editor::actAs($this->staff->id, fn (): RadiologyGroupItemGroup => RadiologyGroupItemGroup::create([
        'id_grup_rad' => $group->id,
        'id_kelompok_rad' => $this->itemGroupB->id,
        'status' => ActiveFlag::Inactive,
    ]));

    // Detail hanya menampilkan pemetaan aktif (status = 1)
    $this->getJson(route('v1.master-data.radiology-groups.show', $group))
        ->assertOk()
        ->assertJsonPath('data.price', null)
        ->assertJsonPath('data.interpretation_price', null)
        ->assertJsonPath('data.radiology_item_group_ids', [$this->itemGroupA->id])
        ->assertJsonCount(1, 'data.item_groups');

    // Edit nama lewat PUT tanpa menyentuh tarif atau pilihan kelompok item tetap mempertahankan NULL & pemetaan status = 0
    $this->putJson(route('v1.master-data.radiology-groups.update', $group), [
        'name' => 'Grup Tarif Null Revisi',
        'radiology_category_id' => $this->category->id,
        'radiology_type_id' => $this->type->id,
        'activity_type_id' => $this->activityType->id,
        'is_active' => true,
    ])
        ->assertOk()
        ->assertJsonPath('data.name', 'Grup Tarif Null Revisi')
        ->assertJsonPath('data.price', null)
        ->assertJsonPath('data.interpretation_price', null)
        ->assertJsonPath('data.radiology_item_group_ids', [$this->itemGroupA->id]);

    // Meskipun PUT mengirim ulang daftar aktif [itemGroupA], pemetaan B yang status = 0 tetap status = 0 & deleted_at nol
    $this->putJson(route('v1.master-data.radiology-groups.update', $group), [
        'name' => 'Grup Tarif Null Revisi 2',
        'radiology_category_id' => $this->category->id,
        'radiology_type_id' => $this->type->id,
        'activity_type_id' => $this->activityType->id,
        'radiology_item_group_ids' => [$this->itemGroupA->id],
        'is_active' => true,
    ])->assertOk();

    $inactivePivot = RadiologyGroupItemGroup::query()
        ->withDeleted()
        ->where('id_grup_rad', $group->id)
        ->where('id_kelompok_rad', $this->itemGroupB->id)
        ->firstOrFail();

    expect($inactivePivot->status)->toBe(ActiveFlag::Inactive)
        ->and($inactivePivot->deleted_at)->toBe(DeletedMarker::ZERO);

    // Baru aktif kembali jika pengguna memilih itemGroupB secara sengaja
    $this->putJson(route('v1.master-data.radiology-groups.update', $group), [
        'name' => 'Grup Tarif Null Revisi 2',
        'radiology_category_id' => $this->category->id,
        'radiology_type_id' => $this->type->id,
        'activity_type_id' => $this->activityType->id,
        'radiology_item_group_ids' => [$this->itemGroupA->id, $this->itemGroupB->id],
        'is_active' => true,
    ])
        ->assertOk()
        ->assertJsonPath('data.radiology_item_group_ids', [$this->itemGroupA->id, $this->itemGroupB->id]);

    expect(
        RadiologyGroupItemGroup::query()
            ->where('id_grup_rad', $group->id)
            ->where('id_kelompok_rad', $this->itemGroupB->id)
            ->firstOrFail()
            ->status,
    )->toBe(ActiveFlag::Active);
});
