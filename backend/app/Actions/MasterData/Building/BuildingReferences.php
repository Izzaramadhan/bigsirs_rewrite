<?php

namespace App\Actions\MasterData\Building;

use App\Enums\DeletedMarker;
use App\Models\Scopes\NotDeletedScope;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class BuildingReferences
{
    /** Jalankan selama transaksi setelah baris gedung dikunci. */
    public function exist(int $buildingId): bool
    {
        if (! Schema::hasTable('ref_lantai')) {
            return false;
        }

        $query = DB::table('ref_lantai')->where('id_gedung', $buildingId);
        NotDeletedScope::constrain($query, 'deleted_at', DeletedMarker::ZeroDate);

        return $query->lockForUpdate()->first(['id']) !== null;
    }
}
