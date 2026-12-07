<?php

namespace App\Actions\MasterData\Floor;

use App\Enums\DeletedMarker;
use App\Models\Scopes\NotDeletedScope;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class FloorReferences
{
    /** Jalankan selama transaksi setelah baris lantai dikunci. */
    public function exist(int $floorId): bool
    {
        if (! Schema::hasTable('ref_bangsal')) {
            return false;
        }

        $query = DB::table('ref_bangsal')->where('id_lantai', $floorId);
        NotDeletedScope::constrain($query, 'deleted_at', DeletedMarker::ZeroDate);

        return $query->lockForUpdate()->first(['id']) !== null;
    }
}
