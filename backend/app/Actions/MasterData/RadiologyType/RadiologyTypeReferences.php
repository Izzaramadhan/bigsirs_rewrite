<?php

namespace App\Actions\MasterData\RadiologyType;

use App\Enums\DeletedMarker;
use App\Models\Scopes\NotDeletedScope;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class RadiologyTypeReferences
{
    /** Jalankan selama transaksi setelah baris tipe radiologi dikunci. */
    public function exist(int $typeId): bool
    {
        return $this->hasActiveRows('ref_grup_rad', 'id_tipe_rad', DeletedMarker::Null, $typeId);
    }

    private function hasActiveRows(string $table, string $column, DeletedMarker $marker, int $typeId): bool
    {
        if (! Schema::hasTable($table)) {
            return false;
        }

        $query = DB::table($table)->where($column, $typeId);
        NotDeletedScope::constrain($query, 'deleted_at', $marker);

        return $query->lockForUpdate()->first(['id']) !== null;
    }
}
