<?php

namespace App\Actions\MasterData\MedicalProcedure;

use App\Enums\DeletedMarker;
use App\Models\Scopes\NotDeletedScope;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class MedicalProcedureReferences
{
    /** Jalankan selama transaksi setelah baris tindakan dikunci. */
    public function exist(int $procedureId): bool
    {
        $checks = [
            ['table' => 'map_paket_tindakan', 'column' => 'id_ref_tarif_tindakan', 'marker' => DeletedMarker::Null],
            ['table' => 'map_ref_tindakan_user', 'column' => 'id_ref_tindakan', 'marker' => DeletedMarker::ZeroDate],
            ['table' => 'trx_tindakan', 'column' => 'id_tindakan', 'marker' => DeletedMarker::ZeroDate],
            ['table' => 'trx_tindakan_luar_detail', 'column' => 'id_ref_tarif_tindakan', 'marker' => DeletedMarker::Null],
        ];

        foreach ($checks as $check) {
            if (! Schema::hasTable($check['table'])) {
                continue;
            }

            $query = DB::table($check['table'])->where($check['column'], $procedureId);
            NotDeletedScope::constrain($query, 'deleted_at', $check['marker']);

            if ($query->lockForUpdate()->first(['id']) !== null) {
                return true;
            }
        }

        return false;
    }
}
