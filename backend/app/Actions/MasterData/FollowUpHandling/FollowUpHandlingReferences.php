<?php

namespace App\Actions\MasterData\FollowUpHandling;

use App\Enums\DeletedMarker;
use App\Models\Scopes\NotDeletedScope;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class FollowUpHandlingReferences
{
    /** Jalankan selama transaksi setelah baris penanganan lanjutan dikunci. */
    public function exist(int $followUpHandlingId): bool
    {
        if (! Schema::hasTable('trx_visit')) {
            return false;
        }

        $query = DB::table('trx_visit')->where('id_penanganan_lanjutan', $followUpHandlingId);
        NotDeletedScope::constrain($query, 'deleted_at', DeletedMarker::ZeroDate);

        return $query->lockForUpdate()->first(['id']) !== null;
    }
}
