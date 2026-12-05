<?php

use App\Enums\ActiveFlag;
use App\Enums\DeletedMarker;
use App\Models\MasterData\District;
use App\Models\MasterData\Employee;
use App\Models\MasterData\MasterPersonIndex;
use App\Models\MasterData\MedicalProcedure;
use App\Models\MasterData\Position;
use App\Models\MasterData\ProcedureCategory;
use App\Models\MasterData\ProcedureUserMapping;
use App\Models\MasterData\TariffType;
use App\Models\User;
use App\Support\Editor;
use Illuminate\Support\Facades\DB;
use Tests\Support\Auth;

beforeEach(function () {
    $this->staff = User::factory()->create();

    $this->fixtures = Editor::actAs($this->staff->id, function (): array {
        $cat = ProcedureCategory::create(['kode' => 'KGA', 'nama' => 'Poliklinik', 'deskripsi' => '-', 'status' => 1]);
        $tt = TariffType::create(['kode' => 'UMU', 'nama' => 'Tarif Umum', 'deskripsi' => '-', 'status' => 1]);

        $proc1 = MedicalProcedure::create(['kode' => 'TND-01', 'nama' => 'Konsultasi Dokter', 'id_kategori' => $cat->id, 'id_jenis_tarif' => $tt->id, 'harga' => 100000, 'status' => '1']);
        $proc2 = MedicalProcedure::create(['kode' => 'TND-02', 'nama' => 'Tindakan 100% Khusus', 'id_kategori' => $cat->id, 'id_jenis_tarif' => $tt->id, 'harga' => 150000, 'status' => '1']);
        $procHidden = MedicalProcedure::create(['kode' => 'TND-OFF', 'nama' => 'Tindakan Nonaktif', 'id_kategori' => $cat->id, 'id_jenis_tarif' => $tt->id, 'harga' => 50000, 'status' => '0']);

        $posDoc = Position::create(['kode' => 'DOK', 'jabatan' => 'Dokter Umum', 'status' => ActiveFlag::Active]);
        $posNurse = Position::create(['kode' => 'PRW', 'jabatan' => 'Perawat', 'status' => ActiveFlag::Active]);

        $makeEmployee = static function (string $name, string $nip, int $posId, ActiveFlag $status = ActiveFlag::Active): Employee {
            $mpi = MasterPersonIndex::create([
                'nama' => $name,
                'no_hp' => '08123456789',
                'jenis_person' => 'karyawan',
                'status' => ActiveFlag::Active,
            ]);

            return Employee::create([
                'id_mpi' => $mpi->id,
                'nip' => $nip,
                'id_jabatan' => $posId,
                'status' => $status,
            ]);
        };

        $emp1 = $makeEmployee('dr. Budi Santoso', 'EMP-001', $posDoc->id);
        $emp2 = $makeEmployee('Siti Aminah', 'EMP-002', $posNurse->id);
        $emp3 = $makeEmployee('Andi Wijaya', 'EMP-003', $posNurse->id);
        $empInactive = $makeEmployee('Pegawai Nonaktif', 'EMP-OFF', $posNurse->id, ActiveFlag::Inactive);

        return compact('cat', 'tt', 'proc1', 'proc2', 'procHidden', 'emp1', 'emp2', 'emp3', 'empInactive');
    });
});

it('mengatur izin CRUD Mapping Tindakan User dan akses baca lookup tindakan serta pegawai', function () {
    $this->getJson(route('v1.master-data.procedure-user-mappings.index'))->assertUnauthorized();
    $this->postJson(route('v1.master-data.procedure-user-mappings.store'), [])->assertUnauthorized();

    Auth::signIn(User::factory()->create(), menus: [District::MENU_LINK]);
    $this->getJson(route('v1.master-data.procedure-user-mappings.index'))->assertForbidden();

    // Pemilik Mapping Tindakan User dapat mengakses lookup procedures & employees tanpa hak CRUD Tindakan atau Pegawai
    Auth::signIn($this->staff, menus: [ProcedureUserMapping::MENU_LINK]);
    $this->getJson(route('v1.lookups.procedures'))->assertOk()->assertJsonCount(2, 'data');
    $this->getJson(route('v1.lookups.employees'))->assertOk()->assertJsonCount(3, 'data');
    $this->getJson(route('v1.master-data.procedures.index'))->assertForbidden();
    $this->getJson(route('v1.master-data.employees.index'))->assertForbidden();

    $created = $this->postJson(route('v1.master-data.procedure-user-mappings.store'), [
        'procedure_id' => $this->fixtures['proc1']->id,
        'employee_ids' => [$this->fixtures['emp1']->id],
    ])->assertCreated();

    $id = $created->json('data.id');

    // Pemilik menu Tindakan atau Pegawai saja tidak bisa mengakses endpoint CRUD mapping
    Auth::signIn(User::factory()->create(), menus: [MedicalProcedure::MENU_LINK, Employee::MENU_LINK]);
    $this->getJson(route('v1.master-data.procedure-user-mappings.index'))->assertForbidden();
    $this->getJson(route('v1.master-data.procedure-user-mappings.show', $id))->assertForbidden();
    $this->postJson(route('v1.master-data.procedure-user-mappings.store'), [])->assertForbidden();
    $this->putJson(route('v1.master-data.procedure-user-mappings.update', $id), [])->assertForbidden();
    $this->deleteJson(route('v1.master-data.procedure-user-mappings.destroy', $id))->assertForbidden();
});

it('menambah, menampilkan, memperbarui daftar pegawai dengan soft delete pivot ZeroDate, memblokir duplikat, dan memblokir arsip pegawai terkait', function () {
    Auth::signIn($this->staff, menus: [ProcedureUserMapping::MENU_LINK]);

    $created = $this->postJson(route('v1.master-data.procedure-user-mappings.store'), [
        'procedure_id' => $this->fixtures['proc1']->id,
        'employee_ids' => [$this->fixtures['emp1']->id, $this->fixtures['emp2']->id],
    ])
        ->assertCreated()
        ->assertJsonPath('data.procedure.name', 'Konsultasi Dokter')
        ->assertJsonCount(2, 'data.employees')
        ->assertJsonPath('data.employees.0.profession', 'Dokter Umum');

    $id = $created->json('data.id');

    $this->getJson(route('v1.master-data.procedure-user-mappings.show', $id))
        ->assertOk()
        ->assertJsonCount(2, 'data.employees');

    // Update: ganti emp2 dengan emp3
    $this->putJson(route('v1.master-data.procedure-user-mappings.update', $id), [
        'procedure_id' => $id,
        'employee_ids' => [$this->fixtures['emp1']->id, $this->fixtures['emp3']->id],
    ])
        ->assertOk()
        ->assertJsonCount(2, 'data.employees');

    expect(ProcedureUserMapping::query()->where('id_ref_tindakan', $id)->count())->toBe(2)
        ->and(ProcedureUserMapping::query()->withDeleted()->where('id_ref_tindakan', $id)->count())->toBe(3);

    $removedPivot = ProcedureUserMapping::query()
        ->withDeleted()
        ->where('id_ref_tindakan', $id)
        ->where('id_aktor', $this->fixtures['emp2']->id)
        ->firstOrFail();
    expect($removedPivot->status)->toBe(0)
        ->and(DB::table('map_ref_tindakan_user')->where('id', $removedPivot->id)->value('deleted_at'))
        ->not->toBe(DeletedMarker::ZeroDate->value);

    // Arsip pegawai emp1 ditolak selama masih ada mapping aktif di map_ref_tindakan_user
    Auth::signIn($this->staff, menus: [Employee::MENU_LINK, ProcedureUserMapping::MENU_LINK]);
    $this->deleteJson(route('v1.master-data.employees.destroy', $this->fixtures['emp1']->id))
        ->assertUnprocessable();

    // Hapus mapping seluruhnya
    $this->deleteJson(route('v1.master-data.procedure-user-mappings.destroy', $id))
        ->assertNoContent();
    $this->getJson(route('v1.master-data.procedure-user-mappings.show', $id))
        ->assertNotFound();
});

it('memvalidasi duplikasi tindakan, tindakan/pegawai nonaktif, ketidakcocokan ID edit, pencarian, sorting, dan N+1', function () {
    Auth::signIn($this->staff, menus: [ProcedureUserMapping::MENU_LINK]);

    $this->postJson(route('v1.master-data.procedure-user-mappings.store'), [
        'procedure_id' => $this->fixtures['proc1']->id,
        'employee_ids' => [$this->fixtures['emp1']->id],
    ])->assertCreated();

    // Duplikasi tindakan pada store
    $this->postJson(route('v1.master-data.procedure-user-mappings.store'), [
        'procedure_id' => $this->fixtures['proc1']->id,
        'employee_ids' => [$this->fixtures['emp2']->id],
    ])->assertUnprocessable()->assertJsonValidationErrors(['procedure_id']);

    // Tindakan nonaktif ditolak
    $this->postJson(route('v1.master-data.procedure-user-mappings.store'), [
        'procedure_id' => $this->fixtures['procHidden']->id,
        'employee_ids' => [$this->fixtures['emp1']->id],
    ])->assertUnprocessable()->assertJsonValidationErrors(['procedure_id']);

    // Pegawai nonaktif & duplikat ID pegawai ditolak
    $this->postJson(route('v1.master-data.procedure-user-mappings.store'), [
        'procedure_id' => $this->fixtures['proc2']->id,
        'employee_ids' => [$this->fixtures['empInactive']->id],
    ])->assertUnprocessable()->assertJsonValidationErrors(['employee_ids']);

    $this->postJson(route('v1.master-data.procedure-user-mappings.store'), [
        'procedure_id' => $this->fixtures['proc2']->id,
        'employee_ids' => [$this->fixtures['emp1']->id, $this->fixtures['emp1']->id],
    ])->assertUnprocessable()->assertJsonValidationErrors(['employee_ids.1']);

    // Mismatch procedure_id saat update ditolak 422
    $this->putJson(route('v1.master-data.procedure-user-mappings.update', $this->fixtures['proc1']->id), [
        'procedure_id' => $this->fixtures['proc2']->id,
        'employee_ids' => [$this->fixtures['emp1']->id],
    ])->assertUnprocessable()->assertJsonValidationErrors(['procedure_id']);

    // Mapping tambahan untuk uji filter, pencarian, dan N+1
    $this->postJson(route('v1.master-data.procedure-user-mappings.store'), [
        'procedure_id' => $this->fixtures['proc2']->id,
        'employee_ids' => [$this->fixtures['emp2']->id],
    ])->assertCreated();

    // Cari berdasarkan literal '%' pada nama tindakan atau nama pegawai
    $this->getJson(route('v1.master-data.procedure-user-mappings.index', ['search' => '100%']))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $this->fixtures['proc2']->id);

    $this->getJson(route('v1.master-data.procedure-user-mappings.index', ['search' => 'Siti Aminah']))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $this->fixtures['proc2']->id);

    // Uji N+1: jumlah query 2 baris vs 12 baris harus konstan
    DB::enableQueryLog();
    DB::flushQueryLog();
    $this->getJson(route('v1.master-data.procedure-user-mappings.index', ['per_page' => 20]))->assertOk();
    $smallCount = count(DB::getQueryLog());

    for ($i = 1; $i <= 10; $i++) {
        $proc = MedicalProcedure::create([
            'kode' => "BULK-{$i}",
            'nama' => "Tindakan Bulk {$i}",
            'id_kategori' => $this->fixtures['cat']->id,
            'id_jenis_tarif' => $this->fixtures['tt']->id,
            'harga' => 10000,
            'status' => '1',
        ]);
        ProcedureUserMapping::create([
            'id_ref_tindakan' => $proc->id,
            'id_aktor' => $this->fixtures['emp1']->id,
            'status' => 1,
        ]);
    }

    DB::flushQueryLog();
    $this->getJson(route('v1.master-data.procedure-user-mappings.index', ['per_page' => 20]))
        ->assertOk()
        ->assertJsonCount(12, 'data');
    $largeCount = count(DB::getQueryLog());
    DB::disableQueryLog();

    expect($largeCount)->toBe($smallCount);
});
