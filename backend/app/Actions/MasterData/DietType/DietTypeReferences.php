<?php

namespace App\Actions\MasterData\DietType;

use App\Enums\DeletedMarker;
use App\Models\Scopes\NotDeletedScope;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class DietTypeReferences
{
    /** Jalankan selama transaksi setelah baris asuhan gizi dikunci. */
    public function exist(int $id): bool
    {
        if (! Schema::hasTable('trx_diet')) {
            return false;
        }

        $query = DB::table('trx_diet')->where('id_jenis_diet', $id);
        NotDeletedScope::constrain($query, 'deleted_at', DeletedMarker::Null);

        return $query->lockForUpdate()->first(['id_jenis_diet']) !== null;
    }
}
