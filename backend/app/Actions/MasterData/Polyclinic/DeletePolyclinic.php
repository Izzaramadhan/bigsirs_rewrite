<?php

namespace App\Actions\MasterData\Polyclinic;

use App\Enums\ActiveFlag;
use App\Enums\DeletedMarker;
use App\Exceptions\BusinessRuleException;
use App\Models\MasterData\Polyclinic;
use App\Models\Scopes\NotDeletedScope;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class DeletePolyclinic
{
    public function handle(Polyclinic $polyclinic): void
    {
        DB::transaction(function () use ($polyclinic): void {
            $locked = Polyclinic::query()->whereKey($polyclinic->id)->lockForUpdate()->firstOrFail();
            $parentKeys = [(string) $locked->id];

            if ($locked->kode !== null && $locked->kode !== '') {
                $parentKeys[] = $locked->kode;
            }

            // Data historis dapat menunjuk induk melalui ID maupun kode.
            if (Polyclinic::query()->whereIn('parent_id', $parentKeys)->lockForUpdate()->first(['id']) !== null) {
                throw new BusinessRuleException('Poliklinik masih memiliki sub-poliklinik.');
            }

            if ($this->hasTransactionalDependencies($locked->id)) {
                throw new BusinessRuleException('Poliklinik masih memiliki jadwal, tarif, atau riwayat pelayanan terkait. Gunakan fitur nonaktifkan status.');
            }

            $locked->update(['status' => ActiveFlag::Inactive]);
            $locked->delete();
        }, 3);
    }

    private function hasTransactionalDependencies(int $polyclinicId): bool
    {
        foreach ([
            'trx_jadwal_dokter' => 'id_poliklinik',
            'trx_visit' => 'id_poliklinik',
            'map_tarif_tindakan_poliklinik' => 'id_poliklinik',
            'trx_antrian' => 'id_poliklinik',
            'trx_pendaftaran_online' => 'id_poliklinik',
            'trx_admisi' => 'id_poliklinik_kontrol',
        ] as $table => $column) {
            // SQLite pengujian tidak memuat dump tabel transaksi SIMRS.
            if (! Schema::hasTable($table)) {
                continue;
            }

            $query = DB::table($table)->where($column, $polyclinicId);

            if ($table === 'trx_jadwal_dokter') {
                $query->where('status', ActiveFlag::Active);
            } else {
                NotDeletedScope::constrain($query, 'deleted_at', DeletedMarker::ZeroDate);
            }

            if ($query->lockForUpdate()->first([$column]) !== null) {
                return true;
            }
        }

        return false;
    }
}
