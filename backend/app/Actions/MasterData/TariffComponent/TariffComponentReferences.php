<?php

namespace App\Actions\MasterData\TariffComponent;

use App\Enums\DeletedMarker;
use App\Models\Scopes\NotDeletedScope;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class TariffComponentReferences
{
    /** Jalankan selama transaksi setelah baris komponen dikunci. */
    public function exist(int $componentId): bool
    {
        if (! Schema::hasTable('map_jenis_tarif_komponen')) {
            return false;
        }

        $query = DB::table('map_jenis_tarif_komponen')->where('id_komponen', $componentId);
        NotDeletedScope::constrain($query, 'deleted_at', DeletedMarker::Null);

        return $query->lockForUpdate()->first(['id']) !== null;
    }
}
