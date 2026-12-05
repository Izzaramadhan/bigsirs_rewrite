<?php

namespace App\Actions\MasterData\ServiceType;

use App\Enums\DeletedMarker;
use App\Models\Scopes\NotDeletedScope;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class ServiceTypeReferences
{
    /** Jalankan selama transaksi setelah baris jenis layanan dikunci. */
    public function exist(int $id): bool
    {
        if (! Schema::hasTable('trx_visit')) {
            return false;
        }

        $query = DB::table('trx_visit')->where('id_jenis_layanan', $id);
        NotDeletedScope::constrain($query, 'deleted_at', DeletedMarker::ZeroDate);

        return $query->lockForUpdate()->first(['id_jenis_layanan']) !== null;
    }
}
