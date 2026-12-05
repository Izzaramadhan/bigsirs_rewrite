<?php

namespace App\Actions\MasterData\Education;

use App\Enums\DeletedMarker;
use App\Models\Scopes\NotDeletedScope;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class EducationReferences
{
    /** Jalankan selama transaksi setelah baris pendidikan dikunci. */
    public function exist(int $id): bool
    {
        if (! Schema::hasTable('master_person_index')) {
            return false;
        }

        $query = DB::table('master_person_index')->where('id_pendidikan', $id);
        NotDeletedScope::constrain($query, 'deleted_at', DeletedMarker::ZeroDate);

        return $query->lockForUpdate()->first(['id_pendidikan']) !== null;
    }
}
