<?php

namespace App\Actions\MasterData\MedicineCategory;

use App\Enums\DeletedMarker;
use App\Models\Scopes\NotDeletedScope;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class MedicineCategoryReferences
{
    /** Jalankan selama transaksi setelah baris kategori obat dikunci. */
    public function exist(int $categoryId): bool
    {
        return $this->hasActiveRows('ref_obat', 'id_kategori_obat', DeletedMarker::Null, $categoryId)
            || $this->hasActiveRows('ref_obat_ori', 'id_kategori_obat', DeletedMarker::Null, $categoryId);
    }

    private function hasActiveRows(string $table, string $column, DeletedMarker $marker, int $categoryId): bool
    {
        if (! Schema::hasTable($table)) {
            return false;
        }

        $query = DB::table($table)->where($column, $categoryId);
        NotDeletedScope::constrain($query, 'deleted_at', $marker);

        return $query->lockForUpdate()->first(['id']) !== null;
    }
}
