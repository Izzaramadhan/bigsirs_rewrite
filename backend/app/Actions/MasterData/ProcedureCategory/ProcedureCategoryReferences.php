<?php

namespace App\Actions\MasterData\ProcedureCategory;

use App\Enums\DeletedMarker;
use App\Models\Scopes\NotDeletedScope;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class ProcedureCategoryReferences
{
    /** Jalankan selama transaksi setelah baris kategori tindakan dikunci. */
    public function exist(int $categoryId): bool
    {
        if (! Schema::hasTable('ref_tarif_tindakan')) {
            return false;
        }

        $query = DB::table('ref_tarif_tindakan')->where('id_kategori', $categoryId);
        NotDeletedScope::constrain($query, 'deleted_at', DeletedMarker::ZeroDate);

        return $query->lockForUpdate()->first(['id']) !== null;
    }
}
