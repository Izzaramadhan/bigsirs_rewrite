<?php

namespace App\Actions\MasterData\LaboratoryCategory;

use App\Enums\DeletedMarker;
use App\Models\Scopes\NotDeletedScope;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class LaboratoryCategoryReferences
{
    /** Jalankan selama transaksi setelah baris kategori lab dikunci. */
    public function exist(int $categoryId): bool
    {
        return $this->hasActiveRows('ref_grup_lab', $categoryId)
            || $this->hasActiveRows('ref_lab', $categoryId);
    }

    private function hasActiveRows(string $table, int $categoryId): bool
    {
        if (! Schema::hasTable($table)) {
            return false;
        }

        $query = DB::table($table)->where('id_kategori_lab', $categoryId);
        NotDeletedScope::constrain($query, 'deleted_at', DeletedMarker::Null);

        return $query->lockForUpdate()->first(['id']) !== null;
    }
}
