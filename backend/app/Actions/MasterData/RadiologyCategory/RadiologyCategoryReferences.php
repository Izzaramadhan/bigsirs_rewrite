<?php

namespace App\Actions\MasterData\RadiologyCategory;

use App\Enums\DeletedMarker;
use App\Models\Scopes\NotDeletedScope;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class RadiologyCategoryReferences
{
    /** Jalankan selama transaksi setelah baris kategori radiologi dikunci. */
    public function exist(int $categoryId): bool
    {
        return $this->hasActiveRows('ref_grup_rad', 'id_kategori_rad', DeletedMarker::Null, $categoryId);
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
