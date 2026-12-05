<?php

namespace App\Actions\MasterData\TariffType;

use App\Enums\DeletedMarker;
use App\Models\Scopes\NotDeletedScope;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class TariffTypeReferences
{
    /** Jalankan selama transaksi setelah baris jenis tarif dikunci. */
    public function exist(int $tariffTypeId): bool
    {
        foreach (['ref_tarif_tindakan', 'ref_tarif_lab', 'ref_tarif_rad'] as $table) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            $query = DB::table($table)->where('id_jenis_tarif', $tariffTypeId);
            NotDeletedScope::constrain($query, 'deleted_at', DeletedMarker::ZeroDate);

            if ($query->lockForUpdate()->first(['id']) !== null) {
                return true;
            }
        }

        return false;
    }

    /** @param array<int, int> $pivotIds */
    public function pivotsInUse(array $pivotIds): bool
    {
        if ($pivotIds === [] || ! Schema::hasTable('map_tarif_tindakan_komponen')) {
            return false;
        }

        $query = DB::table('map_tarif_tindakan_komponen')->whereIn('id_map_jenis_tarif_komponen', $pivotIds);
        NotDeletedScope::constrain($query, 'deleted_at', DeletedMarker::Null);

        return $query->lockForUpdate()->first(['id']) !== null;
    }
}
