<?php

namespace App\Actions\MasterData\Supplier;

use App\Enums\DeletedMarker;
use App\Models\Scopes\NotDeletedScope;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class SupplierReferences
{
    /** Jalankan selama transaksi setelah baris supplier dikunci. */
    public function exist(int $supplierId): bool
    {
        if (! Schema::hasTable('lgs_faktur')) {
            return false;
        }

        $query = DB::table('lgs_faktur')->where('id_supplier', $supplierId);
        NotDeletedScope::constrain($query, 'deleted_at', DeletedMarker::Null);

        return $query->lockForUpdate()->first(['id']) !== null;
    }
}
