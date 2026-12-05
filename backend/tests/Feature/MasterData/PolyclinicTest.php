<?php

use App\Enums\ActiveFlag;
use App\Enums\DeletedMarker;
use App\Enums\PolyclinicServiceType;
use App\Models\MasterData\Polyclinic;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Support\Auth;

/** @param array<string, mixed> $overrides
 * @return array<string, mixed>
 */
function polyclinicPayload(array $overrides = []): array
{
    return [
        'code' => 'POLI-UMUM',
        'name' => 'Poliklinik Umum',
        'service_type' => 'rawat-jalan',
        ...$overrides,
    ];
}

beforeEach(function () {
    $this->staff = User::factory()->create();
});

it('menolak akses tanpa login', function () {
    $this->getJson(route('v1.master-data.polyclinics.index'))->assertUnauthorized();
    $this->getJson(route('v1.lookups.warehouses'))->assertUnauthorized();
});

it('menolak CRUD, status, dan opsi bagi grup tanpa menu Poliklinik', function () {
    Auth::signIn($this->staff, menus: ['masterdata/kamar/']);
    $polyclinic = Polyclinic::factory()->create();

    $this->getJson(route('v1.master-data.polyclinics.index'))->assertForbidden();
    $this->getJson(route('v1.master-data.polyclinics.show', $polyclinic))->assertForbidden();
    $this->postJson(route('v1.master-data.polyclinics.store'), polyclinicPayload())->assertForbidden();
    $this->putJson(route('v1.master-data.polyclinics.update', $polyclinic), polyclinicPayload())->assertForbidden();
    $this->patchJson(route('v1.master-data.polyclinics.status', $polyclinic), ['is_active' => false])->assertForbidden();
    $this->deleteJson(route('v1.master-data.polyclinics.destroy', $polyclinic))->assertForbidden();
    $this->getJson(route('v1.master-data.polyclinics.service-types'))->assertForbidden();
    $this->getJson(route('v1.lookups.warehouses'))->assertForbidden();
});

describe('Master Poliklinik', function () {
    beforeEach(fn () => Auth::signIn($this->staff, menus: [Polyclinic::MENU_LINK]));

    it('membaca daftar dengan kontrak paginasi dan filter status dari Vue', function () {
        $warehouseId = DB::table('ref_gudang')->insertGetId(['kode' => 'GD-01', 'nama' => 'Gudang Utama']);
        $general = Polyclinic::factory()->create(['nama' => 'Poliklinik Umum', 'id_gudang' => $warehouseId, 'kuota' => 40, 'kuota_jkn' => 15]);
        DB::table('ref_poliklinik')->where('id', $general->id)->update(['deleted_at' => null]);
        Polyclinic::factory()->create(['nama' => 'Poliklinik Gigi', 'kuota' => 30, 'kuota_jkn' => 20]);
        Polyclinic::factory()->create(['nama' => 'Poliklinik Anak', 'kuota' => 15, 'kuota_jkn' => 10, 'status' => ActiveFlag::Inactive]);
        Polyclinic::factory()->create(['nama' => 'Poliklinik Mata'])->delete();

        $this->getJson(route('v1.master-data.polyclinics.index', [
            'page' => 1, 'per_page' => 1, 'sort' => 'name', 'direction' => 'desc',
            'search' => 'Poliklinik', 'is_active' => 'true', 'service_type' => 'rawat-jalan',
        ]))->assertOk()
            ->assertJsonPath('meta.total', 2)
            ->assertJsonPath('meta.last_page', 2)
            ->assertJsonPath('data.0.name', 'Poliklinik Umum')
            ->assertJsonPath('data.0.warehouse.name', 'Gudang Utama')
            ->assertJsonPath('data.0.is_active', true);

        $this->getJson(route('v1.master-data.polyclinics.index', ['is_active' => 'false']))
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.name', 'Poliklinik Anak');

        $this->getJson(route('v1.master-data.polyclinics.index', ['sort' => 'quota', 'direction' => 'desc']))
            ->assertOk()->assertJsonPath('data.0.name', 'Poliklinik Umum');

        $this->getJson(route('v1.master-data.polyclinics.index', ['sort' => 'jkn_quota', 'direction' => 'desc']))
            ->assertOk()->assertJsonPath('data.0.name', 'Poliklinik Gigi');

        $this->getJson(route('v1.master-data.polyclinics.index', ['per_page' => 101, 'sort' => 'invalid', 'is_active' => 'invalid']))
            ->assertUnprocessable()->assertJsonValidationErrors(['per_page', 'sort', 'is_active']);
    });

    it('menyediakan opsi jenis dari enum skema dan gudang yang aktif', function () {
        $warehouse = DB::table('ref_gudang')->insertGetId(['kode' => 'UTM', 'nama' => 'Utama', 'deleted_at' => DeletedMarker::ZERO]);
        DB::table('ref_gudang')->insert(['kode' => 'LAMA', 'nama' => 'Nonaktif', 'status' => '0']);
        DB::table('ref_gudang')->insert(['kode' => 'ARSIP', 'nama' => 'Terhapus', 'deleted_at' => now()->toDateTimeString()]);

        $this->getJson(route('v1.master-data.polyclinics.service-types'))
            ->assertOk()
            ->assertJsonCount(count(PolyclinicServiceType::cases()), 'data')
            ->assertJsonFragment(['value' => 'rawat-jalan', 'label' => 'Rawat Jalan'])
            ->assertJsonMissing(['value' => 'vk']);

        $this->getJson(route('v1.lookups.warehouses'))
            ->assertOk()->assertExactJson(['data' => [['id' => $warehouse, 'code' => 'UTM', 'name' => 'Utama']]]);
    });

    it('membuat poliklinik dengan pemetaan kolom dan audit pengguna', function () {
        $warehouse = DB::table('ref_gudang')->insertGetId(['nama' => 'Gudang Farmasi']);

        $this->postJson(route('v1.master-data.polyclinics.store'), polyclinicPayload([
            'code' => ' poli-01 ',
            'description' => 'Pelayanan umum',
            'warehouse_id' => (string) $warehouse,
            'bpjs_code' => 'BPJS-01',
            'quota' => 45,
            'jkn_quota' => 30,
            'is_visible' => false,
            'is_online_visible' => true,
            'id_user' => 999,
        ]))->assertCreated()
            ->assertJsonPath('data.code', 'POLI-01')
            ->assertJsonPath('data.warehouse_id', $warehouse)
            ->assertJsonPath('data.service_type_label', 'Rawat Jalan')
            ->assertJsonPath('data.is_visible', false)
            ->assertJsonPath('data.is_online_visible', true)
            ->assertJsonPath('data.is_active', true);

        $this->assertDatabaseHas('ref_poliklinik', [
            'kode' => 'POLI-01',
            'nama' => 'Poliklinik Umum',
            'jenis' => 'rawat-jalan',
            'id_gudang' => $warehouse,
            'status_gudang' => '1',
            'tampil' => '0',
            'tampil_antrian' => 0,
            'tampil_online' => 1,
            'kuota' => 45,
            'kuota_jkn' => 30,
            'kode_bpjs' => 'BPJS-01',
            'id_user' => $this->staff->id,
        ]);
    });

    it('memvalidasi isian wajib dan batas skema SIMRS', function () {
        $this->postJson(route('v1.master-data.polyclinics.store'), [])
            ->assertUnprocessable()->assertJsonValidationErrors(['code', 'name', 'service_type']);

        $this->postJson(route('v1.master-data.polyclinics.store'), polyclinicPayload([
            'code' => str_repeat('A', 12),
            'name' => str_repeat('A', 51),
            'service_type' => 'vk',
            'description' => str_repeat('A', 101),
            'warehouse_id' => 1234,
            'quota' => -1,
            'jkn_quota' => 2147483648,
        ]))->assertUnprocessable()
            ->assertJsonValidationErrors(['code', 'name', 'service_type', 'description', 'warehouse_id', 'quota', 'jkn_quota']);

        $this->postJson(route('v1.master-data.polyclinics.store'), polyclinicPayload(['name' => "Poliklinik \u{1F600}"]))
            ->assertUnprocessable()->assertJsonValidationErrors('name');
    });

    it('menolak kode ganda termasuk kode lama berhuruf kecil dan mengabaikan arsip', function () {
        $polyclinic = Polyclinic::factory()->create(['kode' => 'poli-umum']);

        $this->postJson(route('v1.master-data.polyclinics.store'), polyclinicPayload())
            ->assertUnprocessable()->assertJsonValidationErrors('code');

        $polyclinic->delete();

        $this->postJson(route('v1.master-data.polyclinics.store'), polyclinicPayload())->assertCreated();
    });

    it('menolak pemilihan gudang terhapus', function () {
        $warehouse = DB::table('ref_gudang')->insertGetId(['nama' => 'Gudang terhapus', 'deleted_at' => now()->toDateTimeString()]);

        $this->postJson(route('v1.master-data.polyclinics.store'), polyclinicPayload(['warehouse_id' => $warehouse]))
            ->assertUnprocessable()->assertJsonValidationErrors('warehouse_id');
    });

    it('membaca detail dan memperbarui isian tanpa menimpa hierarki atau identitas integrasi', function () {
        $warehouse = DB::table('ref_gudang')->insertGetId(['nama' => 'Gudang Farmasi']);
        $polyclinic = Polyclinic::factory()->create(['kode' => 'POLI-UMUM', 'id_gudang' => $warehouse, 'kuota' => 45, 'status_gudang' => '1']);
        DB::table('ref_poliklinik')->where('id', $polyclinic->id)->update(['parent_id' => 'INDUK', 'fhir_resource_id' => 'ID-SIMRS']);

        $this->getJson(route('v1.master-data.polyclinics.show', $polyclinic))
            ->assertOk()->assertJsonPath('data.id', $polyclinic->id);

        $this->putJson(route('v1.master-data.polyclinics.update', $polyclinic), polyclinicPayload([
            'name' => 'Poliklinik Umum Baru',
            'warehouse_id' => null,
            'parent_id' => 'LAIN',
            'fhir_resource_id' => 'LAIN',
        ]))->assertOk()->assertJsonPath('data.name', 'Poliklinik Umum Baru')->assertJsonPath('data.warehouse', null);

        $this->patchJson(route('v1.master-data.polyclinics.update', $polyclinic), ['quota' => 55])
            ->assertOk()->assertJsonPath('data.quota', 55);

        $this->assertDatabaseHas('ref_poliklinik', [
            'id' => $polyclinic->id,
            'id_gudang' => null,
            'status_gudang' => '0',
            'kuota' => 55,
            'parent_id' => 'INDUK',
            'fhir_resource_id' => 'ID-SIMRS',
            'id_user' => $this->staff->id,
        ]);
    });

    it('mengubah status tanpa mengarsipkan poliklinik', function () {
        $polyclinic = Polyclinic::factory()->create();

        $this->patchJson(route('v1.master-data.polyclinics.status', $polyclinic), [])->assertUnprocessable();
        $this->patchJson(route('v1.master-data.polyclinics.status', $polyclinic), ['is_active' => false])
            ->assertOk()->assertJsonPath('data.is_active', false);

        expect($polyclinic->refresh()->status)->toBe(ActiveFlag::Inactive)
            ->and($polyclinic->isDeleted())->toBeFalse();
    });

    it('mencegah hapus poliklinik yang menjadi induk via ID atau kode', function (string $reference) {
        $polyclinic = Polyclinic::factory()->create(['kode' => 'INDUK']);
        $child = Polyclinic::factory()->create();
        DB::table('ref_poliklinik')->where('id', $child->id)->update([
            'parent_id' => $reference === 'id' ? (string) $polyclinic->id : 'INDUK',
        ]);

        $this->deleteJson(route('v1.master-data.polyclinics.destroy', $polyclinic))->assertUnprocessable();
        expect($polyclinic->refresh()->isDeleted())->toBeFalse();
    })->with(['id', 'kode']);

    it('menolak hapus bila masih ada jadwal dokter aktif pada skema MySQL', function () {
        if (! Schema::hasTable('trx_jadwal_dokter')) {
            $this->markTestSkipped('Jadwal dokter tersedia pada dump MySQL SIMRS.');
        }

        $polyclinic = Polyclinic::factory()->create();
        DB::table('trx_jadwal_dokter')->insert([
            'id_poliklinik' => $polyclinic->id,
            'hari_praktik' => 'Senin',
            'status' => '1',
            'deleted_at' => DeletedMarker::ZERO,
        ]);

        $this->deleteJson(route('v1.master-data.polyclinics.destroy', $polyclinic))->assertUnprocessable();
        $this->assertDatabaseHas('ref_poliklinik', ['id' => $polyclinic->id, 'status' => '1', 'deleted_at' => DeletedMarker::ZERO]);
    });

    it('mengarsipkan poliklinik dan menyembunyikannya dari rute detail', function () {
        $polyclinic = Polyclinic::factory()->create();
        $detail = route('v1.master-data.polyclinics.show', $polyclinic);

        $this->deleteJson(route('v1.master-data.polyclinics.destroy', $polyclinic))->assertNoContent();
        $this->getJson($detail)->assertNotFound();

        $stored = Polyclinic::query()->withDeleted()->findOrFail($polyclinic->id);
        expect($stored->isDeleted())->toBeTrue();
        $this->assertDatabaseHas('ref_poliklinik', ['id' => $polyclinic->id, 'status' => '0', 'id_user' => $this->staff->id]);
    });

    it('mengadopsi tabel dari dump lama tanpa mengubah isinya saat migrasi atau rollback', function () {
        $polyclinic = Polyclinic::factory()->create();
        $migration = require database_path('migrations/2026_12_04_000001_create_ref_poliklinik_table.php');

        $migration->up();
        $migration->down();

        $this->assertDatabaseHas('ref_poliklinik', ['id' => $polyclinic->id, 'kode' => $polyclinic->kode]);
    });
});
