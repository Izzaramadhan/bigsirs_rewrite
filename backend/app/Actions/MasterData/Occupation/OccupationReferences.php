<?php

namespace App\Actions\MasterData\Occupation;

use App\Enums\DeletedMarker;
use App\Models\Scopes\NotDeletedScope;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class OccupationReferences
{
    /** Jalankan selama transaksi setelah baris pekerjaan dikunci. */
    public function exist(int $id): bool
    {
        if (! Schema::hasTable('master_person_index')) {
            return false;
        }

        $query = DB::table('master_person_index')->where('id_pekerjaan', $id);
        NotDeletedScope::constrain($query, 'deleted_at', DeletedMarker::ZeroDate);

        return $query->lockForUpdate()->first(['id_pekerjaan']) !== null;
    }
}
