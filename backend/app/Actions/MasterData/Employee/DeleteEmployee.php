<?php

namespace App\Actions\MasterData\Employee;

use App\Enums\ActiveFlag;
use App\Enums\DeletedMarker;
use App\Exceptions\BusinessRuleException;
use App\Models\MasterData\Doctor;
use App\Models\MasterData\Employee;
use App\Models\MasterData\MasterPersonIndex;
use App\Models\Scopes\NotDeletedScope;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class DeleteEmployee
{
    public function __construct(private readonly EmployeeReferences $references) {}

    public function handle(Employee $employee): void
    {
        DB::transaction(function () use ($employee): void {
            $locked = Employee::query()->whereKey($employee->id)->lockForUpdate()->firstOrFail();

            if ($this->references->exist($locked->id)) {
                throw new BusinessRuleException('Pegawai masih memiliki akun pengguna, catatan pelayanan, atau transaksi terkait. Gunakan fitur nonaktifkan status.');
            }

            $mpiId = $locked->id_mpi;

            $locked->update([
                'status' => ActiveFlag::Inactive,
                'deleted_at' => $locked->freshTimestampString(),
            ]);

            if ($mpiId !== null && $this->shouldArchiveExclusiveMpi($mpiId)) {
                $mpi = MasterPersonIndex::query()->whereKey($mpiId)->lockForUpdate()->first();
                if ($mpi !== null && $mpi->jenis_person === 'karyawan') {
                    $mpi->update(['status' => ActiveFlag::Inactive]);
                    $mpi->delete();
                }
            }
        }, 3);
    }

    private function shouldArchiveExclusiveMpi(int $mpiId): bool
    {
        if (Employee::query()->where('id_mpi', $mpiId)->lockForUpdate()->first(['id']) !== null) {
            return false;
        }

        if (Doctor::query()->where('id_mpi', $mpiId)->lockForUpdate()->first(['id']) !== null) {
            return false;
        }

        foreach (['ref_pasien', 'trx_bukti_daftar'] as $table) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            $query = DB::table($table)->where('id_mpi', $mpiId);
            if (Schema::hasColumn($table, 'deleted_at')) {
                NotDeletedScope::constrain($query, 'deleted_at', DeletedMarker::ZeroDate);
            }

            if ($query->lockForUpdate()->first(['id']) !== null) {
                return false;
            }
        }

        return true;
    }
}
