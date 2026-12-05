<?php

namespace App\Actions\MasterData\Doctor;

use App\Enums\ActiveFlag;
use App\Enums\DeletedMarker;
use App\Models\Scopes\NotDeletedScope;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class DoctorReferences
{
    /** Jalankan selama transaksi setelah baris dokter dikunci. */
    public function exist(int $doctorId): bool
    {
        foreach ([
            'trx_jadwal_dokter' => 'id_dokter',
            'trx_jadwal_dokter_igd' => 'id_dokter',
            'trx_visit' => 'id_dokter',
            'trx_antrian' => 'id_dokter',
            'trx_pendaftaran_online' => 'id_dokter',
            'trx_admisi' => 'id_dokter_kontrol',
            'trx_cppt' => 'id_dokter',
            'map_koas_dpjp' => 'id_dokter',
        ] as $table => $column) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            $query = DB::table($table)->where($column, $doctorId);

            if ($table === 'trx_jadwal_dokter') {
                $query->where('status', ActiveFlag::Active->value);
            } elseif ($table === 'trx_jadwal_dokter_igd') {
                if (Schema::hasColumn($table, 'status')) {
                    $query->where('status', ActiveFlag::Active->value);
                }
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
