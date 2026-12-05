<?php

namespace App\Actions\MasterData\Doctor;

use App\Enums\ActiveFlag;
use App\Enums\DeletedMarker;
use App\Exceptions\BusinessRuleException;
use App\Models\MasterData\Doctor;
use App\Models\MasterData\Employee;
use App\Models\MasterData\MasterPersonIndex;
use App\Models\Scopes\NotDeletedScope;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class DeleteDoctor
{
    public function __construct(private readonly DoctorReferences $references) {}

    public function handle(Doctor $doctor): void
    {
        DB::transaction(function () use ($doctor): void {
            $locked = Doctor::query()->whereKey($doctor->id)->lockForUpdate()->firstOrFail();

            if ($this->references->exist($locked->id)) {
                throw new BusinessRuleException('Dokter masih memiliki jadwal, antrian, kunjungan, atau rekam medis terkait. Gunakan fitur nonaktifkan status.');
            }

            $mpiId = $locked->id_mpi;

            $locked->update(['status' => ActiveFlag::Inactive]);
            $locked->delete();

            if ($mpiId !== null && $this->shouldArchiveExclusiveMpi($mpiId)) {
                $mpi = MasterPersonIndex::query()->whereKey($mpiId)->lockForUpdate()->first();
                if ($mpi !== null && $mpi->jenis_person === 'dokter') {
                    $mpi->update(['status' => ActiveFlag::Inactive]);
                    $mpi->delete();
                }
            }
        }, 3);
    }

    private function shouldArchiveExclusiveMpi(int $mpiId): bool
    {
        if (Doctor::query()->where('id_mpi', $mpiId)->lockForUpdate()->first(['id']) !== null) {
            return false;
        }

        if (Schema::hasTable('ref_pegawai') && Employee::query()->where('id_mpi', $mpiId)->lockForUpdate()->first(['id']) !== null) {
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
